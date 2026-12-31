{{-- Cara akses + harga kursus (W4.2). Variabel: $course (boleh null saat tambah) --}}
@php
    $rvMethod = old('access_method', $course?->accessMethod() ?? 'youtube');
    $rvPrice = old('price', $course?->price ?? 0);
    $rvQrisReady = \App\Support\OrderFlow::qrisReady();
@endphp
<div class="card">
    <div class="card-header"><i class="fas fa-key"></i> Akses &amp; Harga</div>

    <div class="form-group">
        <label class="form-label">Cara mendapat akses <span style="color:#EF4444;">*</span></label>
        <select name="access_method" id="accessMethod" class="form-control @error('access_method') is-invalid @enderror">
            @foreach (\App\Models\Course::ACCESS_LABELS as $key => $label)
                <option value="{{ $key }}" {{ $rvMethod === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        @error('access_method') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="rv-hint">Satu order memakai satu cara. "Keduanya" memberi pilihan ke pengguna saat checkout.</div>
    </div>

    <div class="form-group" id="priceGroup" style="margin-bottom:0;">
        <label class="form-label">Harga QRIS (Rp)</label>
        <input type="number" name="price" min="0" max="10000000" step="500"
            class="form-control @error('price') is-invalid @enderror" value="{{ $rvPrice }}" placeholder="Contoh: 49000">
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="rv-hint">Wajib minimal Rp 1.000 untuk "Bayar QRIS" dan "Keduanya". Diabaikan untuk cara lain.</div>
        @unless ($rvQrisReady)
            <div class="rv-hint" style="color:#F59E0B;"><i class="fas fa-exclamation-triangle"></i>
                Midtrans belum dikonfigurasi: pengguna belum bisa membayar QRIS. Kursus "Keduanya" tetap bisa diambil lewat YouTube.</div>
        @endunless
    </div>
</div>

@push('scripts')
<script>
(function () {
    var sel = document.getElementById('accessMethod');
    var grp = document.getElementById('priceGroup');
    if (!sel || !grp) return;
    function sync() { grp.style.opacity = (sel.value === 'qris' || sel.value === 'both') ? '1' : '0.45'; }
    sel.addEventListener('change', sync);
    sync();
})();
</script>
@endpush