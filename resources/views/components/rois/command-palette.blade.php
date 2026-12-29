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
        ['label' => 'Workout & Game (3D Studio)', 'meta' => 'Personal OS · Fitness', 'url' => '/dashboard?tab=lifestyle'],
        ['label' => 'Catatan', 'meta' => 'Personal OS · Notes', 'url' => '/dashboard?tab=notes'],
        ['label' => 'Command Center Overview', 'meta' => 'Server · /command', 'url' => '/command'],
        ['label' => 'VPS & Docker Monitoring', 'meta' => 'Server · /command/vps', 'url' => '/command/vps'],
        ['label' => 'Security & 2FA Center', 'meta' => 'Server · /command/security', 'url' => '/command/security'],
        ['label' => 'Ops & Backups', 'meta' => 'Server · /command/ops', 'url' => '/command/ops'],
        ['label' => 'Rois General (Telemetry)', 'meta' => 'Admin · /general', 'url' => 'http://31.58.231.46/general'],
        ['label' => 'Eco Hub (Ringkasan Admin)', 'meta' => 'Admin · /eco', 'url' => 'http://31.58.231.46/eco'],
        ['label' => 'Operations V3', 'meta' => 'Admin · /operations', 'url' => 'http://31.58.231.46/operations'],
        ['label' => 'Developer Portal & OpenAPI', 'meta' => 'Admin · /developer', 'url' => 'http://31.58.231.46/developer'],
        ['label' => 'RoK Joki (Stok & Admin)', 'meta' => 'Tim Kerja · /stok', 'url' => 'http://31.58.231.46/stok'],
        ['label' => 'email-aja (Web Publik)', 'meta' => 'Terpisah · Vercel', 'url' => 'https://email-aja.vercel.app'],
        ['label' => 'CalcPro', 'meta' => 'Utility · /calc/', 'url' => 'http://31.58.231.46/calc/'],
    ];
@endphp
<div id="roisCmdBackdrop" class="rois-cmd-backdrop" role="dialog" aria-modal="true" aria-labelledby="roisCmdLabel">
    <div class="rois-cmd-dialog">
        <div class="rois-cmd-input-wrap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input id="roisCmdInput" type="text" class="rois-cmd-input" placeholder="Cari fitur, monitoring, email-aja, atau ganti tema..." />
            <span id="roisCmdLabel" class="rois-cmd-kbd">Esc</span>
        </div>
        <div id="roisCmdList" class="rois-cmd-list" role="listbox"></div>
    </div>
</div>
<script>
(function(){const items=@json($items);items.push({label:'Ganti Tema (Light / Dark Mode)',meta:'Tampilan',action:'theme'});const bd=document.getElementById('roisCmdBackdrop'),inp=document.getElementById('roisCmdInput'),ls=document.getElementById('roisCmdList');let idx=0,fl=items.slice();function run(it){cls();if(it.action==='theme'){window.roisToggleTheme&&window.roisToggleTheme();return;}if(it.url)location.href=it.url;}function ren(){ls.innerHTML='';if(!fl.length){const e=document.createElement('div');e.className='rois-cmd-meta';e.style.padding='14px 12px';e.textContent='Tidak ada hasil yang cocok.';ls.appendChild(e);return;}fl.forEach((it,i)=>{const b=document.createElement('button');b.type='button';b.className='rois-cmd-item';b.setAttribute('aria-selected',i===idx?'true':'false');b.innerHTML='<span>'+it.label+'</span><span class="rois-cmd-meta">'+it.meta+'</span>';b.onclick=()=>run(it);ls.appendChild(b);});}function opn(){if(!bd)return;bd.classList.add('open');inp.value='';fl=items.slice();idx=0;ren();setTimeout(()=>inp.focus(),10);}function cls(){if(bd)bd.classList.remove('open');}window.roisOpenCmdPalette=opn;window.roisCloseCmdPalette=cls;if(inp){inp.oninput=()=>{const q=inp.value.trim().toLowerCase();fl=items.filter(x=>(x.label+' '+x.meta).toLowerCase().includes(q));idx=0;ren();};inp.onkeydown=e=>{if(e.key==='ArrowDown'){e.preventDefault();idx=Math.min(idx+1,Math.max(0,fl.length-1));ren();}else if(e.key==='ArrowUp'){e.preventDefault();idx=Math.max(0,idx-1);ren();}else if(e.key==='Enter'&&fl[idx]){e.preventDefault();run(fl[idx]);}else if(e.key==='Escape')cls();};}if(bd)bd.onclick=e=>{if(e.target===bd)cls();};document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();bd&&bd.classList.contains('open')?cls():opn();}else if(e.key==='Escape'&&bd&&bd.classList.contains('open'))cls();});})();
</script>
