@extends('admin.layouts.app')

@section('title', 'Produk PPOB')
@section('page_title', 'Rinova Pay - Produk PPOB')

@php
    $hasFilter = collect($filters)->filter()->isNotEmpty();
    $pct = fn($v) => rtrim(rtrim(number_format($v / 100, 2, '.', ''), '0'), '.');
    $ruleText = fn($r) => $r['type'] === 'percent' ? $pct($r['value']) . '%' : 'Rp ' . number_format($r['value'], 0, ',', '.');
@endphp

@section('content')

@if (! $gateway['configured'])
    <div class="alert alert-danger" style="margin-bottom:1.2rem;">
        <i class="fas fa-plug"></i>
        <span>Digiflazz belum dikonfigurasi (DIGIFLAZZ_USERNAME dan DIGIFLAZZ_API_KEY di .env server). Sinkron produk belum bisa dijalankan.</span>
    </div>
@endif
@unless (\App\Support\Rinova::lineEnabled('pay'))
    <div class="alert alert-info" style="margin-bottom:1.2rem;">
        <i class="fas fa-info-circle"></i>
        <span>Lini Rinova Pay masih nonaktif, jadi produk belum tampil ke pengguna. Aktifkan di Pengaturan &rarr; Lini setelah siap.</span>
    </div>
@endunless

<div class="rv-kpis">
    <div class="rv-kpi {{ $gateway['configured'] ? '' : 'is-alert' }}">
        <span class="rv-kpi-icon"><i class="fas fa-wallet"></i></span>
        <span class="rv-kpi-label">Saldo Digiflazz ({{ $gateway['mode'] }})</span>
        <strong class="rv-kpi-value">{{ $gateway['balance'] !== null ? \App\Support\Money::format($gateway['balance']) : '-' }}</strong>
        <small>{{ $gateway['configured'] ? 'diperbarui tiap 5 menit' : 'belum dikonfigurasi' }}</small>
    </div>
    <a class="rv-kpi" href="{{ route('admin.ppob.products.index', ['status' => 'sellable']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-check-circle"></i></span>
        <span class="rv-kpi-label">Siap dijual</span>
        <strong class="rv-kpi-value">{{ number_format($summary['sellable'], 0, ',', '.') }}</strong>
        <small>dari {{ number_format($summary['total'], 0, ',', '.') }} produk</small>
    </a>
    <a class="rv-kpi" href="{{ route('admin.ppob.products.index', ['status' => 'inactive']) }}">
        <span class="rv-kpi-icon"><i class="fas fa-toggle-off"></i></span>
        <span class="rv-kpi-label">Dinonaktifkan admin</span>
        <strong class="rv-kpi-value">{{ number_format($summary['inactive'], 0, ',', '.') }}</strong>
        <small>{{ number_format($summary['missing'], 0, ',', '.') }} hilang dari Digiflazz</small>
    </a>
    <div class="rv-kpi">
        <span class="rv-kpi-icon"><i class="fas fa-sync-alt"></i></span>
        <span class="rv-kpi-label">Sinkron terakhir</span>
        <strong class="rv-kpi-value" style="font-size:1rem;">{{ $summary['last'] ? \App\Support\Rinova::wib($summary['last'], 'd M Y H:i') . ' WIB' : 'belum pernah' }}</strong>
        <small>otomatis tiap hari 03:10 WIB</small>
    </div>
</div>

