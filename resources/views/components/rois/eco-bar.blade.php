@props(['active' => 'rois-os'])
@php
    $links = [
        ['key' => 'command',    'label' => 'Command Center', 'url' => '/command',                        'ext' => false],
        ['key' => 'rois-os',    'label' => 'Personal OS',    'url' => '/dashboard',                      'ext' => false],
        ['key' => 'stok',       'label' => 'Stok RoK',       'url' => 'http://31.58.231.46/stok',        'ext' => false],
        ['key' => 'eco',        'label' => 'Eco Hub',        'url' => 'http://31.58.231.46/eco',         'ext' => false],
        ['key' => 'email-aja',  'label' => 'email-aja ↗',    'url' => 'https://email-aja.vercel.app',    'ext' => true],
        ['key' => 'calc',       'label' => 'CalcPro',        'url' => 'http://31.58.231.46/calc/',       'ext' => false],
    ];
@endphp
<nav class="rois-global-bar" aria-label="Navigasi Ekosistem ROIS">
    <div class="rois-global-bar-inner">
        <a href="/command" class="rois-global-brand">
            <span class="rois-global-brand-dot">◈</span>
            <span>ROIS</span>
        </a>
        <div class="rois-global-nav">
            @foreach($links as $lnk)
                <a href="{{ $lnk['url'] }}"
                   class="rois-global-link {{ $active === $lnk['key'] ? 'active' : '' }}"
                   @if($lnk['ext']) target="_blank" rel="noopener" @endif>{{ $lnk['label'] }}</a>
            @endforeach
        </div>
        <button type="button"
                class="rois-global-theme-btn"
                onclick="window.roisToggleTheme ? window.roisToggleTheme() : (function(){var el=document.documentElement,d=el.classList.toggle('dark');el.dataset.theme=d?'dark':'light';try{localStorage.setItem('rois_theme',d?'dark':'light');}catch(e){}})()"
                aria-label="Ganti Tema Terang atau Gelap">◐ Tema</button>
    </div>
</nav>
