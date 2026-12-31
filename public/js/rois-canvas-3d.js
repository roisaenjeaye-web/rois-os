/* ROIS-OS Studio 3D Procedural Canvas Engine (60fps, Zero Dependencies, DPR-aware, Reduced-Motion Safe)
 * Scenes:
 *   1. data-rois-3d="login-core"          -> Interactive 3D Geodesic Core + Gyroscopic Rings + Drag Orbit
 *   2. data-rois-3d="focus-orb"           -> Living 3D Fibonacci Particle Sphere synced to Focus Timer
 *   3. data-rois-3d="infra-constellation" -> Live 3D VPS Topology synced to SSE CPU/RAM/Net + Node Hover/Click
 */
(function () {
  const REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const instances = [];

  function palette() {
    const dark = document.documentElement.classList.contains('dark');
    return dark ? {
      ink: '242,244,248',
      muted: '152,160,174',
      signal: '88,153,255',
      brass: '212,168,83',
      ok: '52,195,143',
      warn: '226,164,47',
      surface: '#111318',
      lineAlpha: 0.24
    } : {
      ink: '16,19,25',
      muted: '85,94,109',
      signal: '35,100,210',
      brass: '161,116,34',
      ok: '21,132,90',
      warn: '181,119,12',
      surface: '#ffffff',
      lineAlpha: 0.28
    };
  }

  function rot3D(p, rx, ry) {
    const cy = Math.cos(ry), sy = Math.sin(ry);
    const x1 = p.x * cy - p.z * sy;
    const z1 = p.x * sy + p.z * cy;
    const cx = Math.cos(rx), sx = Math.sin(rx);
    const y2 = p.y * cx - z1 * sx;
    const z2 = p.y * sx + z1 * cx;
    return { x: x1, y: y2, z: z2 };
  }

  function setupCanvas(canvas) {
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const rect = canvas.getBoundingClientRect();
    const w = Math.max(120, Math.round(rect.width));
    const h = Math.max(120, Math.round(rect.height));
    if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
      canvas.width = Math.round(w * dpr);
      canvas.height = Math.round(h * dpr);
    }
    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    return { ctx, w, h };
  }

  // 1. LOGIN GEODESIC CORE
  function createLoginCore(canvas) {
    const phi = (1 + Math.sqrt(5)) / 2;
    const rawVerts = [
      [-1, phi, 0], [1, phi, 0], [-1, -phi, 0], [1, -phi, 0],
      [0, -1, phi], [0, 1, phi], [0, -1, -phi], [0, 1, -phi],
      [phi, 0, -1], [phi, 0, 1], [-phi, 0, -1], [-phi, 0, 1]
    ].map(([x, y, z]) => {
      const l = Math.hypot(x, y, z);
      return { x: x / l, y: y / l, z: z / l };
    });

    const edges = [];
    for (let i = 0; i < rawVerts.length; i++) {
      for (let j = i + 1; j < rawVerts.length; j++) {
        const d = Math.hypot(rawVerts[i].x - rawVerts[j].x, rawVerts[i].y - rawVerts[j].y, rawVerts[i].z - rawVerts[j].z);
        if (d < 1.15) edges.push([i, j]);
      }
    }

    const stars = Array.from({ length: 44 }, (_, i) => {
      const a = i * 2.39996;
      const r = 1.25 + (i % 7) * 0.14;
      const y = ((i % 9) - 4) * 0.24;
      return { x: Math.cos(a) * r, y, z: Math.sin(a) * r, s: 1.1 + (i % 3) * 0.65 };
    });

    let rx = 0.32, ry = 0.4, vx = 0, vy = 0.0042;
    let dragging = false, lx = 0, ly = 0;
    let pointerX = 0, pointerY = 0;

    canvas.style.cursor = 'grab'; canvas.style.touchAction = 'none';
    canvas.addEventListener('pointerdown', (e) => {
      dragging = true; lx = e.clientX; ly = e.clientY;
      canvas.style.cursor = 'grabbing';
    });
    window.addEventListener('pointerup', () => { dragging = false; canvas.style.cursor = 'grab'; canvas.style.touchAction = 'none'; });
    window.addEventListener('pointermove', (e) => {
      const r = canvas.getBoundingClientRect();
      pointerX = ((e.clientX - r.left) / Math.max(1, r.width) - 0.5) * 2;
      pointerY = ((e.clientY - r.top) / Math.max(1, r.height) - 0.5) * 2;
      if (dragging) {
        vy = (e.clientX - lx) * 0.007;
        vx = (e.clientY - ly) * 0.007;
        ry += vy; rx += vx;
        lx = e.clientX; ly = e.clientY;
      }
    }, { passive: true });

    return function draw(t) {
      const { ctx, w, h } = setupCanvas(canvas);
      const pal = palette();
      ctx.clearRect(0, 0, w, h);

      if (!dragging) {
        ry += 0.0038 + vy * 0.92;
        rx += (0.28 + pointerY * 0.18 - rx) * 0.03 + vx * 0.92;
        vx *= 0.9; vy *= 0.94;
      }

      const cx = w * 0.5, cy = h * 0.5;
      const scale = Math.min(w, h) * 0.28;
      const fov = 3.8;
      const proj = (v) => {
        const f = fov / (fov + v.z);
        return { x: cx + v.x * scale * f, y: cy + v.y * scale * f, z: v.z, f };
      };

      // Outer gyroscopic rings
      [
        { tiltX: 1.15, tiltY: t * 0.00025, r: 1.48, color: pal.signal, a: 0.26 },
        { tiltX: -0.72, tiltY: -t * 0.00035, r: 1.28, color: pal.brass, a: 0.3 }
      ].forEach((ring) => {
        ctx.beginPath();
        for (let i = 0; i <= 72; i++) {
          const ang = (i / 72) * Math.PI * 2;
          let p = { x: Math.cos(ang) * ring.r, y: 0, z: Math.sin(ang) * ring.r };
          p = rot3D(p, ring.tiltX + rx * 0.4, ring.tiltY + ry * 0.45);
          const q = proj(p);
          if (i === 0) ctx.moveTo(q.x, q.y); else ctx.lineTo(q.x, q.y);
        }
        ctx.strokeStyle = `rgba(${ring.color},${ring.a})`;
        ctx.lineWidth = 1.1;
        ctx.stroke();
      });

      // Ambient orbiting telemetry nodes
      stars.forEach((st, idx) => {
        const p = rot3D(st, rx * 0.55, ry * 0.7 + t * 0.00018);
        const q = proj(p);
        const alpha = Math.max(0.12, Math.min(0.85, (1.4 - p.z) * 0.42));
        ctx.fillStyle = idx % 5 === 0 ? `rgba(${pal.brass},${alpha})` : `rgba(${pal.signal},${alpha * 0.85})`;
        ctx.beginPath();
        ctx.arc(q.x, q.y, st.s * q.f, 0, Math.PI * 2);
        ctx.fill();
      });

      // Geodesic wireframe icosahedron
      const tv = rawVerts.map((v) => proj(rot3D(v, rx, ry)));
      edges.forEach(([a, b], idx) => {
        const va = tv[a], vb = tv[b];
        const depth = ((va.z + vb.z) * 0.5 + 1.2) / 2.4;
        const alpha = Math.max(0.08, (1 - depth * 0.65) * (pal.lineAlpha + 0.24));
        ctx.strokeStyle = idx % 7 === 0 ? `rgba(${pal.brass},${alpha})` : `rgba(${pal.ink},${alpha})`;
        ctx.lineWidth = 1.15;
        ctx.beginPath();
        ctx.moveTo(va.x, va.y);
        ctx.lineTo(vb.x, vb.y);
        ctx.stroke();
      });

      // Inner crystal core glow
      const grad = ctx.createRadialGradient(cx, cy, 4, cx, cy, scale * 0.85);
      grad.addColorStop(0, `rgba(${pal.signal},0.22)`);
      grad.addColorStop(0.55, `rgba(${pal.brass},0.07)`);
      grad.addColorStop(1, 'rgba(0,0,0,0)');
      ctx.fillStyle = grad;
      ctx.beginPath();
      ctx.arc(cx, cy, scale * 0.85, 0, Math.PI * 2);
      ctx.fill();

      // Vertices
      tv.forEach((v, idx) => {
        const a = Math.max(0.22, Math.min(1, 0.95 - (v.z + 1) * 0.3));
        ctx.fillStyle = idx % 4 === 0 ? `rgba(${pal.brass},${a})` : `rgba(${pal.ink},${a})`;
        ctx.beginPath();
        ctx.arc(v.x, v.y, 2.5 * v.f, 0, Math.PI * 2);
        ctx.fill();
      });
    };
  }

  // 2. DASHBOARD FOCUS ORB (3D Fibonacci Sphere synced with Pomodoro Timer)
  function createFocusOrb(canvas) {
    const N = 84;
    const pts = [];
    const ga = Math.PI * (3 - Math.sqrt(5));
    for (let i = 0; i < N; i++) {
      const y = 1 - (i / (N - 1)) * 2;
      const r = Math.sqrt(Math.max(0, 1 - y * y));
      const th = ga * i;
      pts.push({ x: Math.cos(th) * r, y, z: Math.sin(th) * r, phase: i * 0.17 });
    }
    let rx = 0.2, ry = 0, pulse = 0, mx = 0, my = 0;

    canvas.addEventListener('pointermove', (e) => {
      const r = canvas.getBoundingClientRect();
      mx = ((e.clientX - r.left) / Math.max(1, r.width) - 0.5) * 1.4;
      my = ((e.clientY - r.top) / Math.max(1, r.height) - 0.5) * 1.4;
    }, { passive: true });
    canvas.addEventListener('click', () => { pulse = 1; });

    return function draw(t) {
      const { ctx, w, h } = setupCanvas(canvas);
      const pal = palette();
      ctx.clearRect(0, 0, w, h);

      const running = Boolean(window.__roisFocusActive);
      const speed = running ? 0.011 : 0.0042;
      if (!REDUCED) {
        ry += speed;
        rx += (my * 0.45 + 0.18 - rx) * 0.05;
        pulse *= 0.93;
      }

      const cx = w * 0.5, cy = h * 0.5;
      const baseR = Math.min(w, h) * 0.34;
      const breathe = REDUCED ? 1 : (1 + Math.sin(t * (running ? 0.0036 : 0.0016)) * (running ? 0.055 : 0.025) + pulse * 0.12);
      const R = baseR * breathe;
      const activeRgb = running ? pal.brass : pal.signal;

      // Ambient halo
      const g = ctx.createRadialGradient(cx, cy, 2, cx, cy, R * 1.35);
      g.addColorStop(0, `rgba(${activeRgb},${running ? 0.24 : 0.15})`);
      g.addColorStop(0.6, `rgba(${pal.ok},${running ? 0.06 : 0.03})`);
      g.addColorStop(1, 'rgba(0,0,0,0)');
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.arc(cx, cy, R * 1.35, 0, Math.PI * 2);
      ctx.fill();

      // Subtle equatorial precision ring
      ctx.beginPath();
      for (let i = 0; i <= 56; i++) {
        const a = (i / 56) * Math.PI * 2;
        const p = rot3D({ x: Math.cos(a) * 1.24, y: 0, z: Math.sin(a) * 1.24 }, rx + 0.9, ry * 0.6 + mx * 0.3);
        const f = 3.2 / (3.2 + p.z);
        const px = cx + p.x * R * f, py = cy + p.y * R * f;
        if (i === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
      }
      ctx.strokeStyle = `rgba(${activeRgb},0.28)`;
      ctx.lineWidth = 1;
      ctx.stroke();

      // Depth-sorted Fibonacci points
      const projected = pts.map((pt, idx) => {
        const p = rot3D(pt, rx, ry + mx * 0.25);
        const f = 3.2 / (3.2 + p.z);
        return { x: cx + p.x * R * f, y: cy + p.y * R * f, z: p.z, f, idx };
      }).sort((a, b) => b.z - a.z);

      projected.forEach((p) => {
        const alpha = Math.max(0.14, Math.min(0.95, 0.85 - (p.z + 1) * 0.34));
        const rad = (1.35 + (1 - (p.z + 1) * 0.5) * 1.55) * p.f;
        ctx.fillStyle = p.idx % 6 === 0
          ? `rgba(${pal.brass},${alpha})`
          : (p.idx % 3 === 0 ? `rgba(${activeRgb},${alpha})` : `rgba(${pal.ink},${alpha * 0.72})`);
        ctx.beginPath();
        ctx.arc(p.x, p.y, rad, 0, Math.PI * 2);
        ctx.fill();
      });
    };
  }

  // 3. COMMAND CENTER 3D INFRASTRUCTURE CONSTELLATION
  function createInfraConstellation(canvas) {
    const nodes = [
      { id: 'nginx', label: 'Nginx Edge', short: 'Nginx', sub: 'Rate Limit · Fail2Ban', x: -1.36, y: 0.0, z: 0.15, role: 'signal', url: '/command/security' },
      { id: 'rois', label: 'rois-os :8082', short: 'rois-os', sub: 'Master Control Plane', x: -0.12, y: -0.54, z: -0.32, role: 'ink', url: '/command/vps' },
      { id: 'rok', label: 'rok-db :8081', short: 'rok-db', sub: 'Tim RoK (Isolated)', x: -0.12, y: 0.52, z: 0.28, role: 'brass', url: '/command/vps' },
      { id: 'hermes', label: 'Hermes + 9Router', short: 'Hermes', sub: 'AI Gateway · Telegram', x: 1.24, y: -0.46, z: 0.16, role: 'ok', url: '/command/ops' },
      { id: 'tidb', label: 'TiDB Cloud SG', short: 'TiDB SG', sub: 'Encrypted Daily Backup', x: 1.24, y: 0.50, z: -0.20, role: 'signal', url: '/command/ops' }
    ];
    const links = [
      [0, 1, 'signal'], [0, 2, 'brass'], [1, 3, 'ok'], [1, 4, 'signal'], [2, 4, 'brass']
    ];
    let mx = 0, my = 0, hovered = null, screenNodes = [];

    const tooltip = canvas.closest('#vpsTopologyMap')?.querySelector('[data-topo-hud]');

    canvas.addEventListener('pointermove', (e) => {
      const r = canvas.getBoundingClientRect();
      const px = e.clientX - r.left, py = e.clientY - r.top;
      mx = (px / Math.max(1, r.width) - 0.5) * 2;
      my = (py / Math.max(1, r.height) - 0.5) * 2;
      hovered = null;
      for (const sn of screenNodes) {
        if (Math.hypot(px - sn.x, py - sn.y) < 34) { hovered = sn; break; }
      }
      canvas.style.cursor = hovered ? 'pointer' : 'default';
      if (tooltip) {
        if (hovered) {
          tooltip.textContent = `${hovered.node.label} — ${hovered.node.sub} (klik untuk buka)`;
        } else {
          const tel = window.__roisCmdTelemetry || {};
          const cpu = typeof tel.cpu === 'number' ? tel.cpu.toFixed(1) : '—';
          const ram = typeof tel.ram === 'number' ? tel.ram.toFixed(1) : '—';
          tooltip.textContent = `5 node aktif · CPU ${cpu}% · RAM ${ram}% · arahkan kursor atau klik node`;
        }
      }
    }, { passive: true });

    canvas.addEventListener('click', () => {
      if (!hovered) return;
      const n = hovered.node;
      const tel = window.__roisCmdTelemetry || {};
      if (typeof window.roisOpenDrawer === 'function') {
        const cpu = typeof tel.cpu === 'number' ? tel.cpu.toFixed(1) + '%' : '-';
        const ram = typeof tel.ram === 'number' ? tel.ram.toFixed(1) + '%' : '-';
        const rx = typeof tel.rx === 'number' ? tel.rx + ' KB/s' : '-';
        window.roisOpenDrawer('Node Inspector · ' + n.label, `
          <div class="space-y-4">
            <div class="rounded-xl border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-4">
              <div class="flex items-center justify-between"><span class="text-sm font-bold">${n.label}</span><span class="rs-pill rs-pill-ok">● Online</span></div>
              <p class="mt-1 text-xs text-[var(--rs-muted)]">${n.sub}</p>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center">
              <div class="rounded-lg border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-2.5"><div class="text-[10px] text-[var(--rs-subtle)]">HOST CPU</div><div class="rs-mono mt-0.5 text-sm font-bold">${cpu}</div></div>
              <div class="rounded-lg border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-2.5"><div class="text-[10px] text-[var(--rs-subtle)]">HOST RAM</div><div class="rs-mono mt-0.5 text-sm font-bold">${ram}</div></div>
              <div class="rounded-lg border border-[var(--rs-border)] bg-[var(--rs-surface-2)] p-2.5"><div class="text-[10px] text-[var(--rs-subtle)]">NET RX</div><div class="rs-mono mt-0.5 text-sm font-bold">${rx}</div></div>
            </div>
            <a href="${n.url}" class="rs-btn-primary w-full py-2.5 text-xs">Buka Modul ${n.label} →</a>
          </div>
        `);
      } else if (n.url) {
        window.location.href = n.url;
      }
    });

    return function draw(t) {
      const { ctx, w, h } = setupCanvas(canvas);
      const pal = palette();
      ctx.clearRect(0, 0, w, h);

      const tel = window.__roisCmdTelemetry || { cpu: 8, ram: 40 };
      const cpuFactor = 1 + Math.min(2.2, (Number(tel.cpu) || 5) / 30);
      const rx = REDUCED ? 0.14 : (0.12 + my * 0.12);
      const ry = REDUCED ? -0.1 : (mx * 0.18 + Math.sin(t * 0.00045) * 0.09);

      const compact = w < 540;
      const cx = w * 0.5, cy = h * (compact ? 0.46 : 0.44);
      const sx = compact ? (w * 0.25) : Math.min(w * 0.27, 225);
      const sy = compact ? Math.min(h * 0.42, 74) : Math.min(h * 0.46, 94);

      // Subtle architectural 3D floor grid
      ctx.strokeStyle = `rgba(${pal.muted},0.08)`;
      ctx.lineWidth = 1;
      for (let g = -3; g <= 3; g++) {
        const a = rot3D({ x: g * 0.65, y: 0.95, z: -1.2 }, rx, ry);
        const b = rot3D({ x: g * 0.65, y: 0.95, z: 1.2 }, rx, ry);
        const fa = 4 / (4 + a.z), fb = 4 / (4 + b.z);
        ctx.beginPath();
        ctx.moveTo(cx + a.x * sx * fa, cy + a.y * sy * fa);
        ctx.lineTo(cx + b.x * sx * fb, cy + b.y * sy * fb);
        ctx.stroke();
      }

      screenNodes = nodes.map((n, idx) => {
        const floatY = REDUCED ? 0 : Math.sin(t * 0.0014 + idx * 1.3) * 0.05;
        const p = rot3D({ x: n.x, y: n.y + floatY, z: n.z }, rx, ry);
        const f = 4.2 / (4.2 + p.z);
        return { x: cx + p.x * sx * f, y: cy + p.y * sy * f, z: p.z, f, node: n };
      });

      // Curved data filaments + live animated packets
      links.forEach(([i, j, role], lIdx) => {
        const a = screenNodes[i], b = screenNodes[j];
        const mxp = (a.x + b.x) * 0.5;
        const myp = (a.y + b.y) * 0.5 - 16;
        const col = pal[role] || pal.signal;

        ctx.beginPath();
        ctx.moveTo(a.x, a.y);
        ctx.quadraticCurveTo(mxp, myp, b.x, b.y);
        ctx.strokeStyle = `rgba(${col},0.34)`;
        ctx.lineWidth = 1.4;
        ctx.stroke();

        if (!REDUCED) {
          const prog = ((t * 0.00038 * cpuFactor) + lIdx * 0.27) % 1;
          const u = 1 - prog;
          const px = u * u * a.x + 2 * u * prog * mxp + prog * prog * b.x;
          const py = u * u * a.y + 2 * u * prog * myp + prog * prog * b.y;
          ctx.fillStyle = `rgba(${col},0.95)`;
          ctx.beginPath();
          ctx.arc(px, py, 2.7, 0, Math.PI * 2);
          ctx.fill();
        }
      });

      // Render depth-sorted nodes
      [...screenNodes].sort((a, b) => b.z - a.z).forEach((sn) => {
        const col = pal[sn.node.role] || pal.signal;
        const isHov = hovered && hovered.node.id === sn.node.id;
        const rad = (isHov ? 13 : 10.5) * sn.f;

        // Halo ring
        const pulseR = rad + (REDUCED ? 6 : 6 + Math.sin(t * 0.0025 * cpuFactor + sn.x) * 3);
        ctx.beginPath();
        ctx.arc(sn.x, sn.y, pulseR, 0, Math.PI * 2);
        ctx.strokeStyle = `rgba(${col},${isHov ? 0.55 : 0.24})`;
        ctx.lineWidth = 1.1;
        ctx.stroke();

        // Core capsule
        ctx.fillStyle = pal.surface;
        ctx.beginPath();
        ctx.arc(sn.x, sn.y, rad, 0, Math.PI * 2);
        ctx.fill();
        ctx.strokeStyle = `rgba(${col},${isHov ? 0.95 : 0.72})`;
        ctx.lineWidth = isHov ? 2 : 1.5;
        ctx.stroke();

        // Inner status dot
        ctx.fillStyle = `rgba(${pal.ok},0.95)`;
        ctx.beginPath();
        ctx.arc(sn.x, sn.y, 3.2 * sn.f, 0, Math.PI * 2);
        ctx.fill();

        // Clean label below node (responsive concise label on narrow mobile screens)
        ctx.font = `600 ${Math.round((compact ? 10.5 : 11.5) * sn.f)}px "Plus Jakarta Sans", sans-serif`;
        ctx.textAlign = 'center';
        ctx.fillStyle = `rgba(${pal.ink},0.92)`;
        ctx.fillText(compact ? sn.node.short : sn.node.label, sn.x, sn.y + rad + (compact ? 14 : 15));

        if (!compact) {
          ctx.font = `500 ${Math.round(9.5 * sn.f)}px "JetBrains Mono", monospace`;
          ctx.fillStyle = `rgba(${pal.muted},0.85)`;
          ctx.fillText(sn.node.sub, sn.x, sn.y + rad + 28);
        }
      });
    };
  }

  function mountAll() {
    document.querySelectorAll('canvas[data-rois-3d]').forEach((canvas) => {
      if (canvas.dataset.roisMounted === '1') return;
      canvas.dataset.roisMounted = '1';
      const type = canvas.getAttribute('data-rois-3d');
      let draw = null;
      if (type === 'login-core') draw = createLoginCore(canvas);
      else if (type === 'focus-orb') draw = createFocusOrb(canvas);
      else if (type === 'infra-constellation') draw = createInfraConstellation(canvas);
      if (!draw) return;

      const entry = { canvas, draw, visible: true };
      instances.push(entry);

      if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
          entries.forEach((en) => { entry.visible = en.isIntersecting; });
        }, { threshold: 0.05 });
        io.observe(canvas);
      }

      // Draw immediate crisp initial frame
      draw(performance.now());
    });

    if (instances.length === 0) return;

    function loop(t) {
      if (!document.hidden) {
        for (const inst of instances) {
          if (inst.visible && inst.canvas.isConnected) inst.draw(t);
        }
      }
      requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);
  }

  window.addEventListener('rois:theme-changed', () => {
    const now = performance.now();
    instances.forEach((inst) => { if (inst.canvas.isConnected) inst.draw(now); });
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountAll);
  else mountAll();
})();
