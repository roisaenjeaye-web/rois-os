@extends('layouts.command')
@section('title', 'Security & Auth — ROIS-OS')
@section('page_title', 'Security & Auth')

@section('cmd_content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
        <h1 class="m-0 text-xl font-bold">Security Radar &amp; Owner Fortress</h1>
        <p class="m-0 mt-0.5 text-xs text-[var(--rois-text-muted)]">Ban/unban Fail2Ban, audit login lintas aplikasi, 2FA TOTP, sesi aktif &amp; rotasi token ICS.</p>
    </div>
    <button type="button" onclick="openBanDrawer()" class="rois-btn rois-btn-primary rois-btn-sm">+ Ban IP Manual</button>
</div>

<div class="flex flex-wrap gap-1.5 mb-4">
    <button type="button" onclick="showSecTab('radar')" data-sectab="radar" class="rois-btn rois-btn-sm rois-btn-primary">Attack Radar</button>
    <button type="button" onclick="showSecTab('banned')" data-sectab="banned" class="rois-btn rois-btn-sm">Banned IPs</button>
    <button type="button" onclick="showSecTab('audit')" data-sectab="audit" class="rois-btn rois-btn-sm">Auth Audit</button>
    <button type="button" onclick="showSecTab('fortress')" data-sectab="fortress" class="rois-btn rois-btn-sm">Owner Fortress</button>
</div>

<div id="sec-radar" class="rois-card">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><span class="text-xs font-semibold text-[var(--rs-muted)]">Log Serangan Terdeteksi</span><input id="secRadarFilter" type="search" oninput="filterSecRadar(this.value)" placeholder="Filter IP, source, atau path…" class="rs-input max-w-xs py-1.5 text-xs"></div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead><tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]"><th class="py-2 pr-3">IP</th><th class="py-2 pr-3">Source</th><th class="py-2 pr-3">Severity</th><th class="py-2 pr-3">Hits</th><th class="py-2 pr-3">Path / Detail</th><th class="py-2 text-right">Aksi</th></tr></thead>
            <tbody>
            @forelse($securityEvents as $ev)
                <tr class="border-b border-[var(--rois-border)]">
                    <td class="py-2 pr-3 rois-num font-semibold">{{ $ev->attacker_ip }}</td>
                    <td class="py-2 pr-3">{{ $ev->source }}</td>
                    <td class="py-2 pr-3"><span class="rois-badge {{ $ev->severity === 'critical' ? 'rois-badge-danger' : ($ev->severity === 'high' ? 'rois-badge-warn' : 'rois-badge-info') }}">{{ $ev->severity }}</span></td>
                    <td class="py-2 pr-3 rois-num">{{ $ev->hit_count }}</td>
                    <td class="py-2 pr-3 max-w-xs truncate text-[var(--rois-text-muted)]">{{ $ev->target_path ?: $ev->raw_excerpt }}</td>
                    <td class="py-2 text-right">
                        @if($ev->is_banned)
                            <span class="rois-badge rois-badge-danger">Banned</span>
                        @else
                            <button type="button" onclick="quickBan('{{ $ev->attacker_ip }}', '{{ $ev->source === 'ssh_fail2ban' ? 'sshd' : 'nginx-botsearch-rois' }}')" class="rois-btn rois-btn-sm rois-btn-danger">Ban</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-[var(--rois-text-muted)]">Tidak ada event keamanan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="sec-banned" class="rois-card hidden">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @foreach($bannedIps as $jail => $ips)
            <div class="rois-card-elevated">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-bold text-xs rois-mono">{{ $jail }}</span>
                    <span class="rois-badge rois-badge-danger rois-num">{{ count($ips) }}</span>
                </div>
                <div class="flex flex-col gap-1.5">
                    @forelse($ips as $ip)
                        <div class="flex items-center justify-between text-xs p-1.5 rounded" style="background:var(--rois-bg);">
                            <span class="rois-num">{{ $ip }}</span>
                            <button type="button" onclick="unbanIp('{{ $ip }}', '{{ $jail }}')" class="rois-btn rois-btn-sm">Unban</button>
                        </div>
                    @empty
                        <div class="text-xs text-[var(--rois-text-muted)]">Kosong</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>

