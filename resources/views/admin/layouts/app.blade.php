<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') - Dynamic Platform</title>
    <style>
        :root { --primary:#1f3864; --bg:#f8f9fa; --border:#dee2e6; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:Arial,sans-serif; background:var(--bg); color:#212529; font-size:14px; }
        header { background:var(--primary); color:#fff; padding:14px 24px; font-weight:bold; }
        main { max-width:1100px; margin:24px auto; padding:0 16px; }
        .card { background:#fff; border:1px solid var(--border); border-radius:10px; padding:20px; }
        h1 { margin:0 0 16px; font-size:20px; }
        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:10px; border-bottom:1px solid var(--border); }
        th { background:#f1f3f5; }
        .btn { display:inline-block; padding:8px 14px; border-radius:8px; border:0; cursor:pointer; text-decoration:none; font-size:14px; color:#fff; background:var(--primary); }
        .btn-gray { background:#6c757d; } .btn-red { background:#c92a2a; } .btn-sm { padding:5px 10px; font-size:13px; }
        .badge { padding:3px 8px; border-radius:20px; font-size:12px; }
        .badge-active { background:#d3f9d8; color:#2b8a3e; } .badge-inactive { background:#e9ecef; color:#495057; }
        .alert { padding:10px 14px; border-radius:8px; margin-bottom:16px; }
        .alert-success { background:#d3f9d8; color:#2b8a3e; } .alert-error { background:#ffe3e3; color:#c92a2a; }
        .toolbar { display:flex; justify-content:space-between; gap:12px; margin-bottom:16px; flex-wrap:wrap; }
        .form-row { margin-bottom:14px; } label { display:block; font-weight:bold; margin-bottom:4px; }
        input[type=text], textarea, select { width:100%; padding:9px 10px; border:1px solid var(--border); border-radius:8px; font:inherit; }
        input[readonly] { background:#f1f3f5; } .hint { color:#868e96; font-size:12px; margin-top:3px; }
        .err { color:#c92a2a; font-size:12px; margin-top:3px; } .inline { display:inline; }
    </style>
</head>
<body>
    <header>Dynamic Platform Admin</header>
    <main>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
