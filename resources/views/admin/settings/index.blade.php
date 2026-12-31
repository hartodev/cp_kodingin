@extends('admin.layouts.app')

@section('title', 'Pengaturan')
@section('page_title', 'Pengaturan')

@php
    $s = $settings;
    $val = fn (string $key, $default = '') => old($key, $s[$key] ?? $default);
    $tabs = [
        'identitas' => ['Identitas', 'fas fa-id-card'],
        'kontak' => ['Kontak', 'fas fa-address-book'],
        'lini' => ['Lini RINOVA', 'fas fa-th-large'],
        'youtube' => ['YouTube', 'fab fa-youtube'],
        'seo' => ['SEO', 'fas fa-search'],
        'footer' => ['Footer', 'fas fa-shoe-prints'],
        'legal' => ['Halaman Legal', 'fas fa-file-contract'],
        'email' => ['Email', 'fas fa-paper-plane'],
    ];
    $primary = $val('brand_primary_color') ?: '#F4C430';
    $secondary = $val('brand_secondary_color') ?: '#FAD689';
@endphp

@section('content')

<div class="rv-tabs" role="tablist">
    @foreach ($tabs as $key => [$label, $icon])
        <button type="button" class="rv-tab" data-tab="{{ $key }}" role="tab">
            <i class="{{ $icon }}"></i> <span>{{ $label }}</span>
        </button>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" id="settingsForm">
    @csrf
    <input type="hidden" name="active_tab" id="activeTab" value="identitas">

    {{-- ================= IDENTITAS ================= --}}
    <section class="rv-pane" data-pane="identitas">
        <div class="rv-two">
            <div class="card">
                <div class="card-header"><i class="fas fa-globe"></i> Nama dan deskripsi</div>

                <div class="form-group">
                    <label class="form-label">Nama website <span class="rv-req">*</span></label>
                    <input type="text" name="site_name" class="form-control @error('site_name') is-invalid @enderror"
                        value="{{ $val('site_name') }}" placeholder="RINOVA" maxlength="100">
                    @error('site_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="rv-hint">Tampil di judul tab browser, panel admin, email, dan halaman login.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Tagline</label>
                    <input type="text" name="site_tagline" class="form-control @error('site_tagline') is-invalid @enderror"
                        value="{{ $val('site_tagline') }}" maxlength="150">
                    @error('site_tagline') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="site_description" class="form-control @error('site_description') is-invalid @enderror"
                        rows="4" maxlength="500">{{ $val('site_description') }}</textarea>
                    @error('site_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div>
                <div class="card">
                    <div class="card-header"><i class="fas fa-image"></i> Logo dan favicon</div>

                    <div class="form-group">
                        <label class="form-label">Logo</label>
                        <div class="rv-file-preview">
                            <img id="logoPreview" src="{{ ! empty($s['site_logo']) ? asset('storage/' . $s['site_logo']) : '' }}"
                                alt="" class="{{ empty($s['site_logo']) ? 'is-empty' : '' }}">
                            <span class="rv-file-empty {{ ! empty($s['site_logo']) ? 'is-hidden' : '' }}">Belum ada logo</span>
                        </div>
                        <input type="file" name="site_logo" class="form-control @error('site_logo') is-invalid @enderror"
                            accept="image/png,image/jpeg,image/svg+xml,image/webp" data-preview="logoPreview">
                        @error('site_logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="rv-hint">PNG, JPG, SVG, atau WEBP. Maks 1 MB. Sebaiknya latar transparan, tinggi minimal 80 px.</div>
                        @if (! empty($s['site_logo']))
                            <label class="rv-check"><input type="checkbox" name="remove_logo" value="1"> Hapus logo (kembali ke huruf awal nama)</label>
                        @endif
                    </div>

                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Favicon</label>
                        <div class="rv-file-preview rv-file-preview-sm">
                            <img id="faviconPreview" src="{{ ! empty($s['site_favicon']) ? asset('storage/' . $s['site_favicon']) : '' }}"
                                alt="" class="{{ empty($s['site_favicon']) ? 'is-empty' : '' }}">
                            <span class="rv-file-empty {{ ! empty($s['site_favicon']) ? 'is-hidden' : '' }}">-</span>
                        </div>
                        <input type="file" name="site_favicon" class="form-control @error('site_favicon') is-invalid @enderror"
                            accept="image/png,image/x-icon" data-preview="faviconPreview">
                        @error('site_favicon') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="rv-hint">PNG atau ICO, persegi (misalnya 64x64). Maks 512 KB.</div>
                        @if (! empty($s['site_favicon']))
                            <label class="rv-check"><input type="checkbox" name="remove_favicon" value="1"> Hapus favicon</label>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><i class="fas fa-palette"></i> Warna brand</div>
                    <div class="rv-two rv-two-tight">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Warna utama</label>
                            <div class="rv-color">
                                <input type="color" value="{{ $primary }}" data-color-for="brand_primary_color">
                                <input type="text" name="brand_primary_color" id="brand_primary_color"
                                    class="form-control @error('brand_primary_color') is-invalid @enderror"
                                    value="{{ $val('brand_primary_color') }}" placeholder="#F4C430" maxlength="7">
                            </div>
                            @error('brand_primary_color') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Warna kedua</label>
                            <div class="rv-color">
                                <input type="color" value="{{ $secondary }}" data-color-for="brand_secondary_color">
                                <input type="text" name="brand_secondary_color" id="brand_secondary_color"
                                    class="form-control @error('brand_secondary_color') is-invalid @enderror"
                                    value="{{ $val('brand_secondary_color') }}" placeholder="#FAD689" maxlength="7">
                            </div>
                            @error('brand_secondary_color') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="rv-hint">Kosongkan untuk memakai warna emas bawaan. Saat ini dipakai di panel admin dan halaman login. Website dan aplikasi mobile menyusul di W2.</div>
                    <div class="rv-swatch" id="colorSwatch" style="background: linear-gradient(135deg, {{ $primary }}, {{ $secondary }});">Contoh warna</div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= KONTAK ================= --}}
    <section class="rv-pane" data-pane="kontak">
        <div class="card rv-narrow">
            <div class="card-header"><i class="fas fa-address-book"></i> Kontak</div>

            <div class="form-group">
                <label class="form-label">Email <span class="rv-req">*</span></label>
                <input type="email" name="site_email" class="form-control @error('site_email') is-invalid @enderror"
                    value="{{ $val('site_email') }}" maxlength="150">
                @error('site_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="rv-two rv-two-tight">
                <div class="form-group">
                    <label class="form-label">Telepon</label>
                    <input type="text" name="site_phone" class="form-control @error('site_phone') is-invalid @enderror"
                        value="{{ $val('site_phone') }}" placeholder="0812xxxxxxx" maxlength="20">
                    @error('site_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">WhatsApp</label>
                    <input type="text" name="site_whatsapp" class="form-control @error('site_whatsapp') is-invalid @enderror"
                        value="{{ $val('site_whatsapp') }}" placeholder="6281xxxxxxx" maxlength="20">
                    @error('site_whatsapp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="rv-hint">Awali dengan 62. Dipakai untuk tombol chat dan konsultasi Rinova Tech.</div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Alamat</label>
                <input type="text" name="site_address" class="form-control @error('site_address') is-invalid @enderror"
                    value="{{ $val('site_address') }}" maxlength="255">
                @error('site_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    {{-- ================= LINI ================= --}}
    <section class="rv-pane" data-pane="lini">
        <input type="hidden" name="lines_submitted" value="1">
        <div class="card">
            <div class="card-header"><i class="fas fa-th-large"></i> Lini RINOVA</div>
            <div class="rv-hint" style="margin-bottom:1rem;">
                Lini yang dimatikan disembunyikan dari menu admin, dan nantinya dari website dan aplikasi.
                Data di dalamnya tidak dihapus.
            </div>

            <div class="rv-lines">
                @foreach ($lines as $key => $line)
                    @php
                        $enabled = old('lines_submitted') ? (bool) old("lines.$key") : $line['enabled'];
                        $default = $lineDefaults[$key] ?? [];
                    @endphp
                    <div class="rv-line">
                        <label class="rv-switch">
                            <input type="checkbox" name="lines[{{ $key }}]" value="1" {{ $enabled ? 'checked' : '' }}>
                            <span class="rv-switch-ui"></span>
                        </label>
                        <span class="rv-avatar rv-avatar-alt"><i class="fas {{ $line['icon'] }}"></i></span>
                        <div class="rv-line-fields">
                            <input type="text" name="line_name[{{ $key }}]" class="form-control"
                                value="{{ old("line_name.$key", $s["line_{$key}_name"] ?? '') }}"
                                placeholder="{{ $default['name'] ?? $line['name'] }}" maxlength="60">
                            <input type="text" name="line_tagline[{{ $key }}]" class="form-control"
                                value="{{ old("line_tagline.$key", $s["line_{$key}_tagline"] ?? '') }}"
                                placeholder="{{ $default['tagline'] ?? $line['tagline'] }}" maxlength="150">
                        </div>
                        <code class="rv-line-path">{{ $line['path'] }}</code>
                    </div>
                @endforeach
            </div>
            <div class="rv-hint" style="margin-top:0.8rem;">Nama dan tagline boleh dikosongkan untuk memakai teks bawaan (terlihat abu-abu).</div>
        </div>
    </section>

    {{-- ================= YOUTUBE ================= --}}
    <section class="rv-pane" data-pane="youtube">
        <div class="card rv-narrow">
            <div class="card-header"><i class="fab fa-youtube" style="color:#EF4444;"></i> Channel YouTube</div>
            <div class="form-group">
                <label class="form-label">Nama channel</label>
                <input type="text" name="youtube_channel_name" class="form-control @error('youtube_channel_name') is-invalid @enderror"
                    value="{{ $val('youtube_channel_name') }}" maxlength="100">
                @error('youtube_channel_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label">URL channel</label>
                <input type="url" name="youtube_channel_url" class="form-control @error('youtube_channel_url') is-invalid @enderror"
                    value="{{ $val('youtube_channel_url') }}" placeholder="https://youtube.com/@channel" maxlength="255">
                @error('youtube_channel_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="rv-hint">Link yang dibuka member saat diminta subscribe untuk akses kursus.</div>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Channel ID</label>
                <input type="text" name="youtube_channel_id" class="form-control @error('youtube_channel_id') is-invalid @enderror"
                    value="{{ $val('youtube_channel_id') }}" placeholder="UC..." maxlength="100">
                @error('youtube_channel_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    {{-- ================= SEO ================= --}}
    <section class="rv-pane" data-pane="seo">
        <div class="card rv-narrow">
            <div class="card-header"><i class="fas fa-search"></i> SEO</div>
            <div class="form-group">
                <label class="form-label">Meta title</label>
                <input type="text" name="meta_title" class="form-control @error('meta_title') is-invalid @enderror"
                    value="{{ $val('meta_title') }}" maxlength="255" data-count="70">
                @error('meta_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label">Meta description</label>
                <textarea name="meta_description" class="form-control @error('meta_description') is-invalid @enderror"
                    rows="3" maxlength="255" data-count="160">{{ $val('meta_description') }}</textarea>
                @error('meta_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label">Meta keywords</label>
                <input type="text" name="meta_keywords" class="form-control @error('meta_keywords') is-invalid @enderror"
                    value="{{ $val('meta_keywords') }}" maxlength="255">
                @error('meta_keywords') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Google Analytics ID</label>
                <input type="text" name="google_analytics_id" class="form-control @error('google_analytics_id') is-invalid @enderror"
                    value="{{ $val('google_analytics_id') }}" placeholder="G-XXXXXXXXXX" maxlength="50">
                @error('google_analytics_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    {{-- ================= FOOTER ================= --}}
    <section class="rv-pane" data-pane="footer">
        <div class="card rv-narrow">
            <div class="card-header"><i class="fas fa-shoe-prints"></i> Footer website</div>
            <div class="form-group">
                <label class="form-label">Copyright</label>
                <input type="text" name="footer_copyright" class="form-control @error('footer_copyright') is-invalid @enderror"
                    value="{{ $val('footer_copyright') }}" maxlength="255">
                @error('footer_copyright') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Deskripsi footer</label>
                <textarea name="footer_description" class="form-control @error('footer_description') is-invalid @enderror"
                    rows="3" maxlength="500">{{ $val('footer_description') }}</textarea>
                @error('footer_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </section>

    {{-- ================= HALAMAN LEGAL (W3.1) ================= --}}
    <section class="rv-pane" data-pane="legal">
        <div class="card">
            <div class="card-header"><i class="fas fa-file-contract"></i> Halaman legal</div>
            <div class="rv-hint" style="margin-bottom:1rem;">
                Kosongkan untuk memakai teks bawaan yang sudah disiapkan. Format sederhana tanpa HTML:
                <code># Judul</code>, <code>## Sub judul</code>, baris diawali <code>- </code> untuk daftar, dan baris kosong untuk paragraf baru.
                Tanggal "berlaku sejak" diperbarui otomatis setiap isinya diubah.
            </div>
            @foreach (['page_terms' => ['Syarat & Ketentuan', 'legal.terms'], 'page_privacy' => ['Kebijakan Privasi', 'legal.privacy'], 'page_delete_account' => ['Hapus Akun', 'legal.delete-account']] as $key => [$label, $route])
                <div class="form-group">
                    <label class="form-label">
                        {{ $label }}
                        <a href="{{ route($route) }}" target="_blank" rel="noopener" class="rv-muted" style="margin-left:0.5rem;">lihat halaman <i class="fas fa-external-link-alt"></i></a>
                    </label>
                    <textarea name="{{ $key }}" class="form-control @error($key) is-invalid @enderror" rows="8"
                        placeholder="Kosong = teks bawaan">{{ $val($key) }}</textarea>
                    @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if (! empty($s[$key . '_updated']))
                        <div class="rv-hint">Berlaku sejak {{ $s[$key . '_updated'] }}</div>
                    @endif
                </div>
            @endforeach
            <div class="rv-hint">Link untuk Play Console: Kebijakan Privasi <code>{{ route('legal.privacy') }}</code>, Hapus Akun <code>{{ route('legal.delete-account') }}</code>.</div>
        </div>
    </section>

    {{-- Tombol simpan (semua tab kecuali Email) --}}
    <div class="rv-savebar" id="saveBar">
        <span><i class="fas fa-info-circle"></i> Isian di semua tab disimpan sekaligus.</span>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Simpan pengaturan</button>
    </div>
</form>

{{-- ================= EMAIL (form terpisah) ================= --}}
<section class="rv-pane" data-pane="email">
    <div class="rv-two">
        <div class="card">
            <div class="card-header"><i class="fas fa-server"></i> Konfigurasi email server</div>
            <table class="rv-kv">
                <tr><th>Mailer</th><td><code>{{ $mail['mailer'] }}</code></td></tr>
                <tr><th>Host</th><td><code>{{ $mail['host'] }}</code></td></tr>
                <tr><th>Port</th><td><code>{{ $mail['port'] }}</code></td></tr>
                <tr><th>Enkripsi</th><td><code>{{ $mail['encryption'] }}</code></td></tr>
                <tr><th>Username</th><td>{!! $mail['username_set'] ? '<span class="status verified">terisi</span>' : '<span class="status inactive">kosong</span>' !!}</td></tr>
                <tr><th>Password</th><td>{!! $mail['password_set'] ? '<span class="status verified">terisi</span>' : '<span class="status inactive">kosong</span>' !!}</td></tr>
                <tr><th>Pengirim</th><td>{{ $mail['from_name'] }} &lt;{{ $mail['from_address'] }}&gt;</td></tr>
            </table>
            <div class="rv-hint" style="margin-top:1rem;">
                Nilai ini dibaca dari file <code>.env</code> di server (MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD,
                MAIL_ENCRYPTION, MAIL_FROM_ADDRESS). Demi keamanan, password SMTP tidak disimpan di database dan tidak
                bisa diubah dari halaman ini.
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fas fa-paper-plane"></i> Kirim email tes</div>
            <form method="POST" action="{{ route('admin.settings.test-mail') }}">
                @csrf
                <div class="form-group">
                    <label class="form-label">Kirim ke</label>
                    <input type="email" name="test_email" class="form-control @error('test_email') is-invalid @enderror"
                        value="{{ old('test_email', auth()->user()->email) }}" required maxlength="150">
                    @error('test_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn-primary"><i class="fas fa-paper-plane"></i> Kirim email tes</button>
                <div class="rv-hint" style="margin-top:0.8rem;">Maksimal 3 kali per menit. Hasilnya juga tercatat di audit log.</div>
            </form>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
(function () {
    var tabs = document.querySelectorAll('.rv-tab');
    var panes = document.querySelectorAll('.rv-pane');
    var saveBar = document.getElementById('saveBar');
    var activeInput = document.getElementById('activeTab');

    function show(name) {
        var found = false;
        tabs.forEach(function (t) { var on = t.dataset.tab === name; t.classList.toggle('active', on); if (on) { found = true; } });
        if (!found) { name = 'identitas'; tabs[0].classList.add('active'); }
        panes.forEach(function (p) { p.classList.toggle('active', p.dataset.pane === name); });
        if (saveBar) { saveBar.style.display = name === 'email' ? 'none' : ''; }
        if (activeInput) { activeInput.value = name; }
        if (history.replaceState) { history.replaceState(null, '', '#' + name); }
    }

    tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.tab); }); });

    // Tab awal: tab yang punya error validasi, lalu hash URL, lalu Identitas.
    var firstError = document.querySelector('.rv-pane .is-invalid');
    var start = firstError ? firstError.closest('.rv-pane').dataset.pane : (location.hash || '#identitas').slice(1);
    show(start);

    // Pratinjau gambar
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var img = document.getElementById(input.dataset.preview);
            if (!img || !input.files || !input.files[0]) { return; }
            var r = new FileReader();
            r.onload = function (e) {
                img.src = e.target.result;
                img.classList.remove('is-empty');
                var empty = img.parentNode.querySelector('.rv-file-empty');
                if (empty) { empty.classList.add('is-hidden'); }
            };
            r.readAsDataURL(input.files[0]);
        });
    });

    // Pemilih warna <-> isian teks
    var swatch = document.getElementById('colorSwatch');
    function paint() {
        var a = document.getElementById('brand_primary_color').value || '#F4C430';
        var b = document.getElementById('brand_secondary_color').value || '#FAD689';
        if (swatch) { swatch.style.background = 'linear-gradient(135deg, ' + a + ', ' + b + ')'; }
    }
    document.querySelectorAll('input[type=color][data-color-for]').forEach(function (picker) {
        var text = document.getElementById(picker.dataset.colorFor);
        picker.addEventListener('input', function () { text.value = picker.value.toUpperCase(); paint(); });
        text.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(text.value)) { picker.value = text.value; }
            paint();
        });
    });

    // Penghitung karakter SEO
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var limit = parseInt(el.dataset.count, 10);
        var tip = document.createElement('div');
        tip.className = 'rv-hint';
        el.parentNode.insertBefore(tip, el.nextSibling);
        function upd() {
            var n = el.value.length;
            tip.textContent = n + ' karakter (ideal maks ' + limit + ')';
            tip.style.color = n > limit ? '#F59E0B' : '';
        }
        el.addEventListener('input', upd);
        upd();
    });
})();
</script>
@endpush