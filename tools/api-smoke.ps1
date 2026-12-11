<#
  Uji cepat API Kodingin dari PowerShell (Windows PowerShell 5.1 atau PowerShell 7).

  Contoh:
    powershell -ExecutionPolicy Bypass -File tools\api-smoke.ps1
    powershell -ExecutionPolicy Bypass -File tools\api-smoke.ps1 -BaseUrl https://api.domain-anda.com -Email user@contoh.com -Password rahasia123

  Tanpa -Email/-Password hanya endpoint publik yang diuji.
  Skrip hanya MEMBACA data (tidak membuat order, ulasan, atau komentar).
#>
param(
    [string]$BaseUrl = 'http://127.0.0.1:8000',
    [string]$AppKey = 'lms-app',
    [string]$Email = '',
    [string]$Password = ''
)

$ErrorActionPreference = 'Stop'
$api = $BaseUrl.TrimEnd('/') + '/api/v1'
$script:pass = 0
$script:fail = 0
$script:token = $null

function Invoke-Api {
    param([string]$Method, [string]$Path, $Body = $null, [switch]$Auth)

    $headers = @{ 'Accept' = 'application/json' }
    if ($Auth -and $script:token) { $headers['Authorization'] = "Bearer $($script:token)" }

    $params = @{ Method = $Method; Uri = "$api$Path"; Headers = $headers; TimeoutSec = 30 }
    if ($null -ne $Body) {
        $params['Body'] = ($Body | ConvertTo-Json -Depth 5)
        $params['ContentType'] = 'application/json'
    }

    try {
        $data = Invoke-RestMethod @params
        return @{ Code = 200; Data = $data }
    } catch {
        $code = 0
        if ($_.Exception.Response) { $code = [int]$_.Exception.Response.StatusCode }
        return @{ Code = $code; Data = $null; Error = $_.Exception.Message }
    }
}

function Test-Step {
    param([string]$Name, [string]$Method, [string]$Path, $Body = $null, [switch]$Auth, [int[]]$Expect = @(200))

    $res = Invoke-Api -Method $Method -Path $Path -Body $Body -Auth:$Auth
    $ok = ($Expect -contains $res.Code) -and ($res.Code -ne 200 -or $res.Data.status -eq $true)

    if ($ok) {
        $script:pass++
        Write-Host ('[OK]   {0,-6} {1}' -f $Method, $Path) -ForegroundColor Green
    } else {
        $script:fail++
        $msg = if ($res.Data -and $res.Data.message) { $res.Data.message } else { $res.Error }
        Write-Host ('[FAIL] {0,-6} {1}  (HTTP {2}) {3}' -f $Method, $Path, $res.Code, $msg) -ForegroundColor Red
    }

    return $res
}

Write-Host "API: $api" -ForegroundColor Cyan
Write-Host ''
Write-Host '--- Publik ---' -ForegroundColor Cyan

Test-Step 'config' GET "/app/$AppKey/mobile/config" | Out-Null
Test-Step 'site' GET '/site' | Out-Null
Test-Step 'faqs' GET '/faqs' | Out-Null
Test-Step 'portfolios' GET '/portfolios' | Out-Null
Test-Step 'filters' GET '/catalog/filters' | Out-Null
$courses = Test-Step 'courses' GET '/catalog/courses?per_page=5'

$slug = $null
if ($courses.Data -and $courses.Data.data.data.Count -gt 0) { $slug = $courses.Data.data.data[0].slug }
if ($slug) {
    Test-Step 'course' GET "/catalog/courses/$slug" | Out-Null
    Test-Step 'reviews' GET "/catalog/courses/$slug/reviews" | Out-Null
} else {
    Write-Host '[SKIP] Tidak ada kursus aktif untuk diuji detailnya.' -ForegroundColor Yellow
}

Test-Step 'blog cat' GET '/blog/categories' | Out-Null
$blogs = Test-Step 'blog' GET '/blog?per_page=3'
if ($blogs.Data -and $blogs.Data.data.data.Count -gt 0) {
    $blogSlug = $blogs.Data.data.data[0].slug
    Test-Step 'blog detail' GET "/blog/$blogSlug" | Out-Null
    Test-Step 'blog comments' GET "/blog/$blogSlug/comments" | Out-Null
}

Test-Step 'guarded' GET '/cart' -Expect @(401) | Out-Null

if ($Email -and $Password) {
    Write-Host ''
    Write-Host '--- Login ---' -ForegroundColor Cyan

    $login = Test-Step 'login' POST '/auth/login' -Body @{ email = $Email; password = $Password; device_name = 'api-smoke' }
    if ($login.Code -eq 200 -and $login.Data.data.token) {
        $script:token = $login.Data.data.token

        Test-Step 'me' GET '/auth/me' -Auth | Out-Null
        Test-Step 'profile' GET '/me' -Auth | Out-Null
        Test-Step 'summary' GET '/shop/summary' -Auth | Out-Null
        Test-Step 'cart' GET '/cart' -Auth | Out-Null
        Test-Step 'wishlist' GET '/wishlist' -Auth | Out-Null
        Test-Step 'orders' GET '/orders?status=all' -Auth | Out-Null
        Test-Step 'notif' GET '/notifications' -Auth | Out-Null
        Test-Step 'notif count' GET '/notifications/unread-count' -Auth | Out-Null
        $mine = Test-Step 'my courses' GET '/learn/my-courses' -Auth
        $certs = Test-Step 'certificates' GET '/learn/certificates' -Auth

        if ($mine.Data -and $mine.Data.data.data.Count -gt 0) {
            $learnSlug = $mine.Data.data.data[0].course.slug
            Test-Step 'learn course' GET "/learn/courses/$learnSlug" -Auth | Out-Null
            Test-Step 'discussions' GET "/learn/courses/$learnSlug/discussions" -Auth | Out-Null
        }

        if ($certs.Data -and $certs.Data.data.items.Count -gt 0) {
            $pdf = $certs.Data.data.items[0].file_url
            try {
                $r = Invoke-WebRequest -Uri $pdf -Method Head -UseBasicParsing -TimeoutSec 60
                if ($r.Headers['Content-Type'] -like 'application/pdf*') {
                    $script:pass++; Write-Host '[OK]   HEAD   sertifikat PDF (signed URL)' -ForegroundColor Green
                } else {
                    $script:fail++; Write-Host "[FAIL] HEAD   sertifikat PDF: Content-Type $($r.Headers['Content-Type'])" -ForegroundColor Red
                }
            } catch {
                $script:fail++; Write-Host "[FAIL] HEAD   sertifikat PDF: $($_.Exception.Message)" -ForegroundColor Red
            }
        }

        Test-Step 'logout' POST '/auth/logout' -Auth | Out-Null
    }
} else {
    Write-Host ''
    Write-Host '[SKIP] Endpoint login dilewati (isi -Email dan -Password untuk menguji).' -ForegroundColor Yellow
}

Write-Host ''
$color = if ($script:fail -eq 0) { 'Green' } else { 'Red' }
Write-Host ("Hasil: {0} lulus, {1} gagal" -f $script:pass, $script:fail) -ForegroundColor $color
if ($script:fail -gt 0) { exit 1 }