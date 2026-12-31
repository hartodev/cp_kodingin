@extends('admin.layouts.app')

@section('title', $q->exists ? 'Ubah ' . $q->number : 'Penawaran baru')
@section('page_title', $q->exists ? 'Ubah Penawaran ' . $q->number : 'Penawaran Baru')

@php $rows = old('items', $items); @endphp

@section('content')

<form method="POST" action="{{ $q->exists ? route('admin.tech.quotations.update', $q) : route('admin.tech.quotations.store') }}">
    @csrf
    @if ($q->exists) @method('PUT') @endif

    @if ($errors->any())
        <div class="alert alert-danger" style="margin-bottom:1rem;"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>
    @endif

    <div class="rv-two">
        <div class="card">
            <div class="card-header"><i class="fas fa-file-invoice"></i> Penawaran</div>
            <div class="form-group">
                <label class="form-label">Judul <span style="color:#EF4444;">*</span></label>
                <input type="text" name="title" class="form-control" required maxlength="191" value="{{ old('title', $q->title) }}" placeholder="Pembuatan aplikasi kasir">
            </div>
            <div class="form-group">
                <label class="form-label">Nama klien <span style="color:#EF4444;">*</span></label>
                <input type="text" name="client_name" class="form-control" required maxlength="120" value="{{ old('client_name', $q->client_name) }}">
            </div>
            <div class="form-group">
                <label class="form-label">Email klien <span style="color:#EF4444;">*</span></label>
                <input type="email" name="client_email" class="form-control" required maxlength="191" value="{{ old('client_email', $q->client_email) }}">
                <div class="rv-hint">Klien menyetujui penawaran dengan masuk memakai email ini.</div>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Perusahaan</label>
                <input type="text" name="client_company" class="form-control" maxlength="120" value="{{ old('client_company', $q->client_company) }}">
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-cog"></i> Ketentuan</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div class="form-group">
                    <label class="form-label">Berlaku sampai</label>
                    <input type="date" name="valid_until" class="form-control" value="{{ old('valid_until', $q->valid_until?->format('Y-m-d')) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">DP (%)</label>
                    <input type="number" name="dp_percent" class="form-control" min="0" max="100" required value="{{ old('dp_percent', $q->dp_percent ?? 50) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Diskon (Rp)</label>
                    <input type="number" name="discount" class="form-control" min="0" value="{{ old('discount', $q->discount ?? 0) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Pajak</label>
                    <select name="tax_percent" class="form-control">
                        @foreach ([0 => 'Tanpa pajak', 11 => 'PPN 11%', 12 => 'PPN 12%'] as $k => $v)
                            <option value="{{ $k }}" {{ (int) old('tax_percent', $q->tax_percent ?? 0) === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Catatan untuk klien</label>
                <textarea name="notes" class="form-control" rows="2">{{ old('notes', $q->notes) }}</textarea>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Syarat &amp; ketentuan</label>
                <textarea name="terms" class="form-control" rows="4">{{ old('terms', $q->terms) }}</textarea>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fas fa-list"></i> Item</div>
        <div class="table-responsive">
            <table id="rvItems">
                <thead>
                    <tr><th>Deskripsi</th><th style="width:90px;">Jumlah</th><th style="width:110px;">Satuan</th><th style="width:160px;">Harga satuan (Rp)</th><th style="width:150px;">Subtotal</th><th style="width:40px;"></th></tr>
                </thead>
                <tbody>
                    @foreach ($rows as $i => $row)
                        <tr>
                            <td><input type="text" name="items[{{ $i }}][description]" class="form-control" maxlength="255" value="{{ $row['description'] ?? '' }}"></td>
                            <td><input type="number" name="items[{{ $i }}][qty]" class="form-control rv-qty" min="1" value="{{ $row['qty'] ?? 1 }}"></td>
                            <td><input type="text" name="items[{{ $i }}][unit]" class="form-control" maxlength="30" value="{{ $row['unit'] ?? '' }}"></td>
                            <td><input type="number" name="items[{{ $i }}][unit_price]" class="form-control rv-price" min="0" value="{{ $row['unit_price'] ?? 0 }}"></td>
                            <td class="rv-mono rv-amount">0</td>
                            <td><button type="button" class="action-btn rv-del" title="Hapus"><i class="fas fa-trash"></i></button></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td colspan="4" style="text-align:right;">Subtotal (sebelum diskon &amp; pajak)</td><td class="rv-mono" id="rvSubtotal">0</td><td></td></tr>
                </tfoot>
            </table>
        </div>
        <button type="button" class="btn-secondary" id="rvAdd" style="margin-top:0.8rem;"><i class="fas fa-plus"></i> Tambah item</button>
    </div>

    <div style="display:flex;gap:1rem;margin-top:0.5rem;">
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan</button>
        <a href="{{ $q->exists ? route('admin.tech.quotations.show', $q) : route('admin.tech.quotations.index') }}" class="btn-secondary"><i class="fas fa-times"></i> Batal</a>
    </div>
</form>

@endsection

@push('scripts')
<script>
(function () {
    var body = document.querySelector('#rvItems tbody');
    var fmt = function (n) { return 'Rp ' + (n || 0).toLocaleString('id-ID'); };
    var next = body.rows.length;
    function calc() {
        var total = 0;
        Array.prototype.forEach.call(body.rows, function (tr) {
            var qty = parseInt(tr.querySelector('.rv-qty').value, 10) || 0;
            var price = parseInt(tr.querySelector('.rv-price').value, 10) || 0;
            tr.querySelector('.rv-amount').textContent = fmt(qty * price);
            total += qty * price;
        });
        document.getElementById('rvSubtotal').textContent = fmt(total);
    }
    document.getElementById('rvAdd').addEventListener('click', function () {
        var tr = body.rows[0].cloneNode(true);
        tr.querySelectorAll('input').forEach(function (inp) {
            inp.name = inp.name.replace(/items\[\d+\]/, 'items[' + next + ']');
            inp.value = inp.classList.contains('rv-qty') ? 1 : (inp.classList.contains('rv-price') ? 0 : '');
        });
        next++;
        body.appendChild(tr);
        calc();
    });
    body.addEventListener('click', function (e) {
        var btn = e.target.closest('.rv-del');
        if (!btn) return;
        if (body.rows.length > 1) { btn.closest('tr').remove(); calc(); }
    });
    body.addEventListener('input', calc);
    calc();
})();
</script>
@endpush