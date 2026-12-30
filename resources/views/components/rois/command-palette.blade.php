@props(['app' => 'rois-os'])
@php
    $items = [
        ['label' => 'Overview Personal OS', 'meta' => 'Personal · /dashboard', 'url' => '/dashboard'],
        ['label' => 'Catat Cepat (Quick Drawer)', 'meta' => 'Aksi · Ctrl J', 'action' => 'quick-capture'],
        ['label' => 'Input Center Lengkap (11 Form)', 'meta' => 'Personal · /dashboard?tab=input', 'url' => '/dashboard?tab=input'],
        ['label' => 'Tugas & Deadline', 'meta' => 'Personal · Tasks', 'url' => '/dashboard?tab=tasks'],
        ['label' => 'Jadwal Kuliah', 'meta' => 'Kampus · Schedules', 'url' => '/dashboard?tab=schedules'],
        ['label' => 'Absensi 15 Pertemuan', 'meta' => 'Kampus · Attendance', 'url' => '/dashboard?tab=attendance'],
        ['label' => 'Kalender & Classroom', 'meta' => 'Personal · Calendar', 'url' => '/dashboard?tab=calendar'],
        ['label' => 'Cashflow & Budget', 'meta' => 'Finansial · Cashflow', 'url' => '/dashboard?tab=cashflows'],
        ['label' => 'Jurnal Trading XAUUSD', 'meta' => 'Finansial · Trades', 'url' => '/dashboard?tab=trades'],
        ['label' => 'Kingdom Jockey', 'meta' => 'Bisnis · Orders', 'url' => '/dashboard?tab=kingdom'],
        ['label' => 'Goals & AI Coach', 'meta' => 'Personal · Goals', 'url' => '/dashboard?tab=goals'],
        ['label' => 'Perawatan Cupang', 'meta' => 'Personal · Aquarium', 'url' => '/dashboard?tab=betta'],
        ['label' => 'Workout & Game (3D Studio)', 'meta' => 'Personal · Lifestyle', 'url' => '/dashboard?tab=lifestyle'],
        ['label' => 'Catatan & Second Brain', 'meta' => 'Personal · Notes', 'url' => '/dashboard?tab=notes'],
        ['label' => 'Command Center Overview', 'meta' => 'Server · /command', 'url' => '/command'],
        ['label' => 'VPS Telemetry & Docker', 'meta' => 'Server · /command/vps', 'url' => '/command/vps'],
        ['label' => 'Security Radar & 2FA', 'meta' => 'Server · /command/security', 'url' => '/command/security'],
        ['label' => 'Ops, Backups & Approvals', 'meta' => 'Server · /command/ops', 'url' => '/command/ops'],
        ['label' => 'Developer Portal & OpenAPI', 'meta' => 'Server · /command/developer', 'url' => '/command/developer'],
        ['label' => 'Export Data JSON (rois-os)', 'meta' => 'Portabilitas · Download', 'url' => '/command/api/export-json'],
        ['label' => 'Ganti Tema (Gelap / Terang)', 'meta' => 'Tampilan', 'action' => 'theme'],
    ];
@endphp
<div id="roisCmdBackdrop" class="rois-cmd-backdrop" role="dialog" aria-modal="true" aria-labelledby="roisCmdTitle">
    <div class="rois-cmd-dialog">
        <span id="roisCmdTitle" class="sr-only">Command Palette Navigasi Cepat</span>
        <div class="rois-cmd-input-wrap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input id="roisCmdInput" type="text" class="rois-cmd-input" placeholder="Ketik halaman, aksi cepat, atau ganti tema…" autocomplete="off" />
            <span class="rois-cmd-kbd">Esc</span>
        </div>
        <div id="roisCmdList" class="rois-cmd-list" role="listbox"></div>
    </div>
</div>
<script>
(function(){
    const items = @json($items);
    const bd = document.getElementById('roisCmdBackdrop');
    const inp = document.getElementById('roisCmdInput');
    const ls = document.getElementById('roisCmdList');
    let idx = 0, fl = items.slice();

    function run(it) {
        cls();
        if (it.action === 'theme') { window.roisToggleTheme && window.roisToggleTheme(); return; }
        if (it.action === 'quick-capture') {
            if (document.getElementById('rsQuickDrawer') && window.openQuickCapture) window.openQuickCapture('task');
            else location.href = '/dashboard?tab=input';
            return;
        }
        if (it.url) location.href = it.url;
    }

    function ren() {
        ls.innerHTML = '';
        if (!fl.length) {
            const e = document.createElement('div');
            e.className = 'rois-cmd-meta';
            e.style.padding = '16px 14px';
            e.textContent = 'Tidak ada hasil yang cocok.';
            ls.appendChild(e);
            return;
        }
        fl.forEach((it, i) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'rois-cmd-item';
            b.setAttribute('role', 'option');
            b.setAttribute('aria-selected', i === idx ? 'true' : 'false');
            const s1 = document.createElement('span'); s1.textContent = it.label;
            const s2 = document.createElement('span'); s2.className = 'rois-cmd-meta'; s2.textContent = it.meta;
            b.appendChild(s1); b.appendChild(s2);
            b.onclick = () => run(it);
            ls.appendChild(b);
        });
    }

    function opn() {
        if (!bd) return;
        bd.classList.add('open');
        inp.value = ''; fl = items.slice(); idx = 0; ren();
        window.RoisDialog ? window.RoisDialog.open(bd, cls) : setTimeout(() => inp.focus(), 15);
    }

    function cls() {
        if (!bd || !bd.classList.contains('open')) return;
        bd.classList.remove('open');
        window.RoisDialog && window.RoisDialog.close(bd);
    }

    window.roisOpenCmdPalette = opn;
    window.roisCloseCmdPalette = cls;
    window.openCommandPalette = opn;
    window.closeCommandPalette = cls;

    if (inp) {
        inp.oninput = () => {
            const q = inp.value.trim().toLowerCase();
            fl = items.filter((x) => (x.label + ' ' + x.meta).toLowerCase().includes(q));
            idx = 0; ren();
        };
        inp.onkeydown = (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); idx = Math.min(idx + 1, Math.max(0, fl.length - 1)); ren(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); idx = Math.max(0, idx - 1); ren(); }
            else if (e.key === 'Enter' && fl[idx]) { e.preventDefault(); run(fl[idx]); }
            else if (e.key === 'Escape') { e.preventDefault(); cls(); }
        };
    }
    if (bd) bd.onclick = (e) => { if (e.target === bd) cls(); };
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            bd && bd.classList.contains('open') ? cls() : opn();
        }
    });
})();
</script>
