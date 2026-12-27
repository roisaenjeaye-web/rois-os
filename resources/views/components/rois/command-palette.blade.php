@props(['app' => 'rois-os'])
@php
    $items = $app === 'rok-db'
        ? [
            ['label' => 'Stok & Akun RoK', 'meta' => 'rok-db · /stok', 'url' => '/stok'],
            ['label' => 'Panel Admin & Antrean Order', 'meta' => 'rok-db · /admin', 'url' => '/admin'],
            ['label' => 'Kalkulator Pajak 19%', 'meta' => 'rok-db · /calculator', 'url' => '/calculator'],
            ['label' => 'Dashboard Ringkas', 'meta' => 'rok-db · /dashboard', 'url' => '/dashboard'],
            ['label' => 'Health Check JSON', 'meta' => 'rok-db · /api/health', 'url' => '/api/health'],
            ['label' => 'Buka rois-os (Productivity Hub)', 'meta' => 'Ekosistem · :8082', 'url' => 'http://31.58.231.46:8082/dashboard'],
        ]
        : [
            ['label' => 'Overview Dashboard', 'meta' => 'rois-os · /dashboard', 'url' => '/dashboard'],
            ['label' => 'Input Center', 'meta' => 'rois-os · Quick Entry', 'url' => '/dashboard?section=input'],
            ['label' => 'Daftar Tugas', 'meta' => 'rois-os · Tasks', 'url' => '/dashboard?section=tasks'],
            ['label' => 'Jadwal Kuliah & Absensi', 'meta' => 'rois-os · Kampus', 'url' => '/dashboard?section=schedules'],
            ['label' => 'Cashflow & Budget Control', 'meta' => 'rois-os · Finance', 'url' => '/dashboard?section=cashflows'],
            ['label' => 'Jurnal Trading XAUUSD', 'meta' => 'rois-os · Trading', 'url' => '/dashboard?section=trades'],
            ['label' => 'Health Check JSON', 'meta' => 'rois-os · /api/health', 'url' => '/api/health'],
            ['label' => 'ROIS Ecosystem Hub (Portal Utama)', 'meta' => 'Portal 1-URL · :80/eco', 'url' => 'http://31.58.231.46/eco'],
            ['label' => 'Rois General (Monitoring)', 'meta' => 'Ekosistem · :8081/general', 'url' => 'http://31.58.231.46:8081/general'],
            ['label' => 'Operations Center V3', 'meta' => 'Ekosistem · :8081/operations', 'url' => 'http://31.58.231.46:8081/operations'],
            ['label' => 'email-aja (Email App)', 'meta' => 'Ekosistem · Vercel', 'url' => 'https://email-aja.vercel.app'],
            ['label' => 'Buka rok-db (RoK Operations)', 'meta' => 'Ekosistem · :8081', 'url' => 'http://31.58.231.46:8081/stok'],
        ];
@endphp

<button type="button" class="rois-cmd-fab" onclick="window.roisOpenCmdPalette()" aria-label="Buka Command Palette (Ctrl+K)">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path>
    </svg>
    <span>Cari Cepat</span>
    <kbd class="rois-cmd-kbd">Ctrl+K</kbd>
</button>

<div id="roisCmdBackdrop" class="rois-cmd-backdrop" role="dialog" aria-modal="true" aria-labelledby="roisCmdLabel">
    <div class="rois-cmd-dialog">
        <div class="rois-cmd-input-wrap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path>
            </svg>
            <input id="roisCmdInput" type="text" class="rois-cmd-input" placeholder="Ketik halaman, modul, atau ganti tema..." aria-label="Cari perintah atau halaman" />
            <span id="roisCmdLabel" class="rois-cmd-kbd">Esc</span>
        </div>
        <div id="roisCmdList" class="rois-cmd-list" role="listbox"></div>
    </div>
</div>

<script>
(function () {
    const items = @json($items);
    items.push({ label: 'Ganti Tema (Light / Dark Mode)', meta: 'Tampilan ROIS', action: 'theme' });

    const backdrop = document.getElementById('roisCmdBackdrop');
    const input = document.getElementById('roisCmdInput');
    const list = document.getElementById('roisCmdList');
    let selectedIdx = 0;
    let filtered = items.slice();

    function applyRoisTheme(theme) {
        document.documentElement.classList.toggle('dark', theme === 'dark');
        document.documentElement.dataset.theme = theme;
        try { localStorage.setItem('rois_theme', theme); } catch (e) {}
    }
    if (typeof window.toggleRoisTheme !== 'function') {
        window.toggleRoisTheme = function () {
            const cur = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
            applyRoisTheme(cur === 'dark' ? 'light' : 'dark');
        };
    }

    function render() {
        list.innerHTML = '';
        if (!filtered.length) {
            const empty = document.createElement('div');
            empty.className = 'rois-cmd-meta';
            empty.style.padding = '14px 12px';
            empty.textContent = 'Tidak ada hasil yang cocok.';
            list.appendChild(empty);
            return;
        }
        filtered.forEach((item, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'rois-cmd-item';
            btn.setAttribute('role', 'option');
            btn.setAttribute('aria-selected', idx === selectedIdx ? 'true' : 'false');
            btn.innerHTML = '<span>' + item.label + '</span><span class="rois-cmd-meta">' + item.meta + '</span>';
            btn.addEventListener('click', () => runItem(item));
            list.appendChild(btn);
        });
    }

    function runItem(item) {
        close();
        if (item.action === 'theme') {
            window.toggleRoisTheme();
        } else if (item.url) {
            window.location.href = item.url;
        }
    }

    function open() {
        filtered = items.slice();
        selectedIdx = 0;
        input.value = '';
        backdrop.classList.add('open');
        render();
        setTimeout(() => input.focus(), 10);
    }

    function close() {
        backdrop.classList.remove('open');
    }

    window.roisOpenCmdPalette = open;

    input.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        filtered = items.filter(i => i.label.toLowerCase().includes(q) || i.meta.toLowerCase().includes(q));
        selectedIdx = 0;
        render();
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown' && filtered.length) {
            e.preventDefault();
            selectedIdx = (selectedIdx + 1) % filtered.length;
            render();
        } else if (e.key === 'ArrowUp' && filtered.length) {
            e.preventDefault();
            selectedIdx = (selectedIdx - 1 + filtered.length) % filtered.length;
            render();
        } else if (e.key === 'Enter' && filtered[selectedIdx]) {
            e.preventDefault();
            runItem(filtered[selectedIdx]);
        } else if (e.key === 'Escape') {
            close();
        }
    });

    backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) close();
    });

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            backdrop.classList.contains('open') ? close() : open();
        }
    });
})();
</script>
