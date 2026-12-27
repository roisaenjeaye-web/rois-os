@props(['active' => 'rois-os'])
@php
    $links = [
        ['key' => 'eco',        'label' => 'Eco Hub',       'url' => 'http://31.58.231.46/eco',           'ext' => false],
        ['key' => 'general',    'label' => 'Rois General',  'url' => 'http://31.58.231.46/general',       'ext' => false],
        ['key' => 'stok',       'label' => 'Stok RoK',      'url' => 'http://31.58.231.46/stok',          'ext' => false],
        ['key' => 'admin',      'label' => 'Admin',         'url' => 'http://31.58.231.46/admin',         'ext' => false],
        ['key' => 'operations', 'label' => 'Operations V3', 'url' => 'http://31.58.231.46/operations',    'ext' => false],
        ['key' => 'rois-os',    'label' => 'rois-os',       'url' => '/dashboard',                        'ext' => false],
        ['key' => 'email-aja',  'label' => 'email-aja ↗',   'url' => 'https://email-aja.vercel.app',      'ext' => true],
        ['key' => 'calc',       'label' => 'CalcPro',       'url' => 'http://31.58.231.46/calc/',         'ext' => false],
        ['key' => 'developer',  'label' => 'Developer',     'url' => 'http://31.58.231.46/developer',     'ext' => false],
        ['key' => 'help',       'label' => 'Help',          'url' => 'http://31.58.231.46/help',          'ext' => false],
    ];
@endphp
<nav class="rois-global-bar" aria-label="Navigasi Ekosistem ROIS">
    <div class="rois-global-bar-inner">
        <div class="rois-global-nav">
            @foreach($links as $lnk)
                <a href="{{ $lnk['url'] }}"
                   class="rois-global-link {{ $active === $lnk['key'] ? 'active' : '' }}"
                   @if($lnk['ext']) target="_blank" rel="noopener" @endif>{{ $lnk['label'] }}</a>
            @endforeach
        </div>
        <button type="button"
                class="rois-global-theme-btn"
                onclick="window.roisToggleTheme ? window.roisToggleTheme() : (function(){var d=document.documentElement.classList.toggle('dark');document.documentElement.dataset.theme=d?'dark':'light';try{localStorage.setItem('rois_theme',d?'dark':'light');}catch(e){}})()"
                aria-label="Ganti Tema Terang atau Gelap">Tema</button>
    </div>
</nav>
