/* ROIS-OS Telemetry Lab v4 — Live Hub-and-Spoke Ecosystem Graph, Analog Speedometer Gauge & $ tail -f Stream */
(function () {
  'use strict';

    if (typeof CanvasRenderingContext2D !== 'undefined' && !CanvasRenderingContext2D.prototype.roundRect) {
    CanvasRenderingContext2D.prototype.roundRect = function (x, y, w, h, r) {
      var rad = typeof r === 'number' ? r : (Array.isArray(r) ? r[0] : 0);
      this.moveTo(x + rad, y);
      this.arcTo(x + w, y, x + w, y + h, rad);
      this.arcTo(x + w, y + h, x, y + h, rad);
      this.arcTo(x, y + h, x, y, rad);
      this.arcTo(x, y, x + w, y, rad);
      this.closePath();
      return this;
    };
  }

  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function isDark() {
    return document.documentElement.classList.contains('dark');
  }

  /* ==================== 1. LIVE WIB CLOCK ==================== */
  function startWibClock() {
    var els = document.querySelectorAll('[data-wib-clock]');
    if (!els.length) return;
    function tick() {
      var now = new Date();
      var txt = now.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false });
      els.forEach(function (el) { el.textContent = txt + ' WIB'; });
    }
    tick();
    setInterval(tick, 1000);
  }

  /* ==================== 2. LIVE HUB-AND-SPOKE ECOSYSTEM GRAPH (Panel 01) ==================== */
  function mountTopologyGraph() {
    var canvas = document.getElementById('roisNodeTopology');
    if (!canvas || canvas.dataset.rtMounted === '1') return;
    canvas.dataset.rtMounted = '1';
    var ctx = canvas.getContext('2d');
    if (!ctx) return;

    var cfg = {};
    try { cfg = JSON.parse(canvas.getAttribute('data-topo-config') || '{}'); } catch (_) {}

    var clusters = [
      { id: 'rok-db', label: 'rok-db/', color: '#1d4ed8', darkColor: '#60a5fa', angle: -2.12, dist: 0.30, count: Math.max(4, Math.min(18, cfg.rokKingdoms || 10)), url: 'http://31.58.231.46/stok', meta: 'Business · RoK Joki' },
      { id: '9router', label: '9router/', color: '#059669', darkColor: '#34d399', angle: -0.72, dist: 0.33, count: Math.max(4, Math.min(16, (cfg.aiKeys || 5) + 3)), url: '/command/vps', meta: 'AI Guard · Keys' },
      { id: 'email-aja', label: 'email-aja/', color: '#0284c7', darkColor: '#22d3ee', angle: 0.42, dist: 0.34, count: 8, url: 'https://email-aja.vercel.app', meta: 'Outreach · Vercel' },
      { id: 'security', label: 'security/', color: '#d97706', darkColor: '#fbbf24', angle: 2.38, dist: 0.31, count: Math.max(3, Math.min(14, (cfg.activeBans || 2) + 3)), url: '/command/security', meta: 'Fail2Ban · Radar' },
      { id: 'calcpro', label: 'calcpro/', color: '#64748b', darkColor: '#94a3b8', angle: 1.56, dist: 0.33, count: 5, url: 'http://31.58.231.46/calc/', meta: 'Utility · Precision' }
    ];

    var satellites = [];
    clusters.forEach(function (cl, ci) {
      for (var i = 0; i < cl.count; i++) {
        var a = (Math.PI * 2 * i) / cl.count + (ci * 0.4);
        var r = 18 + ((i * 13) % 28);
        satellites.push({
          ci: ci,
          ang: a,
          rad: r,
          spd: (0.004 + (i % 4) * 0.0015) * (i % 2 === 0 ? 1 : -1),
          size: 2.2 + (i % 3) * 0.9
        });
      }
    });

    var packets = [];
    var signalCount = 0;
    var hoverCluster = -1;
    var mx = -999, my = -999;

    function spawnPacket(ci) {
      var idx = typeof ci === 'number' ? ci : Math.floor(Math.random() * clusters.length);
      packets.push({ ci: idx, t: 0, dir: Math.random() > 0.35 ? 1 : -1, spd: 0.016 + Math.random() * 0.014 });
      signalCount++;
      if (packets.length > 26) packets.shift();
    }
    for (var p = 0; p < 8; p++) spawnPacket(p % clusters.length);

    canvas.addEventListener('pointermove', function (e) {
      var r = canvas.getBoundingClientRect();
      mx = e.clientX - r.left;
      my = e.clientY - r.top;
    }, { passive: true });
    canvas.addEventListener('pointerleave', function () { mx = -999; my = -999; hoverCluster = -1; }, { passive: true });
    canvas.addEventListener('click', function () {
      if (hoverCluster >= 0 && clusters[hoverCluster]) {
        var u = clusters[hoverCluster].url;
        if (u.startsWith('http')) window.open(u, '_blank', 'noopener');
        else window.location.href = u;
      }
    });

    var statsEl = document.getElementById('rtTopoStats');

    function draw(now) {
      var rect = canvas.getBoundingClientRect();
      if (rect.width < 10 || rect.height < 10) return;
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      var w = Math.round(rect.width), h = Math.round(rect.height);
      if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
      }
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, w, h);

      var dark = isDark();
      var compact = w < 480;
      var cx = w * (compact ? 0.50 : 0.57);
      var cy = h * 0.52;
      var t = now * 0.001;

      hoverCluster = -1;
      var cPos = clusters.map(function (cl, idx) {
        var rx = cx + Math.cos(cl.angle + (REDUCED ? 0 : Math.sin(t * 0.35 + idx) * 0.04)) * (w * (compact ? cl.dist * 0.96 : cl.dist));
        var ry = cy + Math.sin(cl.angle + (REDUCED ? 0 : Math.cos(t * 0.3 + idx) * 0.05)) * (h * 0.34);
        rx = Math.max(54, Math.min(w - 54, rx));
        ry = Math.max(36, Math.min(h - 36, ry));
        var d = Math.hypot(mx - rx, my - ry);
        if (d < 46) hoverCluster = idx;
        return { x: rx, y: ry, col: dark ? cl.darkColor : cl.color };
      });
      canvas.style.cursor = hoverCluster >= 0 ? 'pointer' : 'default';

      // Spokes from center hub to cluster anchors
      cPos.forEach(function (pt, idx) {
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.lineTo(pt.x, pt.y);
        ctx.strokeStyle = hoverCluster === idx
          ? pt.col
          : (dark ? 'rgba(148,163,184,0.18)' : 'rgba(15,23,42,0.12)');
        ctx.lineWidth = hoverCluster === idx ? 1.8 : 1;
        ctx.stroke();
      });

      // Satellite sub-nodes + micro-links
      satellites.forEach(function (s) {
        if (!REDUCED) s.ang += s.spd;
        var base = cPos[s.ci];
        var sx = base.x + Math.cos(s.ang) * s.rad;
        var sy = base.y + Math.sin(s.ang) * (s.rad * 0.72);

        ctx.beginPath();
        ctx.moveTo(base.x, base.y);
        ctx.lineTo(sx, sy);
        ctx.strokeStyle = dark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.08)';
        ctx.lineWidth = 0.7;
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(sx, sy, s.size, 0, Math.PI * 2);
        ctx.fillStyle = base.col + (hoverCluster === s.ci ? 'ee' : '88');
        ctx.fill();
      });

      // Animated data packets along spokes
      packets.forEach(function (pk) {
        if (!REDUCED) pk.t += pk.spd;
        if (pk.t >= 1) { pk.t = 0; pk.ci = Math.floor(Math.random() * clusters.length); signalCount++; }
        var base = cPos[pk.ci];
        var u = pk.dir > 0 ? pk.t : (1 - pk.t);
        var px = cx + (base.x - cx) * u;
        var py = cy + (base.y - cy) * u;
        ctx.beginPath();
        ctx.arc(px, py, 3, 0, Math.PI * 2);
        ctx.fillStyle = base.col;
        ctx.fill();
      });

      // Cluster anchor pills (like short/ medium/ long/ in editorial telemetry!)
      ctx.font = '600 10.5px "JetBrains Mono", monospace';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      cPos.forEach(function (pt, idx) {
        var cl = clusters[idx];
        var label = cl.label;
        var tw = ctx.measureText(label).width + 14;
        var th = 20;
        var bx = pt.x - tw / 2, by = pt.y - th / 2;

        ctx.beginPath();
        ctx.roundRect(bx, by, tw, th, 6);
        ctx.fillStyle = dark ? '#0e131e' : '#ffffff';
        ctx.fill();
        ctx.strokeStyle = hoverCluster === idx ? pt.col : (dark ? 'rgba(148,163,184,0.3)' : 'rgba(15,23,42,0.18)');
        ctx.lineWidth = hoverCluster === idx ? 1.5 : 1;
        ctx.stroke();

        ctx.fillStyle = hoverCluster === idx ? pt.col : (dark ? '#e2e8f0' : '#0f172a');
        ctx.fillText(label, pt.x, pt.y + 0.5);
      });

      // Center ROIS Hub
      var pulse = REDUCED ? 0 : (Math.sin(t * 2.4) * 3);
      ctx.beginPath();
      ctx.arc(cx, cy, 24 + pulse, 0, Math.PI * 2);
      ctx.fillStyle = dark ? 'rgba(59,130,246,0.16)' : 'rgba(29,78,216,0.11)';
      ctx.fill();

      ctx.beginPath();
      ctx.arc(cx, cy, 17, 0, Math.PI * 2);
      ctx.fillStyle = dark ? '#2563eb' : '#1d4ed8';
      ctx.fill();

      ctx.fillStyle = '#ffffff';
      ctx.font = '800 11px "Urbanist", "Plus Jakarta Sans", sans-serif';
      ctx.fillText('R', cx, cy + 0.5);

      // Hub subtitle tag
      var hubTag = 'rois-os · hub';
      ctx.font = '600 9.5px "JetBrains Mono", monospace';
      var htw = ctx.measureText(hubTag).width + 12;
      ctx.beginPath();
      ctx.roundRect(cx - htw / 2, cy + 22, htw, 17, 5);
      ctx.fillStyle = dark ? '#151c2b' : '#ffffff';
      ctx.fill();
      ctx.strokeStyle = dark ? 'rgba(96,165,250,0.45)' : 'rgba(29,78,216,0.35)';
      ctx.lineWidth = 1;
      ctx.stroke();
      ctx.fillStyle = dark ? '#93c5fd' : '#1d4ed8';
      ctx.fillText(hubTag, cx, cy + 30.5);

      if (statsEl) {
        var totalNodes = satellites.length + clusters.length + 1;
        if (hoverCluster >= 0 && clusters[hoverCluster]) {
          var hc = clusters[hoverCluster];
          statsEl.textContent = hc.label + ' · ' + hc.meta + ' · klik untuk buka';
        } else {
          statsEl.textContent = 'nodes ' + totalNodes + ' · links ' + (satellites.length + clusters.length) + ' · signals ' + signalCount;
        }
      }
    }

    draw(performance.now());
    function loop(now) {
      if (!document.hidden && canvas.isConnected) draw(REDUCED ? now * 0.45 : now);
      requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);

    // Hook into SSE stream so real server ticks fire fresh live packets
    if (window.roisStream && typeof window.roisStream.subscribe === 'function') {
      window.roisStream.subscribe(function () {
        spawnPacket(0);
        spawnPacket(1);
      });
    }
  }

  /* ==================== 3. ANALOG PRECISION SPEEDOMETER GAUGE (Panel 03) ==================== */
  var gauges = {};
  function mountGauge(canvasId, initVal, unit, label) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    var ctx = canvas.getContext('2d');
    if (!ctx) return null;
    var state = { current: initVal || 0, target: initVal || 0 };

    function render() {
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      var w = 180, h = 128;
      if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
      }
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, w, h);

      var dark = isDark();
      var cx = w / 2, cy = 72, r = 56;
      var startA = Math.PI * 0.86, endA = Math.PI * 2.14;
      var totalTicks = 28;

      for (var i = 0; i <= totalTicks; i++) {
        var frac = i / totalTicks;
        var a = startA + (endA - startA) * frac;
        var active = frac <= Math.min(1, Math.max(0, state.current / 100));
        var col = frac < 0.55 ? (dark ? '#34d399' : '#059669')
                : frac < 0.80 ? (dark ? '#fbbf24' : '#d97706')
                : (dark ? '#fb7185' : '#e11d48');
        var inner = i % 7 === 0 ? r - 11 : r - 7;
        ctx.beginPath();
        ctx.moveTo(cx + Math.cos(a) * inner, cy + Math.sin(a) * inner);
        ctx.lineTo(cx + Math.cos(a) * r, cy + Math.sin(a) * r);
        ctx.strokeStyle = active ? col : (dark ? 'rgba(148,163,184,0.22)' : 'rgba(15,23,42,0.14)');
        ctx.lineWidth = i % 7 === 0 ? 2.4 : 1.5;
        ctx.lineCap = 'round';
        ctx.stroke();
      }

      // Precision needle (sweeps cleanly across open upper arc with zero label collision)
      var clamped = Math.min(100, Math.max(0, state.current));
      var na = startA + (endA - startA) * (clamped / 100);
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.lineTo(cx + Math.cos(na) * (r - 15), cy + Math.sin(na) * (r - 15));
      ctx.strokeStyle = dark ? '#f1f5f9' : '#0f172a';
      ctx.lineWidth = 2.4;
      ctx.lineCap = 'round';
      ctx.stroke();

      ctx.beginPath();
      ctx.arc(cx, cy, 4.5, 0, Math.PI * 2);
      ctx.fillStyle = dark ? '#60a5fa' : '#1d4ed8';
      ctx.fill();

      // Digital readout & mono label placed cleanly below pivot
      ctx.fillStyle = dark ? '#f1f5f9' : '#0f172a';
      ctx.font = '800 19px "Urbanist", "Plus Jakarta Sans", sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(clamped.toFixed(1) + unit, cx, cy + 25);

      ctx.fillStyle = dark ? '#94a3b8' : '#64748b';
      ctx.font = '600 9.5px "JetBrains Mono", monospace';
      ctx.fillText(label, cx, cy + 41);
    }

    render();
    var api = {
      set(val) {
        state.target = Number(val) || 0;
        if (REDUCED) { state.current = state.target; render(); return; }
        function anim() {
          state.current += (state.target - state.current) * 0.18;
          render();
          if (Math.abs(state.target - state.current) > 0.15) requestAnimationFrame(anim);
          else { state.current = state.target; render(); }
        }
        requestAnimationFrame(anim);
      },
      redraw: render
    };
    gauges[canvasId] = api;
    return api;
  }

  /* ==================== 4. LIVE $ tail -f STREAM APPENDER (Panel 02) ==================== */
  function appendTailLine(code, cls, msg, lat) {
    var box = document.getElementById('roisTailLog');
    if (!box) return;
    var row = document.createElement('div');
    row.className = 'rt-log-line';
    var ts = new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false });

    var sTs = document.createElement('span'); sTs.className = 'rt-log-ts'; sTs.textContent = ts;
    var sCode = document.createElement('span'); sCode.className = 'rt-log-code ' + cls; sCode.textContent = code;
    var sMsg = document.createElement('span'); sMsg.className = 'rt-log-msg'; sMsg.textContent = msg;
    var sLat = document.createElement('span'); sLat.className = 'rt-log-lat'; sLat.textContent = lat || '';

    row.appendChild(sTs); row.appendChild(sCode); row.appendChild(sMsg); row.appendChild(sLat);
    var cmdHead = box.querySelector('.rt-term-cmd');
    if (cmdHead && cmdHead.nextSibling) box.insertBefore(row, cmdHead.nextSibling);
    else box.appendChild(row);

    var lines = box.querySelectorAll('.rt-log-line');
    if (lines.length > 35) lines[lines.length - 1].remove();
  }

  /* ==================== 5. COMMAND STRIP (Panel 00) ==================== */
  function initCommandStrip() {
    var form = document.getElementById('rtQuickCmdForm');
    if (!form) return;
    var input = document.getElementById('rtQuickCmdInput');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = (input?.value || '').trim();
      var low = q.toLowerCase();
      if (!q) {
        if (window.roisOpenCmdPalette) window.roisOpenCmdPalette();
        return;
      }
      var mode = form.getAttribute('data-strip-mode') || 'command';
      if (mode === 'command') {
        if (/vps|docker|cpu|ram|container/.test(low)) { window.location.href = '/command/vps'; return; }
        if (/sec|ban|2fa|auth|radar|ip/.test(low)) { window.location.href = '/command/security'; return; }
        if (/ops|backup|cron|incident|approv/.test(low)) { window.location.href = '/command/ops'; return; }
        if (/dev|api|openapi/.test(low)) { window.location.href = '/command/developer'; return; }
        if (/calc/.test(low)) { window.open('http://31.58.231.46/calc/', '_blank', 'noopener'); return; }
        if (/email/.test(low)) { window.open('https://email-aja.vercel.app', '_blank', 'noopener'); return; }
        if (/personal|dashboard|home/.test(low)) { window.location.href = '/dashboard'; return; }
        if (window.roisOpenCmdPalette) window.roisOpenCmdPalette();
      } else {
        // Personal OS instant command / quick capture prefill
        if (/server|vps|command/.test(low)) { window.location.href = '/command'; return; }
        if (/cupang|betta|ikan/.test(low)) { window.location.href = '/dashboard?tab=betta'; return; }
        if (/trade|xau|gold|trading/.test(low)) { window.location.href = '/dashboard?tab=trades'; return; }
        if (/kas|uang|cash|budget|keluar|masuk/.test(low)) {
          if (typeof window.openQuickCapture === 'function') { window.openQuickCapture('cashflow'); return; }
          window.location.href = '/dashboard?tab=cashflows'; return;
        }
        if (/ai|coach|goal/.test(low)) { window.location.href = '/dashboard?tab=goals'; return; }
        if (typeof window.openQuickCapture === 'function') {
          window.openQuickCapture('task');
          setTimeout(function () {
            var titleInput = document.querySelector('#quickCaptureDrawer input[name="title"]');
            if (titleInput) { titleInput.value = q; titleInput.focus(); }
          }, 80);
        } else {
          window.location.href = '/dashboard?tab=tasks';
        }
      }
      if (input) input.value = '';
    });
  }

  function boot() {
    startWibClock();
    mountTopologyGraph();
    initCommandStrip();

    var cpuEl = document.getElementById('roisCpuGauge');
    var ramEl = document.getElementById('roisRamGauge');
    var cpuG = cpuEl ? mountGauge('roisCpuGauge', parseFloat(cpuEl.dataset.init || '0'), '%', 'CPU LOAD') : null;
    var ramG = ramEl ? mountGauge('roisRamGauge', parseFloat(ramEl.dataset.init || '0'), '%', 'RAM USED') : null;

    if (window.roisStream && typeof window.roisStream.subscribe === 'function') {
      window.roisStream.subscribe(function (d) {
        var cpu = Number(d.cpu?.total_pct ?? 0);
        var ram = Number(d.memory?.used_pct ?? 0);
        var rx = Number(d.network?.rx_kbps ?? 0);
        var tx = Number(d.network?.tx_kbps ?? 0);
        var keys = d.private_services?.['9router_guard']?.active_keys ?? 0;
        if (cpuG) cpuG.set(cpu);
        if (ramG) ramG.set(ram);
        var gSwap = document.getElementById('rtGaugeSwap');
        if (gSwap && d.memory) gSwap.textContent = (d.memory.swap_used_mb ?? 0) + ' MB';
        var gLoad = document.getElementById('rtGaugeLoad');
        if (gLoad && d.cpu?.load) gLoad.textContent = d.cpu.load.join(' / ');
        var gNet = document.getElementById('rtGaugeNet');
        if (gNet) gNet.textContent = rx.toFixed(1) + 'k / ' + tx.toFixed(1) + 'k';

        var codeCls = cpu > 85 || ram > 90 ? 'is-err' : (cpu > 65 ? 'is-warn' : 'is-ok');
        appendTailLine('200', codeCls, 'sse · cpu ' + cpu.toFixed(1) + '% · ram ' + ram.toFixed(1) + '% · 9r ' + keys + 'k', rx.toFixed(0) + 'k/s');
      });
    }

    window.addEventListener('rois:theme-changed', function () {
      Object.values(gauges).forEach(function (g) { if (g) g.redraw(); });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
