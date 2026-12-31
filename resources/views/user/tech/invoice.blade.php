@extends('user.layouts.app')
@section('title', 'Invoice ' . $invoice->number)
@section('page_title', 'Invoice')

@php $seller = \App\Support\Rinova::brandData(); @endphp

@section('content')
    <div style="max-width:720px;">
        <div class="dash-card" id="rv-invoice">
            <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem;">
                <div>
                    <div style="font-weight:900;font-size:1.3rem;">INVOICE</div>
                    <div style="font-family:monospace;">{{ $invoice->number }}</div>
                    <small style="color:var(--text-muted);">Terbit @wib($invoice->created_at, 'd M Y')
                        @if ($invoice->due_date) &middot; Jatuh tempo {{ $invoice->due_date->format('d M Y') }} @endif</small>
                </div>
                <div style="text-align:right;">
                    <strong>{{ $seller['name'] ?? config('app.name') }}</strong><br>
                    <small style="color:var(--text-muted);">{{ \App\Models\Setting::get('site_email') }}<br>{{ \App\Models\Setting::get('site_phone') }}</small>
                </div>
            </div>

            <div style="margin-bottom:1.2rem;font-size:0.9rem;">
                <div style="color:var(--text-muted);font-size:0.75rem;text-transform:uppercase;">Ditagihkan kepada</div>
                <strong>{{ $invoice->project->quotation->client_name ?? ($invoice->user->name ?? '-') }}</strong>
                @if ($invoice->project->quotation?->client_company) <br>{{ $invoice->project->quotation->client_company }} @endif
                <br>{{ $invoice->project->quotation->client_email ?? ($invoice->user->email ?? '') }}
            </div>

            <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
                <tr style="border-bottom:1px solid rgba(127,127,127,0.3);text-align:left;color:var(--text-muted);font-size:0.75rem;text-transform:uppercase;">
                    <th style="padding:0.5rem 0;">Keterangan</th><th style="padding:0.5rem 0;text-align:right;">Jumlah</th>
                </tr>
                <tr>
                    <td style="padding:0.8rem 0;">{{ $invoice->title }}<br><small style="color:var(--text-muted);">{{ $invoice->typeLabel() }} &middot; Proyek {{ $invoice->project->number }}</small></td>
                    <td style="padding:0.8rem 0;text-align:right;font-weight:700;">@rupiah($invoice->amount)</td>
                </tr>
                <tr style="border-top:1px solid rgba(127,127,127,0.3);">
                    <td style="padding:0.8rem 0;font-weight:800;">Total</td>
                    <td style="padding:0.8rem 0;text-align:right;font-weight:900;font-size:1.15rem;">@rupiah($invoice->amount)</td>
                </tr>
            </table>
            <div style="font-size:0.8rem;color:var(--text-muted);font-style:italic;">Terbilang: {{ ucfirst(\App\Support\Money::terbilang($invoice->amount)) }}</div>

            <div style="margin-top:1.2rem;padding:0.8rem;border-radius:10px;border:1px dashed rgba(127,127,127,0.4);">
                Status: <strong>{{ $invoice->isOverdue() ? 'Lewat jatuh tempo' : $invoice->statusLabel() }}</strong>
                @if ($invoice->paid_at) &middot; dibayar @wib($invoice->paid_at, 'd M Y H:i') WIB ({{ $invoice->paid_via === 'qris' ? 'QRIS' : 'transfer' }}) @endif
            </div>
        </div>

        <div style="display:flex;gap:0.8rem;flex-wrap:wrap;margin-top:1rem;">
            @if ($invoice->status === 'unpaid')
                @if ($payment && $payment->isPending() && $payment->secondsLeft() > 0)
                    <a href="{{ route('user.payments.show', $payment) }}" class="btn-primary"><i class="fas fa-qrcode"></i> Lanjutkan bayar</a>
                @else
                    <form method="POST" action="{{ route('user.tech.invoice.pay', $invoice) }}">
                        @csrf
                        <button type="submit" class="btn-primary"><i class="fas fa-qrcode"></i> Bayar dengan QRIS</button>
                    </form>
                @endif
            @endif
            <button type="button" class="btn-secondary" onclick="window.print()"><i class="fas fa-print"></i> Cetak</button>
            <a href="{{ route('user.tech.project', $invoice->project) }}" class="btn-secondary"><i class="fas fa-arrow-left"></i> Proyek</a>
        </div>
    </div>

    <style>
        @media print {
            body * { visibility: hidden; }
            #rv-invoice, #rv-invoice * { visibility: visible; color: #000 !important; }
            #rv-invoice { position: absolute; left: 0; top: 0; width: 100%; background: #fff !important; }
        }
    </style>
@endsection