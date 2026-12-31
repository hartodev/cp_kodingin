@extends('user.layouts.app')
@section('title', 'Buka Toko')
@section('page_title', 'Buka Toko di Market')

@section('content')
    <div style="max-width:720px;">
        @if ($seller && $seller->status === 'pending')
            <div class="alert alert-info" style="margin-bottom:1rem;"><i class="fas fa-hourglass-half"></i> <span>Pendaftaran toko <strong>{{ $seller->store_name }}</strong> sedang diverifikasi admin.</span></div>
        @elseif ($seller && $seller->status === 'rejected')
            <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-times-circle"></i> <span>Pendaftaran ditolak: {{ $seller->admin_note ?: '-' }}. Perbaiki data lalu kirim ulang.</span></div>
        @endif

        <div class="dash-card">
            <div style="font-weight:700;margin-bottom:0.4rem;"><i class="fas fa-store" style="color:var(--gold);margin-right:0.4rem;"></i> Data toko</div>
            <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1.2rem;">Komisi platform {{ \App\Services\Market\MarketService::commissionPercent() }}% per penjualan. Saldo bisa ditarik {{ \App\Services\Market\MarketService::holdDays() }} hari setelah penjualan.</p>
            @if ($errors->any())
                <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('user.market.seller.apply') }}">
                @csrf
                <div class="form-group"><label class="form-label">Nama toko *</label>
                    <input type="text" name="store_name" class="form-control" required maxlength="120" value="{{ old('store_name', $seller->store_name ?? '') }}"></div>
                <div class="form-group"><label class="form-label">Tentang toko</label>
                    <textarea name="description" class="form-control" rows="3" maxlength="2000">{{ old('description', $seller->description ?? '') }}</textarea></div>
                <div class="form-group"><label class="form-label">WhatsApp *</label>
                    <input type="text" name="phone" class="form-control" required maxlength="30" value="{{ old('phone', $seller->phone ?? '') }}"></div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:0.8rem;">
                    <div class="form-group"><label class="form-label">Bank / e-wallet *</label>
                        <input type="text" name="bank_name" class="form-control" required maxlength="60" placeholder="BCA / DANA" value="{{ old('bank_name', $seller->bank_name ?? '') }}"></div>
                    <div class="form-group"><label class="form-label">Nomor rekening *</label>
                        <input type="text" name="bank_account_no" class="form-control" required maxlength="40" value="{{ old('bank_account_no', $seller->bank_account_no ?? '') }}"></div>
                    <div class="form-group"><label class="form-label">Atas nama *</label>
                        <input type="text" name="bank_account_name" class="form-control" required maxlength="120" value="{{ old('bank_account_name', $seller->bank_account_name ?? '') }}"></div>
                </div>
                <label style="display:flex;gap:0.5rem;align-items:flex-start;font-size:0.85rem;margin-bottom:1rem;">
                    <input type="checkbox" name="agree" value="1" required>
                    <span>Saya menjamin produk yang dijual adalah karya sendiri atau berlisensi untuk dijual ulang, tidak mengandung malware, dan siap memberi dukungan ke pembeli.</span>
                </label>
                <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i> Kirim pendaftaran</button>
            </form>
        </div>
    </div>
@endsection