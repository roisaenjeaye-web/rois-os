<!doctype html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi 2FA — ROIS-OS</title>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    <style>
        body { background: var(--rois-bg); color: var(--rois-text); font-family: var(--rois-font-sans); min-height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; padding: 16px; }
        .card { background: var(--rois-surface-1); border: 1px solid var(--rois-border-strong); border-radius: 14px; padding: 28px; width: 100%; max-width: 380px; }
        input { width: 100%; box-sizing: border-box; padding: 12px; background: var(--rois-surface-2); border: 1px solid var(--rois-border-strong); color: var(--rois-text); border-radius: 8px; font-family: var(--rois-font-mono); font-size: 18px; letter-spacing: 0.14em; text-align: center; }
        button { width: 100%; margin-top: 14px; padding: 11px; background: var(--rois-accent); color: #fff; border: 0; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .err { color: var(--rois-danger-text); background: var(--rois-danger-bg); border: 1px solid var(--rois-danger-border); padding: 8px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 12px; }
    </style>
<script>(function(){try{var t=localStorage.getItem('rois_theme');t=(t==='light'||t==='dark')?t:'dark';document.documentElement.classList.toggle('dark',t==='dark');document.documentElement.dataset.theme=t;}catch(e){}})();</script>
</head>
<body>
<div class="card">
    <h1 style="margin:0 0 6px;font-size:20px;">Verifikasi 2FA Owner</h1>
    <p style="margin:0 0 18px;color:var(--rois-text-muted);font-size:13px;">Masukkan 6 digit kode TOTP atau salah satu recovery code.</p>
    @if ($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ url('/2fa') }}">
        @csrf
        <input type="text" name="code" placeholder="000000" autocomplete="one-time-code" required autofocus>
        <button type="submit">Verifikasi &amp; Lanjutkan</button>
    </form>
</div>
</body>
</html>
