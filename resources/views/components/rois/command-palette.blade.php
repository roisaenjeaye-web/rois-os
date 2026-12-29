@props(['app' => 'rois-os'])
@php
    $items = [
        ['label' => 'Overview Dashboard', 'meta' => 'Personal OS · /dashboard', 'url' => '/dashboard'],
        ['label' => 'Input Center', 'meta' => 'Personal OS · Quick Entry', 'url' => '/dashboard?tab=input'],
        ['label' => 'Tugas & Deadline', 'meta' => 'Personal OS · Tasks', 'url' => '/dashboard?tab=tasks'],
        ['label' => 'Jadwal Kuliah', 'meta' => 'Personal OS · Kampus', 'url' => '/dashboard?tab=schedules'],
        ['label' => 'Absensi 15 Pertemuan', 'meta' => 'Personal OS · Kampus', 'url' => '/dashboard?tab=attendance'],
        ['label' => 'Kalender & Classroom', 'meta' => 'Personal OS · Sync', 'url' => '/dashboard?tab=calendar'],
        ['label' => 'Cashflow & Budget', 'meta' => 'Personal OS · Finance', 'url' => '/dashboard?tab=cashflows'],
        ['label' => 'Jurnal Trading XAUUSD', 'meta' => 'Personal OS · Trading', 'url' => '/dashboard?tab=trades'],
        ['label' => 'Kingdom Jockey', 'meta' => 'Personal OS · Bisnis', 'url' => '/dashboard?tab=kingdom'],
        ['label' => 'Goals & AI Coach', 'meta' => 'Personal OS · Growth', 'url' => '/dashboard?tab=goals'],
        ['label' => 'Perawatan Cupang', 'meta' => 'Personal OS · Hobi', 'url' => '/dashboard?tab=betta'],
        ['label' => 'Workout & Game', 'meta' => 'Personal OS · Lifestyle', 'url' => '/dashboard?tab=lifestyle'],
        ['label' => 'Catatan', 'meta' => 'Personal OS · Notes', 'url' => '/dashboard?tab=notes'],
        ['label' => 'Command Center Overview', 'meta' => 'Server · /command', 'url' => '/command'],
        ['label' => 'VPS & Docker Monitoring', 'meta' => 'Server · /command/vps', 'url' => '/command/vps'],
        ['label' => 'Security & 2FA Center', 'meta' => 'Server · /command/security', 'url' => '/command/security'],
        ['label' => 'Operations & Backups', 'meta' => 'Server · /command/ops', 'url' => '/command/ops'],
        ['label' => 'Stok RoK (Admin)', 'meta' => 'Tim Kerja · :8081', 'url' => 'http://31.58.231.46/stok'],
        ['label' => 'CalcPro', 'meta' => 'Utility · /calc/', 'url' => 'http://31.58.231.46/calc/'],
    ];
@endphp

<div id="roisCmdBackdrop" class="rois-cmd-backdrop" role="dialog" aria-modal="true" aria-labelledby="roisCmdLabel">
    <div class="rois-cmd-dialog">
        <div class="rois-cmd-input-wrap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path>
            </svg>
            <input id="roisCmdInput" type="text" class="rois-cmd-input" placeholder="Ketik halaman, monitoring, atau ganti tema..." aria-label="Cari perintah atau halaman" />
            <span id="roisCmdLabel" class="rois-cmd-kbd">Esc</span>
        </div>
        <div id="roisCmdList" class="rois-cmd-list" role="listbox"></div>
    </div>
</div>

<script>
(function () {
    const items = @json($items);
    items.push({ label: 'Ganti Tema (Light / Dark Mode)', meta: 'Tampilan', action: 'theme' });
    const backdrop = document.getElementById('roisCmdBackdrop');
    const input = document.getElementById('roisCmdInput');
    const list = document.getElementById('roisCmdList');
    let selectedIdx = 0;
    let filtered = items.slice();

    function runItem(item) {
        closePalette();
        if (item.action === 'theme') {
            if (typeof window.roisToggleTheme === 'function') window.roisToggleTheme();
            return;
        }
        if (item.url) window.location.href = item.url;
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
    function openPalette() {
        if (!backdrop) return;
        backdrop.classList.add('open');
        input.value = '';
        filtered = items.slice();
        selectedIdx = 0;
        render();
        setTimeout(() => input.focus(), 10);
    }
    function closePalette() {
        if (backdrop) backdrop.classList.remove('open');
    }
    window.roisOpenCmdPalette = openPalette;
    window.roisCloseCmdPalette = closePalette;
    if (input) {
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            filtered = items.filter(it => (it.label + ' ' + it.meta).toLowerCase().includes(q));
            selectedIdx = 0;
            render();
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); selectedIdx = Math.min(selectedIdx + 1, Math.max(0, filtered.length - 1)); render(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); selectedIdx = Math.max(0, selectedIdx - 1); render(); }
            else if (e.key === 'Enter' && filtered[selectedIdx]) { e.preventDefault(); runItem(filtered[selectedIdx]); }
            else if (e.key === 'Escape') { closePalette(); }
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', (e) => { if (e.target === backdrop) closePalette(); });
    }
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (backdrop && backdrop.classList.contains('open')) closePalette(); else openPalette();
        } else if (e.key === 'Escape' && backdrop && backdrop.classList.contains('open')) {
            closePalette();
        }
    });
})();
</script>
