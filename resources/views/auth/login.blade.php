<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#176957">
    <title>Masuk · GRC Hub</title><link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}"><link rel="stylesheet" href="{{ asset('assets/app.css') }}"><script src="{{ asset('assets/app.js') }}" defer></script>
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-story" aria-labelledby="login-story-heading">
            @include('partials.brand')
            <div class="login-story-copy"><span class="login-eyebrow">A CLEARER PATH TO COMPLIANCE</span><h1 id="login-story-heading">Satu temuan. <br>Langkah nyata. <br>Risiko terkendali.</h1><p>Ruang bersama untuk melaporkan, menindaklanjuti, dan membangun kebiasaan kerja yang lebih baik.</p></div>
            <div class="login-preview" aria-label="Alur penanganan laporan">
                <div class="login-preview-top"><span class="login-preview-icon"><x-icon name="shield" /></span><div><strong>Setiap laporan punya arah.</strong><span>Dari temuan hingga penyelesaian</span></div><x-icon name="circlecheck" /></div>
                <div class="login-preview-step"><span class="login-step-dot complete"><x-icon name="check" /></span><div><strong>Laporkan temuan</strong><span>Konteks, kategori, dan bukti pendukung</span></div></div>
                <div class="login-preview-step"><span class="login-step-dot complete"><x-icon name="check" /></span><div><strong>Kolaborasi dengan tim GRC</strong><span>Penanggung jawab dan tindak lanjut jelas</span></div></div>
                <div class="login-preview-step"><span class="login-step-dot"><x-icon name="circlecheck" /></span><div><strong>Dokumentasikan hasilnya</strong><span>Riwayat penanganan yang bisa ditelusuri</span></div></div>
            </div>
            <p class="login-story-footer">GOVERNANCE · RISK · COMPLIANCE</p>
        </section>
        <section class="login-form-side" aria-labelledby="login-heading">
            <div class="login-form-inner">
                <div class="login-form-top"><span class="eyebrow">WELCOME TO GRC HUB</span>@if(config('grc.demo'))<span class="demo-tag">DEMO</span>@endif</div>
                <h2 id="login-heading">Selamat datang kembali.</h2><p class="login-subtitle">Masuk untuk melanjutkan ke workspace kamu.</p>
                @include('partials.flash')
                <form method="POST" action="{{ route('login.store') }}" class="login-form">
                    @csrf
                    <div class="field"><label class="field-label" for="email">Email</label><input class="field-control" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror></div>
                    <div class="field"><label class="field-label" for="password">Password</label><input class="field-control" id="password" type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password"></div>
                    <button class="btn btn-primary full-width login-submit" type="submit">Masuk ke workspace <x-icon name="chevron" /></button>
                </form>
                @if(config('grc.demo'))
                    <div class="demo-login-panel"><div class="demo-login-heading"><x-icon name="people" /><strong>Coba dua sudut pandang</strong></div><p>Pilih akun untuk mengisi form, lalu klik <strong>Masuk ke workspace</strong>.</p><div class="demo-login-options"><button type="button" class="demo-login-option" data-demo-email="andi@grchub.test" data-demo-password="GrcDemo!2026"><span class="avatar">AP</span><span><strong>Andi · Employee</strong><small>Buat & pantau laporan</small></span><x-icon name="chevron" /></button><button type="button" class="demo-login-option" data-demo-email="nadia@grchub.test" data-demo-password="GrcDemo!2026"><span class="avatar">NP</span><span><strong>Nadia · GRC Officer</strong><small>Tinjau & kelola tindak lanjut</small></span><x-icon name="chevron" /></button></div><p class="demo-credential">Password demo: <code>GrcDemo!2026</code></p><span class="sr-only" role="status" data-demo-status></span></div>
                @endif
                <p class="login-footer"><x-icon name="lock" />{{ config('grc.demo') ? 'Akun demo untuk eksplorasi. Gunakan data ilustrasi.' : 'Akses workspace mengikuti peran akun kamu.' }}</p>
            </div>
        </section>
    </main>
</body>
</html>
