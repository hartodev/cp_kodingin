<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sertifikat {{ $certificate->certificate_number }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            color: #1f2937;
        }
        .page {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            padding: 28px;
            background: #ffffff;
        }
        .frame {
            height: 100%;
            border: 6px solid #4f46e5;
            padding: 8px;
        }
        .inner {
            height: 100%;
            border: 1px solid #a5b4fc;
            text-align: center;
            padding: 46px 60px 30px;
            position: relative;
        }
        .brand {
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #4f46e5;
            text-transform: uppercase;
        }
        .tagline { font-size: 11px; color: #6b7280; margin-top: 2px; }
        .title {
            margin-top: 34px;
            font-size: 34px;
            font-weight: bold;
            letter-spacing: 6px;
            color: #111827;
        }
        .subtitle { font-size: 14px; letter-spacing: 4px; color: #6b7280; margin-top: 4px; }
        .given { margin-top: 34px; font-size: 14px; color: #6b7280; }
        .name {
            margin: 10px auto 0;
            font-size: 36px;
            font-weight: bold;
            color: #111827;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 8px;
            width: 75%;
        }
        .for { margin-top: 22px; font-size: 14px; color: #6b7280; }
        .course { margin-top: 8px; font-size: 22px; font-weight: bold; color: #4f46e5; }
        .footer {
            position: absolute;
            left: 60px; right: 60px; bottom: 34px;
        }
        .footer table { width: 100%; border-collapse: collapse; }
        .footer td { font-size: 12px; color: #374151; vertical-align: bottom; }
        .label { font-size: 10px; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px; }
        .left { text-align: left; }
        .right { text-align: right; }
    </style>
</head>
<body>
<div class="page">
    <div class="frame">
        <div class="inner">
            <div class="brand">{{ $siteName }}</div>
            @if ($siteTagline)
                <div class="tagline">{{ $siteTagline }}</div>
            @endif

            <div class="title">SERTIFIKAT</div>
            <div class="subtitle">PENYELESAIAN KURSUS</div>

            <div class="given">Diberikan kepada</div>
            <div class="name">{{ $name }}</div>

            <div class="for">atas keberhasilannya menyelesaikan seluruh materi kursus</div>
            <div class="course">{{ $courseTitle }}</div>

            <div class="footer">
                <table>
                    <tr>
                        <td class="left">
                            <div class="label">Tanggal terbit</div>
                            <div>{{ $issuedAt }}</div>
                        </td>
                        <td class="right">
                            <div class="label">Nomor sertifikat</div>
                            <div><strong>{{ $certificate->certificate_number }}</strong></div>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>