<div id="sec-audit" class="rois-card hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead><tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]"><th class="py-2 pr-3">Waktu</th><th class="py-2 pr-3">App</th><th class="py-2 pr-3">Event</th><th class="py-2 pr-3">User</th><th class="py-2">IP</th></tr></thead>
            <tbody>
            @forelse($authAudits as $a)
                <tr class="border-b border-[var(--rois-border)]">
                    <td class="py-2 pr-3 rois-num text-[var(--rois-text-muted)]">{{ $a->created_at }}</td>
                    <td class="py-2 pr-3"><span class="rois-badge rois-badge-accent">{{ $a->app_name }}</span></td>
                    <td class="py-2 pr-3"><span class="rois-badge {{ in_array($a->event_type, ['login_failed','2fa_failed','lockout']) ? 'rois-badge-danger' : 'rois-badge-ok' }}">{{ $a->event_type }}</span></td>
                    <td class="py-2 pr-3 rois-mono">{{ $a->user_email }}</td>
                    <td class="py-2 rois-num">{{ $a->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-[var(--rois-text-muted)]">Belum ada log auth.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="sec-fortress" class="hidden flex flex-col gap-4">
    <div class="rois-card">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <div><h2 class="m-0 text-sm font-bold">Two-Factor Authentication (TOTP RFC 6238)</h2><p class="m-0 text-xs text-[var(--rois-text-muted)]">Wajib sebelum akses /command atau SSO launch.</p></div>
            <span class="rois-badge {{ $twoFaEnabled ? 'rois-badge-ok' : 'rois-badge-warn' }}">{{ $twoFaEnabled ? 'Aktif' : 'Belum Aktif' }}</span>
        </div>
        @if($twoFaEnabled)
            <button type="button" onclick="disable2fa()" class="rois-btn rois-btn-sm rois-btn-danger mt-2">Nonaktifkan 2FA (Sudo)</button>
        @else
            <button type="button" onclick="setup2fa()" class="rois-btn rois-btn-sm rois-btn-primary mt-2">Aktifkan 2FA Sekarang</button>
        @endif
    </div>

    <div class="rois-card">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="m-0 text-sm font-bold">Active Sessions ({{ count($sessions) }})</h2>
            <button type="button" onclick="revokeOthers()" class="rois-btn rois-btn-sm rois-btn-danger">Logout Semua Perangkat Lain</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead><tr class="border-b border-[var(--rois-border)] text-[var(--rois-text-muted)]"><th class="py-2 pr-3">IP</th><th class="py-2 pr-3">Browser</th><th class="py-2 pr-3">Aktif Terakhir</th><th class="py-2 text-right">Aksi</th></tr></thead>
                <tbody>
                @foreach($sessions as $s)
                    <tr class="border-b border-[var(--rois-border)]">
                        <td class="py-2 pr-3 rois-num">{{ $s['ip_address'] ?: '-' }}</td>
                        <td class="py-2 pr-3 max-w-xs truncate text-[var(--rois-text-muted)]">{{ $s['user_agent'] }}</td>
                        <td class="py-2 pr-3 rois-num">{{ $s['last_activity'] }}</td>
                        <td class="py-2 text-right">@if($s['is_current'])<span class="rois-badge rois-badge-ok">Sesi Ini</span>@else<button type="button" onclick="revokeOne('{{ $s['id'] }}')" class="rois-btn rois-btn-sm rois-btn-danger">Revoke</button>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="rois-card">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <h2 class="m-0 text-sm font-bold">Private Calendar Feed (.ics)</h2>
            <button type="button" onclick="rotateIcs()" class="rois-btn rois-btn-sm rois-btn-danger">Rotate ICS Token (Sudo)</button>
        </div>
        <input id="icsUrlBox" type="text" readonly class="rois-input rois-mono text-xs" value="{{ $icsUrl }}" onclick="this.select()">
    </div>
</div>
@endsection

@push('scripts')
<script>
function filterSecRadar(q){const t=(q||"").toLowerCase().trim();document.querySelectorAll("#sec-radar tbody tr").forEach(tr=>{if(tr.children.length<2)return;tr.style.display=!t||tr.textContent.toLowerCase().includes(t)?"":"none";});}
function showSecTab(name) {
    ['radar','banned','audit','fortress'].forEach(t => {
        document.getElementById('sec-' + t).classList.toggle('hidden', t !== name);
        document.querySelector(`[data-sectab="${t}"]`).classList.toggle('rois-btn-primary', t === name);
    });
}
function openBanDrawer() {
    roisOpenDrawer('Ban IP Manual (Fail2Ban)', `
        <div class="flex flex-col gap-3">
            <div><label class="text-xs text-[var(--rois-text-muted)]">IP Address</label><input id="drBanIp" class="rois-input rois-num mt-1" placeholder="203.0.113.10"></div>
            <div><label class="text-xs text-[var(--rois-text-muted)]">Jail</label><select id="drBanJail" class="rois-input mt-1"><option value="sshd">sshd</option><option value="nginx-botsearch-rois">nginx-botsearch-rois</option><option value="nginx-auth-burst">nginx-auth-burst</option></select></div>
            <div><label class="text-xs text-[var(--rois-text-muted)]">Alasan</label><input id="drBanReason" class="rois-input mt-1" placeholder="scanner / bruteforce"></div>
            <button type="button" onclick="quickBan(document.getElementById('drBanIp').value, document.getElementById('drBanJail').value, document.getElementById('drBanReason').value)" class="rois-btn rois-btn-primary">Eksekusi Ban (Sudo)</button>
        </div>
    `);
}
async function quickBan(ip, jail, reason = 'manual') {
    const r = await roisFetch('/command/api/ban', { method: 'POST', body: { ip, jail, reason } });
    const d = await r.json();
    if (r.ok && d.ok) { roisToast(`IP ${ip} diban di ${jail}`, 'ok'); roisCloseDrawer(); setTimeout(()=>location.reload(), 600); }
    else roisToast(d.message || 'Gagal ban IP', 'err');
}
async function unbanIp(ip, jail) {
    const r = await roisFetch('/command/api/unban', { method: 'POST', body: { ip, jail } });
    const d = await r.json();
    if (r.ok && d.ok) { roisToast(`IP ${ip} di-unban`, 'ok'); setTimeout(()=>location.reload(), 600); }
    else roisToast(d.message || 'Gagal unban', 'err');
}
async function setup2fa() {
    const r = await roisFetch('/security/2fa/setup', { method: 'POST' });
    const d = await r.json();
    if (!r.ok || !d.ok) return roisToast('Gagal setup 2FA', 'err');
    roisOpenDrawer('Setup TOTP 2FA', `
        <p class="text-xs text-[var(--rois-text-muted)]">Masukkan Base32 secret ini ke Google Authenticator / Authy:</p>
        <div class="p-3 rounded-lg rois-mono text-sm font-bold mb-3 select-all" style="background:var(--rois-bg);border:1px solid var(--rois-border);">${d.secret}</div>
        <input id="totpVerifyCode" class="rois-input rois-num mb-3" placeholder="6-digit kode dari Authenticator">
        <button type="button" onclick="confirm2fa()" class="rois-btn rois-btn-primary w-full">Konfirmasi &amp; Aktifkan</button>
    `);
}
async function confirm2fa() {
    const code = document.getElementById('totpVerifyCode').value.trim();
    const r = await roisFetch('/security/2fa/confirm', { method: 'POST', body: { code } });
    const d = await r.json();
    if (!r.ok || !d.ok) return roisToast(d.message || 'Kode salah', 'err');
    roisOpenDrawer('Simpan 8 Recovery Codes', `<p class="text-xs text-[var(--rois-warn-text)] mb-2">Simpan sekarang! Kode ini hanya tampil sekali:</p><pre class="rois-mono text-xs p-3 rounded-lg" style="background:var(--rois-bg);">${(d.recovery_codes||[]).join('\n')}</pre><button type="button" onclick="location.reload()" class="rois-btn rois-btn-primary w-full mt-3">Sudah Disimpan</button>`);
}
async function disable2fa() {
    openConfirmDialog('Nonaktifkan proteksi TOTP 2FA pada akun Owner?', async () => {
    const r = await roisFetch('/security/2fa/disable', { method: 'POST' });
    if (r.ok) { roisToast('2FA dinonaktifkan', 'ok'); setTimeout(()=>location.reload(), 600); }
    }, 'Nonaktifkan 2FA');
}
async function revokeOne(id) {
    const r = await roisFetch(`/security/sessions/revoke/${encodeURIComponent(id)}`, { method: 'DELETE' });
    if (r.ok) { roisToast('Sesi dicabut', 'ok'); setTimeout(()=>location.reload(), 500); }
}
async function revokeOthers() {
    const r = await roisFetch('/security/sessions/revoke-others', { method: 'POST' });
    if (r.ok) { roisToast('Semua sesi lain dicabut', 'ok'); setTimeout(()=>location.reload(), 500); }
}
async function rotateIcs() {
    const r = await roisFetch('/security/ics/rotate', { method: 'POST' });
    const d = await r.json();
    if (r.ok && d.ok) { document.getElementById('icsUrlBox').value = d.feed_url; roisToast('Token ICS berhasil dirotasi', 'ok'); }
}
</script>
@endpush
