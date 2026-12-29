@extends('layouts.app')

@section('title', trim(View::yieldContent('title', 'Command Center — rois-os')))

@section('content')
@stack('head-scripts')
<div class="relative z-10 flex min-h-screen">
    @include('partials.rois-sidebar', ['activeCmdRoute' => request()->route()?->getName() ?? 'command.overview'])

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="nv-nav sticky top-0 z-40">
            <div class="mx-auto flex h-16 max-w-[1280px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" id="mobileMenuToggle" onclick="toggleMobileSidebar()" aria-label="Buka Sidebar" aria-expanded="false" class="flex h-10 w-10 shrink-0 flex-col items-center justify-center gap-[4px] rounded-xl border border-nova-border bg-nova-bg2 text-nova-text2 lg:hidden">
                        <span class="nv-burger-line nv-burger-top"></span><span class="nv-burger-line nv-burger-mid"></span><span class="nv-burger-line nv-burger-bot"></span>
                    </button>
                    <div class="min-w-0">
                        <h1 class="font-display truncate text-lg font-extrabold tracking-tight text-nova-text">@yield('page_title', 'Command Center')</h1>
                        <p class="truncate text-xs text-nova-text3">Server &amp; Monitoring — rois-os Unified Control Plane</p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span id="roisLivePill" class="rois-badge rois-badge-warn rois-num">● Connecting…</span>
                    <button type="button" onclick="window.roisOpenCmdPalette && window.roisOpenCmdPalette()" class="nv-btn-ghost inline-flex items-center gap-2 px-3 py-2 text-xs font-medium">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span class="hidden sm:inline">Cari Cepat</span>
                        <kbd class="hidden md:inline rounded border border-nova-border2 bg-nova-bg3 px-1.5 py-0.5 font-mono text-[10px] text-nova-text3">Ctrl K</kbd>
                    </button>
                </div>
            </div>
        </header>

        <main class="rois-cmd-scope mx-auto w-full max-w-[1280px] flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @yield('cmd_content')
        </main>
    </div>
</div>

<div id="roisDrawerBackdrop" class="rois-drawer-backdrop" onclick="roisCloseDrawer()"></div>
<aside id="roisDrawer" class="rois-drawer" aria-hidden="true">
    <div class="p-4 border-b border-[var(--rois-border)] flex items-center justify-between">
        <h3 id="roisDrawerTitle" class="m-0 text-sm font-bold">Detail</h3>
        <button type="button" onclick="roisCloseDrawer()" class="rois-btn rois-btn-sm">✕</button>
    </div>
    <div id="roisDrawerBody" class="p-4 flex-1 overflow-y-auto text-sm"></div>
</aside>

<div id="roisSudoModal" class="rois-modal-backdrop" role="dialog" aria-modal="true" aria-label="Konfirmasi Sudo">
    <div class="rois-modal p-5">
        <h3 class="m-0 text-base font-bold">Konfirmasi Keamanan (Sudo Mode)</h3>
        <p class="mt-1 mb-3 text-xs text-[var(--rois-text-muted)]">Masukkan password owner untuk membuka izin aksi sensitif selama 15 menit.</p>
        <input id="roisSudoPassword" type="password" class="rois-input" placeholder="Password owner" autocomplete="current-password">
        <div id="roisSudoErr" class="text-xs mt-2 hidden" style="color:var(--rois-danger-text);"></div>
        <div class="flex justify-end gap-2 mt-4">
            <button type="button" class="rois-btn" onclick="roisCloseSudo()">Batal</button>
            <button type="button" class="rois-btn rois-btn-primary" onclick="roisSubmitSudo()">Konfirmasi</button>
        </div>
    </div>
</div>
<div id="roisToast" class="rois-toast"></div>

<script>
const ROIS_CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
function roisOpenDrawer(t, h){document.getElementById('roisDrawerTitle').textContent=t;document.getElementById('roisDrawerBody').innerHTML=h;document.getElementById('roisDrawerBackdrop').classList.add('is-open');document.getElementById('roisDrawer').classList.add('is-open');}
function roisCloseDrawer(){document.getElementById('roisDrawerBackdrop').classList.remove('is-open');document.getElementById('roisDrawer').classList.remove('is-open');}
function roisToast(m, ok=true){const e=document.getElementById('roisToast');e.textContent=m;e.style.borderColor=ok?'var(--rois-ok-border)':'var(--rois-danger-border)';e.classList.add('is-open');setTimeout(()=>e.classList.remove('is-open'),3200);}
let _sudoResolve=null;
function roisRequireSudo(){return new Promise(r=>{_sudoResolve=r;document.getElementById('roisSudoErr').classList.add('hidden');document.getElementById('roisSudoPassword').value='';document.getElementById('roisSudoModal').classList.add('is-open');setTimeout(()=>document.getElementById('roisSudoPassword').focus(),50);});}
function roisCloseSudo(){document.getElementById('roisSudoModal').classList.remove('is-open');if(_sudoResolve){_sudoResolve(false);_sudoResolve=null;}}
async function roisSubmitSudo(){const pw=document.getElementById('roisSudoPassword').value,err=document.getElementById('roisSudoErr');const res=await fetch('{{ route("security.sudo.confirm") }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':ROIS_CSRF,'Accept':'application/json'},body:JSON.stringify({password:pw})});const d=await res.json().catch(()=>({}));if(!res.ok||!d.ok){err.textContent=d.message||'Password tidak valid.';err.classList.remove('hidden');return;}document.getElementById('roisSudoModal').classList.remove('is-open');if(_sudoResolve){_sudoResolve(true);_sudoResolve=null;}}
async function roisApiPost(u,p={}){let r=await fetch(u,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':ROIS_CSRF,'Accept':'application/json'},body:JSON.stringify(p)});let d=await r.json().catch(()=>({}));if(r.status===423&&d.code==='SUDO_REQUIRED'){const ok=await roisRequireSudo();if(!ok)return{ok:false,status:423,data:d};r=await fetch(u,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':ROIS_CSRF,'Accept':'application/json'},body:JSON.stringify(p)});d=await r.json().catch(()=>({}));}return{ok:r.ok&&d.ok!==false,status:r.status,data:d};}
window.roisOpenPalette=()=>window.roisOpenCmdPalette&&window.roisOpenCmdPalette();
window.roisStream=(function(){const subs=new Set();let es=null,ri=0,tm=null;const ds=[1000,2000,5000,15000,30000],pill=document.getElementById('roisLivePill');function sp(c,t){if(!pill)return;pill.className='rois-badge rois-num '+c;pill.textContent=t;}function conn(){if(es||document.visibilityState==='hidden')return;try{es=new EventSource('/command/stream/live');}catch(e){return;}es.onopen=()=>{ri=0;sp('rois-badge-ok','● Live');};es.onmessage=ev=>{try{const d=JSON.parse(ev.data);subs.forEach(fn=>fn(d));sp('rois-badge-ok',`● Live ${Math.round(d.cpu?.total_pct??0)}%`);}catch(e){}};es.onerror=()=>{disc();if(document.visibilityState==='hidden')return;sp('rois-badge-warn','● Reconnecting…');tm=setTimeout(conn,ds[Math.min(ri++,ds.length-1)]);};}function disc(){if(tm){clearTimeout(tm);tm=null;}if(es){es.close();es=null;}}document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden'){disc();sp('rois-badge-info','● Paused');}else conn();});if(document.visibilityState!=='hidden')conn();return{subscribe:fn=>subs.add(fn),connect:conn,disconnect:disc};})();
</script>
@stack('scripts')
@endsection
