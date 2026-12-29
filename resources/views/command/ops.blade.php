@extends('layouts.command')
@section('title', 'Ops & Backups — ROIS-OS')
@section('page_title', 'Ops & Backups')

@section('cmd_content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
        <h1 class="m-0 text-xl font-bold">Operations, DR &amp; Approvals</h1>
        <p class="m-0 mt-0.5 text-xs text-[var(--rois-text-muted)]">Insiden aktif, verifikasi backup checksum, antrean approval &amp; riwayat cron.</p>
    </div>
    <div class="flex flex-wrap gap-2"><a href="{{ route('command.api.export-json') }}" class="rois-btn rois-btn-sm">↓ Export JSON</a><button type="button" onclick="runBackupNow()" class="rois-btn rois-btn-primary rois-btn-sm">↻ Run Backup Now (Sudo)</button></div>
</div>

<div class="flex flex-wrap gap-1.5 mb-4">
    <button type="button" onclick="showOpsTab('incidents')" data-opstab="incidents" class="rois-btn rois-btn-sm rois-btn-primary">Incidents</button>
    <button type="button" onclick="showOpsTab('backups')" data-opstab="backups" class="rois-btn rois-btn-sm">DR &amp; Backups</button>
    <button type="button" onclick="showOpsTab('approvals')" data-opstab="approvals" class="rois-btn rois-btn-sm">Approvals</button>
    <button type="button" onclick="showOpsTab('cron')" data-opstab="cron" class="rois-btn rois-btn-sm">Cron &amp; Services</button>
</div>

<div id="ops-incidents" class="rois-card">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><span class="text-xs font-semibold text-[var(--rs-muted)]">Daftar Insiden</span><div class="rs-chip-group"><button type="button" data-inc-filter="all" onclick="filterOpsIncidents('all',this)" class="rs-chip-btn is-active">Semua</button><button type="button" data-inc-filter="open" onclick="filterOpsIncidents('open',this)" class="rs-chip-btn">Aktif Saja</button></div></div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead><tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]"><th class="py-2 pr-3">Title</th><th class="py-2 pr-3">Severity</th><th class="py-2 pr-3">Status</th><th class="py-2 text-right">Aksi</th></tr></thead>
            <tbody>
            @forelse($incidents as $inc)
                <tr data-inc-row="1" class="border-b border-[var(--rois-border)]">
                    <td class="py-2 pr-3"><div class="font-semibold">{{ $inc->title }}</div><div class="text-[11px] text-[var(--rois-text-muted)]">{{ $inc->details }}</div></td>
                    <td class="py-2 pr-3"><span class="rois-badge {{ $inc->severity === 'critical' ? 'rois-badge-danger' : 'rois-badge-warn' }}">{{ $inc->severity }}</span></td>
                    <td class="py-2 pr-3"><span class="rois-badge {{ $inc->status === 'resolved' ? 'rois-badge-ok' : 'rois-badge-info' }}">{{ $inc->status }}</span></td>
                    <td class="py-2 text-right whitespace-nowrap">
                        @if($inc->status === 'open')<button type="button" onclick="incAct({{ $inc->id }}, 'ack')" class="rois-btn rois-btn-sm mr-1">Ack</button>@endif
                        @if($inc->status !== 'resolved')<button type="button" onclick="incAct({{ $inc->id }}, 'resolve')" class="rois-btn rois-btn-sm rois-btn-ok">Resolve</button>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-[var(--rois-text-muted)]">Tidak ada insiden.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="ops-backups" class="rois-card hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead><tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]"><th class="py-2 pr-3">File</th><th class="py-2 pr-3">Size</th><th class="py-2 pr-3">SHA-256</th><th class="py-2 pr-3">Integrity</th><th class="py-2">Waktu</th></tr></thead>
            <tbody>
            @forelse($backups as $b)
                <tr class="border-b border-[var(--rois-border)]">
                    <td class="py-2 pr-3 rois-mono">{{ $b->target_name }}</td>
                    <td class="py-2 pr-3 rois-num">{{ $b->size_mb }} MB</td>
                    <td class="py-2 pr-3 rois-num">{{ substr($b->checksum_sha256, 0, 14) }}…</td>
                    <td class="py-2 pr-3"><span class="rois-badge {{ $b->integrity_status === 'verified' ? 'rois-badge-ok' : 'rois-badge-danger' }}">{{ $b->integrity_status }}</span></td>
                    <td class="py-2 rois-num text-[var(--rois-text-muted)]">{{ $b->backed_up_at }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-[var(--rois-text-muted)]">Belum ada riwayat backup dari Control Plane. Klik Run Backup Now.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="ops-approvals" class="rois-card hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead><tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]"><th class="py-2 pr-3">App / Action</th><th class="py-2 pr-3">Summary</th><th class="py-2 pr-3">Status</th><th class="py-2 text-right">Aksi</th></tr></thead>
            <tbody>
            @forelse($approvals as $ap)
                <tr class="border-b border-[var(--rois-border)]">
                    <td class="py-2 pr-3 font-semibold">{{ $ap->app_name }} · {{ $ap->action_type }}</td>
                    <td class="py-2 pr-3">{{ $ap->summary }}</td>
                    <td class="py-2 pr-3"><span class="rois-badge rois-badge-info">{{ $ap->status }}</span></td>
                    <td class="py-2 text-right">
                        @if($ap->status === 'pending')
                            <button type="button" onclick="aprAct({{ $ap->id }}, 'approve')" class="rois-btn rois-btn-sm rois-btn-ok mr-1">Approve</button>
                            <button type="button" onclick="aprAct({{ $ap->id }}, 'reject')" class="rois-btn rois-btn-sm rois-btn-danger">Reject</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-[var(--rois-text-muted)]">Antrean approval bersih.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="ops-cron" class="hidden flex flex-col gap-4">
    <div class="rois-card">
        <h2 class="m-0 mb-3 text-sm font-bold">Latest Service Health Checks</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
            @foreach($services as $svc)
                <div class="rois-card-elevated flex items-center justify-between">
                    <div><div class="font-semibold text-xs">{{ $svc->service_name }}</div><div class="text-[11px] text-[var(--rois-text-muted)] rois-num">HTTP {{ $svc->http_code ?? '-' }} · {{ $svc->latency_ms ?? '-' }}ms</div></div>
                    <span class="rois-badge {{ $svc->status === 'up' ? 'rois-badge-ok' : 'rois-badge-danger' }}">{{ $svc->status }}</span>
                </div>
            @endforeach
        </div>
    </div>
    <div class="rois-card">
        <h2 class="m-0 mb-3 text-sm font-bold">Cron Runs History</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead><tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]"><th class="py-2 pr-3">Job</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Duration</th><th class="py-2">Waktu</th></tr></thead>
                <tbody>
                @foreach($cronRuns as $cr)
                    <tr class="border-b border-[var(--rois-border)]">
                        <td class="py-2 pr-3 rois-mono">{{ $cr->job_name }}</td>
                        <td class="py-2 pr-3"><span class="rois-badge {{ $cr->status === 'success' ? 'rois-badge-ok' : 'rois-badge-danger' }}">{{ $cr->status }}</span></td>
                        <td class="py-2 pr-3 rois-num">{{ $cr->duration_ms }} ms</td>
                        <td class="py-2 rois-num text-[var(--rois-text-muted)]">{{ $cr->ran_at }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function filterOpsIncidents(mode,btn){document.querySelectorAll("[data-inc-filter]").forEach(b=>b.classList.toggle("is-active",b===btn));let vis=0;document.querySelectorAll("#ops-incidents tbody tr[data-inc-row]").forEach(tr=>{const isRes=tr.textContent.toLowerCase().includes("resolved");const hide=(mode==="open"&&isRes);tr.style.display=hide?"none":"";if(!hide)vis++;});let em=document.getElementById("opsIncEmptyFilter");if(!em){em=document.createElement("tr");em.id="opsIncEmptyFilter";em.innerHTML='<td colspan="4" class="py-8 text-center text-xs text-[var(--rs-ok)]">● Tidak ada insiden aktif — semua riwayat sebelumnya sudah resolved.</td>';document.querySelector("#ops-incidents tbody").appendChild(em);}em.style.display=vis===0?"":"none";}
function showOpsTab(name) {
    ['incidents','backups','approvals','cron'].forEach(t => {
        document.getElementById('ops-' + t).classList.toggle('hidden', t !== name);
        document.querySelector(`[data-opstab="${t}"]`).classList.toggle('rois-btn-primary', t === name);
    });
}
async function runBackupNow() {
    roisToast('Menjalankan backup…');
    const r = await roisFetch('/command/api/backup/run', { method: 'POST' });
    const d = await r.json();
    if (r.ok && d.ok) { roisToast(`Backup ${d.backup?.integrity_status || 'ok'} (${d.backup?.size_mb || 0} MB)`, 'ok'); setTimeout(()=>location.reload(), 800); }
    else roisToast(d.message || 'Backup gagal', 'err');
}
async function incAct(id, act) {
    const r = await roisFetch(`/command/api/incidents/${id}/${act}`, { method: 'POST' });
    if (r.ok) { roisToast(`Insiden #${id} ${act}`, 'ok'); setTimeout(()=>location.reload(), 500); }
}
async function aprAct(id, dec) {
    const r = await roisFetch(`/command/api/approvals/${id}/${dec}`, { method: 'POST' });
    if (r.ok) { roisToast(`Approval #${id} ${dec}`, 'ok'); setTimeout(()=>location.reload(), 500); }
}
</script>
@endpush