<div class="rv-two" style="margin-bottom:1.5rem;">
    <div class="card">
        <div class="card-header"><i class="fas fa-sync-alt"></i> Sinkron daftar harga</div>
        <p class="rv-muted" style="margin-bottom:1rem;">Mengambil daftar harga prabayar dari Digiflazz. Sakelar aktif dan margin khusus produk tidak berubah. Produk yang hilang dari Digiflazz otomatis tidak dijual.</p>
        <form method="POST" action="{{ route('admin.ppob.products.sync') }}">
            @csrf
            <button type="submit" class="btn-primary" {{ $gateway['configured'] ? '' : 'disabled' }}><i class="fas fa-cloud-download-alt"></i> Sinkron sekarang</button>
        </form>
        <div class="rv-hint">Digiflazz membatasi pengecekan daftar harga, jadi sinkron manual minimal berjarak 5 menit.</div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-percentage"></i> Margin</div>
        <form method="POST" action="{{ route('admin.ppob.margins') }}">
            @csrf @method('PUT')
            <div class="rv-filter" style="margin-bottom:0.8rem;">
                <label class="rv-muted" style="min-width:90px;">Umum</label>
                <select name="default_type" class="form-control" style="max-width:120px;">
                    <option value="fixed" {{ $rules['default']['type'] === 'fixed' ? 'selected' : '' }}>Rupiah</option>
                    <option value="percent" {{ $rules['default']['type'] === 'percent' ? 'selected' : '' }}>Persen</option>
                </select>
                <input type="number" name="default_value" step="any" min="0" class="form-control" style="max-width:130px;"
                    value="{{ $rules['default']['type'] === 'percent' ? $pct($rules['default']['value']) : $rules['default']['value'] }}">
                <label class="rv-muted">Bulatkan ke atas</label>
                <select name="round" class="form-control" style="max-width:110px;">
                    @foreach (\App\Services\Ppob\PpobPricing::ROUND_OPTIONS as $r)
                        <option value="{{ $r }}" {{ (int) $rules['round'] === $r ? 'selected' : '' }}>{{ $r ? 'Rp ' . number_format($r, 0, ',', '.') : 'Tidak' }}</option>
                    @endforeach
                </select>
            </div>
            @if ($categories->isNotEmpty())
                <details style="margin-bottom:0.8rem;">
                    <summary style="cursor:pointer;" class="rv-muted">Margin per kategori ({{ count($rules['categories']) }} diatur)</summary>
                    @foreach ($categories as $cat)
                        @php $cr = $rules['categories'][$cat] ?? null; $ck = 'categories[' . $cat . ']'; @endphp
                        <div class="rv-filter" style="margin-top:0.5rem;">
                            <label style="min-width:140px;">{{ $cat }}</label>
                            <select name="{{ $ck }}[type]" class="form-control" style="max-width:150px;">
                                <option value="">Ikut umum</option>
                                <option value="fixed" {{ ($cr['type'] ?? '') === 'fixed' ? 'selected' : '' }}>Rupiah</option>
                                <option value="percent" {{ ($cr['type'] ?? '') === 'percent' ? 'selected' : '' }}>Persen</option>
                            </select>
                            <input type="number" name="{{ $ck }}[value]" step="any" min="0" class="form-control" style="max-width:130px;"
                                value="{{ $cr ? ($cr['type'] === 'percent' ? $pct($cr['value']) : $cr['value']) : '' }}">
                        </div>
                    @endforeach
                </details>
            @endif
            <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan margin &amp; hitung ulang harga</button>
            <div class="rv-hint">Urutan: margin khusus produk &rarr; kategori &rarr; umum ({{ $ruleText($rules['default']) }}). Persen maksimal 50%.</div>
        </form>
    </div>
</div>

<div class="data-section" style="margin-bottom:1.5rem;">
    <form method="GET" action="{{ route('admin.ppob.products.index') }}" class="rv-filter">
        <input type="text" name="q" class="form-control" placeholder="Cari nama / kode SKU..." value="{{ $filters['q'] }}">
        <select name="category" class="form-control" onchange="this.form.brand.value='';this.form.submit()">
            <option value="">Semua kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" {{ $filters['category'] === $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
        </select>
        <select name="brand" class="form-control">
            <option value="">Semua brand</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand }}" {{ $filters['brand'] === $brand ? 'selected' : '' }}>{{ $brand }}</option>
            @endforeach
        </select>
        <select name="status" class="form-control">
            <option value="">Semua status</option>
            @foreach (['sellable' => 'Siap dijual', 'inactive' => 'Dinonaktifkan', 'trouble' => 'Gangguan', 'missing' => 'Hilang dari Digiflazz'] as $k => $v)
                <option value="{{ $k }}" {{ $filters['status'] === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Filter</button>
        @if ($hasFilter)
            <a href="{{ route('admin.ppob.products.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Reset</a>
        @endif
    </form>
    @if ($hasFilter)
        <form method="POST" action="{{ route('admin.ppob.products.bulk') }}" class="rv-filter" style="margin-top:0.8rem;"
            onsubmit="return confirm('Ubah semua produk yang cocok dengan filter ini?');">
            @csrf
            @foreach ($filters as $k => $v) <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endforeach
            <span class="rv-muted">{{ number_format($products->total(), 0, ',', '.') }} produk cocok:</span>
            <button type="submit" name="action" value="activate" class="btn-secondary"><i class="fas fa-toggle-on"></i> Aktifkan semua</button>
            <button type="submit" name="action" value="deactivate" class="btn-secondary"><i class="fas fa-toggle-off"></i> Nonaktifkan semua</button>
        </form>
    @endif
</div>

<div class="data-section">
    <div class="section-header">
        <div class="section-title">
            <div class="section-icon"><i class="fas fa-mobile-alt"></i></div>
            Produk
            <span class="rv-muted">({{ number_format($products->total(), 0, ',', '.') }})</span>
        </div>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th style="width:110px;">Modal</th>
                    <th style="width:120px;">Jual</th>
                    <th style="width:270px;">Margin khusus</th>
                    <th style="width:150px;">Status</th>
                    <th style="width:90px;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php $reason = $product->unavailableReason(); @endphp
                    <tr>
                        <td>
                            <strong>{{ $product->product_name }}</strong>
                            <div class="rv-muted"><code>{{ $product->buyer_sku_code }}</code> &middot; {{ $product->category }} &middot; {{ $product->brand }}</div>
                            @if ($product->start_cut_off && $product->end_cut_off && $product->start_cut_off !== $product->end_cut_off)
                                <div class="rv-muted">Cut off {{ $product->start_cut_off }} - {{ $product->end_cut_off }}</div>
                            @endif
                        </td>
                        <td class="rv-mono">@rupiah($product->base_price)</td>
                        <td>
                            <strong class="rv-mono">@rupiah($product->sell_price)</strong>
                            <div class="rv-muted">+@rupiah($product->margin())</div>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.ppob.products.update', $product) }}" class="rv-filter" style="gap:0.4rem;flex-wrap:nowrap;">
                                @csrf @method('PATCH')
                                <select name="margin_type" class="form-control" style="max-width:105px;padding:0.3rem;">
                                    <option value="">Ikut aturan</option>
                                    <option value="fixed" {{ $product->margin_type === 'fixed' ? 'selected' : '' }}>Rp</option>
                                    <option value="percent" {{ $product->margin_type === 'percent' ? 'selected' : '' }}>%</option>
                                </select>
                                <input type="number" name="margin_value" step="any" min="0" class="form-control" style="max-width:85px;padding:0.3rem;"
                                    value="{{ $product->margin_type === 'percent' ? $pct($product->margin_value) : ($product->margin_type ? $product->margin_value : '') }}">
                                <button type="submit" class="action-btn" title="Simpan margin"><i class="fas fa-save"></i></button>
                            </form>
                        </td>
                        <td>
                            @if ($reason)
                                <span class="status inactive">{{ $reason }}</span>
                            @else
                                <span class="status verified">Dijual</span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.ppob.products.update', $product) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $product->is_active ? 0 : 1 }}">
                                <button type="submit" class="btn-secondary" style="padding:0.3rem 0.6rem;font-size:0.8rem;">
                                    {{ $product->is_active ? 'Matikan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state"><i class="fas fa-mobile-alt"></i>
                                <p>{{ $hasFilter ? 'Tidak ada produk yang cocok dengan filter.' : 'Belum ada produk. Jalankan sinkron Digiflazz.' }}</p></div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($products->hasPages())
        <div class="pagination">{{ $products->links('pagination::simple-default') }}</div>
    @endif
</div>

@endsection