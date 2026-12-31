<div class="space-y-6">
    <div class="rs-card rs-cinema-sheen relative overflow-hidden p-5">
        <img src="/media/studio-workout.jpg" alt="" aria-hidden="true" class="rs-media-bg opacity-50">
        <div class="rs-media-scrim"></div>
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="rs-pill rs-pill-signal rs-mono">3D ANATOMY &amp; PERFORMANCE</span>
                <h2 class="mt-2 text-lg font-bold text-[var(--rs-ink)]">Workout &amp; Gaming Balance</h2>
                <p class="mt-0.5 text-xs text-[var(--rs-muted)]">Klik otot pada model 3D di bawah untuk melihat target latihan &amp; riwayat sesi.</p>
            </div>
            <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'lifestyle']) }}" class="rs-btn-ghost px-3.5 py-2 text-xs">+ Catat Sesi</a>
        </div>
    </div>

    @php
        $woMin = (int) $lifestyleSummary['week']['workout_minutes'];
        $gmMin = (int) $lifestyleSummary['week']['gaming_minutes'];
        $totalMin = max(1, $woMin + $gmMin);
        $woPct = round(($woMin / $totalMin) * 100);
        $workoutLogs = $lifestyleLogs->where('category', 'workout');
        $countMatch = function (array $kws) use ($workoutLogs) {
            return $workoutLogs->filter(function ($log) use ($kws) {
                $hay = strtolower(($log->activity ?? '') . ' ' . ($log->notes ?? ''));
                foreach ($kws as $kw) { if (str_contains($hay, $kw)) return true; }
                return false;
            })->count();
        };
        $muscleStats = [
            'chest' => $countMatch(['chest', 'dada', 'bench', 'push', 'pec', 'incline']),
            'shoulders' => $countMatch(['shoulder', 'bahu', 'delt', 'ohp', 'lateral', 'push']),
            'arms' => $countMatch(['arm', 'bicep', 'tricep', 'bisep', 'trisep', 'curl', 'push', 'pull']),
            'core' => $countMatch(['abs', 'core', 'perut', 'plank', 'crunch']),
            'back' => $countMatch(['back', 'lat', 'pull', 'punggung', 'row', 'deadlift']),
            'glutes' => $countMatch(['glute', 'hip', 'bokong', 'squat', 'leg']),
            'legs' => $countMatch(['leg', 'quad', 'hamstring', 'calf', 'kaki', 'squat', 'lunge']),
        ];
    @endphp

    {{-- Top Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>Workout Minggu Ini</span>
                <span>Hari ini: {{ $lifestyleSummary['today']['workout_minutes'] }} mnt</span>
            </div>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-green">
                {{ $lifestyleSummary['week']['workout_sessions'] }} Sesi &bull; {{ $woMin }} Menit
            </p>
        </div>

        <div class="nv-subcard p-4">
            <div class="flex items-center justify-between text-xs text-nova-text2">
                <span>Gaming Timebox Minggu Ini</span>
                <span>Hari ini: {{ $lifestyleSummary['today']['gaming_minutes'] }} mnt</span>
            </div>
            <p class="font-display mt-2 text-2xl font-extrabold text-nova-sky2">
                {{ $lifestyleSummary['week']['gaming_sessions'] }} Sesi &bull; {{ $gmMin }} Menit
            </p>
        </div>
    </div>

    {{-- Interactive 3D Sculpted Muscle Anatomy Studio --}}
    <div class="nv-card overflow-hidden p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-bold text-nova-text">Interactive 3D Muscle Studio</h2>
                <p class="text-xs text-nova-text2">Klik bagian otot atau putar model Depan ↔ Belakang untuk lihat target latihan &amp; sesi lu.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="w3dApplySplit('push')" class="nv-btn-ghost px-2.5 py-1.5 text-[11px] font-semibold">Push</button>
                <button type="button" onclick="w3dApplySplit('pull')" class="nv-btn-ghost px-2.5 py-1.5 text-[11px] font-semibold">Pull</button>
                <button type="button" onclick="w3dApplySplit('legs')" class="nv-btn-ghost px-2.5 py-1.5 text-[11px] font-semibold">Legs</button>
                <button type="button" id="w3dBtnFront" onclick="w3dSetView('front')" class="nv-btn-primary px-3 py-1.5 text-xs">Depan</button>
                <button type="button" id="w3dBtnBack" onclick="w3dSetView('back')" class="nv-btn-ghost px-3 py-1.5 text-xs">Belakang</button>
            </div>
        </div>

        <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
            {{-- 3D Flip + Tilt Anatomical Stage --}}
            <div class="workout-3d-stage flex flex-col items-center justify-center rounded-2xl border border-nova-border bg-[#0c0d13] p-5 lg:col-span-5" onpointermove="w3dTilt(event,this)" ontouchmove="w3dTilt(event,this)" onpointerleave="w3dResetTilt(this)" ontouchend="w3dResetTilt(this)">
                <div id="w3dCard" class="workout-3d-card w-full max-w-[260px]" style="height:360px;">
                    {{-- FRONT FACE --}}
                    <div class="workout-3d-face flex h-full w-full items-center justify-center">
                        <svg viewBox="0 0 240 370" class="h-full w-full drop-shadow-[0_14px_30px_rgba(88,153,255,0.22)]" role="img" aria-label="Model 3D Otot Depan">
                            <defs>
                                <radialGradient id="bodyGlow" cx="50%" cy="35%" r="55%"><stop offset="0%" stop-color="#5899ff" stop-opacity="0.22"/><stop offset="100%" stop-color="#0c0d13" stop-opacity="0"/></radialGradient>
                                <linearGradient id="skin3d" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#3a3f54"/><stop offset="55%" stop-color="#232634"/><stop offset="100%" stop-color="#151722"/></linearGradient>
                                <linearGradient id="muscleGrad" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#84b4ff" stop-opacity="0.52"/><stop offset="100%" stop-color="#4338ca" stop-opacity="0.34"/></linearGradient>
                            </defs>
                            <ellipse cx="120" cy="180" rx="108" ry="165" fill="url(#bodyGlow)"/>
                            {{-- Silhouette Base --}}
                            <g fill="url(#skin3d)" stroke="#3f4660" stroke-width="1.2">
                                <ellipse cx="120" cy="36" rx="20" ry="25"/>
                                <rect x="109" y="57" width="22" height="18" rx="6"/>
                                <path d="M74 78 Q120 68 166 78 L162 162 Q155 190 120 194 Q85 190 78 162 Z"/>
                                <path d="M74 82 Q52 92 48 135 L42 184 Q42 194 52 194 L62 184 L68 142 L78 118 Z"/>
                                <path d="M166 82 Q188 92 192 135 L198 184 Q198 194 188 194 L178 184 L172 142 L162 118 Z"/>
                                <path d="M84 190 L116 196 L114 278 Q106 318 102 350 L82 350 Q80 315 80 278 Z"/>
                                <path d="M156 190 L124 196 L126 278 Q134 318 138 350 L158 350 Q160 315 160 278 Z"/>
                            </g>
                            {{-- Interactive Muscle Zones --}}
                            <g class="muscle-zone" data-muscle="shoulders" onclick="w3dSelect('shoulders')" fill="url(#muscleGrad)" stroke="#5899ff" stroke-width="1.2">
                                <ellipse cx="69" cy="92" rx="16" ry="14" transform="rotate(-18 69 92)"/>
                                <ellipse cx="171" cy="92" rx="16" ry="14" transform="rotate(18 171 92)"/>
                            </g>
                            <g class="muscle-zone is-selected" data-muscle="chest" onclick="w3dSelect('chest')" fill="url(#muscleGrad)" stroke="#84b4ff" stroke-width="1.4">
                                <path d="M81 84 Q100 78 118 86 L118 114 Q100 120 82 112 Z"/>
                                <path d="M159 84 Q140 78 122 86 L122 114 Q140 120 158 112 Z"/>
                            </g>
                            <g class="muscle-zone" data-muscle="arms" onclick="w3dSelect('arms')" fill="url(#muscleGrad)" stroke="#5899ff" stroke-width="1.2">
                                <ellipse cx="56" cy="128" rx="9.5" ry="20" transform="rotate(8 56 128)"/>
                                <ellipse cx="184" cy="128" rx="9.5" ry="20" transform="rotate(-8 184 128)"/>
                            </g>
                            <g class="muscle-zone" data-muscle="core" onclick="w3dSelect('core')" fill="url(#muscleGrad)" stroke="#5899ff" stroke-width="1.1">
                                <rect x="103" y="119" width="15" height="14" rx="4"/><rect x="122" y="119" width="15" height="14" rx="4"/>
                                <rect x="104" y="136" width="14" height="14" rx="4"/><rect x="122" y="136" width="14" height="14" rx="4"/>
                                <rect x="106" y="153" width="12" height="18" rx="4"/><rect x="122" y="153" width="12" height="18" rx="4"/>
                            </g>
                            <g class="muscle-zone" data-muscle="legs" onclick="w3dSelect('legs')" fill="url(#muscleGrad)" stroke="#5899ff" stroke-width="1.2">
                                <path d="M88 202 Q104 198 112 208 L109 272 Q98 278 86 270 Z"/>
                                <path d="M152 202 Q136 198 128 208 L131 272 Q142 278 154 270 Z"/>
                                <ellipse cx="94" cy="312" rx="9" ry="22"/>
                                <ellipse cx="146" cy="312" rx="9" ry="22"/>
                            </g>
                            <text x="120" y="365" text-anchor="middle" fill="#71717a" font-size="9.5" font-weight="700" letter-spacing="1.6">FRONT VIEW • 3D</text>
                        </svg>
                    </div>
                    {{-- BACK FACE --}}
                    <div class="workout-3d-face is-back-face flex h-full w-full items-center justify-center">
                        <svg viewBox="0 0 240 370" class="h-full w-full drop-shadow-[0_14px_30px_rgba(16,185,129,0.22)]" role="img" aria-label="Model 3D Otot Belakang">
                            <defs>
                                <radialGradient id="backGlow" cx="50%" cy="35%" r="55%"><stop offset="0%" stop-color="#10b981" stop-opacity="0.22"/><stop offset="100%" stop-color="#0c0d13" stop-opacity="0"/></radialGradient>
                                <linearGradient id="muscleBackGrad" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#34d399" stop-opacity="0.52"/><stop offset="100%" stop-color="#059669" stop-opacity="0.34"/></linearGradient>
                            </defs>
                            <ellipse cx="120" cy="180" rx="108" ry="165" fill="url(#backGlow)"/>
                            <g fill="url(#skin3d)" stroke="#3f4660" stroke-width="1.2">
                                <ellipse cx="120" cy="36" rx="20" ry="25"/>
                                <rect x="109" y="57" width="22" height="18" rx="6"/>
                                <path d="M74 78 Q120 68 166 78 L162 162 Q155 190 120 194 Q85 190 78 162 Z"/>
                                <path d="M74 82 Q52 92 48 135 L42 184 Q42 194 52 194 L62 184 L68 142 L78 118 Z"/>
                                <path d="M166 82 Q188 92 192 135 L198 184 Q198 194 188 194 L178 184 L172 142 L162 118 Z"/>
                                <path d="M84 190 L116 196 L114 278 Q106 318 102 350 L82 350 Q80 315 80 278 Z"/>
                                <path d="M156 190 L124 196 L126 278 Q134 318 138 350 L158 350 Q160 315 160 278 Z"/>
                            </g>
                            <g class="muscle-zone" data-muscle="shoulders" onclick="w3dSelect('shoulders')" fill="url(#muscleBackGrad)" stroke="#34d399" stroke-width="1.2">
                                <ellipse cx="69" cy="92" rx="15" ry="13" transform="rotate(-18 69 92)"/>
                                <ellipse cx="171" cy="92" rx="15" ry="13" transform="rotate(18 171 92)"/>
                            </g>
                            <g class="muscle-zone" data-muscle="back" onclick="w3dSelect('back')" fill="url(#muscleBackGrad)" stroke="#34d399" stroke-width="1.3">
                                <path d="M106 68 L134 68 L120 100 Z"/>
                                <path d="M80 90 L116 100 L116 156 Q96 152 84 128 Z"/>
                                <path d="M160 90 L124 100 L124 156 Q144 152 156 128 Z"/>
                            </g>
                            <g class="muscle-zone" data-muscle="arms" onclick="w3dSelect('arms')" fill="url(#muscleBackGrad)" stroke="#34d399" stroke-width="1.2">
                                <ellipse cx="56" cy="128" rx="9" ry="19" transform="rotate(8 56 128)"/>
                                <ellipse cx="184" cy="128" rx="9" ry="19" transform="rotate(-8 184 128)"/>
                            </g>
                            <g class="muscle-zone" data-muscle="glutes" onclick="w3dSelect('glutes')" fill="url(#muscleBackGrad)" stroke="#34d399" stroke-width="1.2">
                                <ellipse cx="101" cy="196" rx="17" ry="16"/>
                                <ellipse cx="139" cy="196" rx="17" ry="16"/>
                            </g>
                            <g class="muscle-zone" data-muscle="legs" onclick="w3dSelect('legs')" fill="url(#muscleBackGrad)" stroke="#34d399" stroke-width="1.2">
                                <path d="M88 218 L112 220 L108 272 Q96 276 86 268 Z"/>
                                <path d="M152 218 L128 220 L132 272 Q144 276 154 268 Z"/>
                                <ellipse cx="94" cy="312" rx="9.5" ry="22"/>
                                <ellipse cx="146" cy="312" rx="9.5" ry="22"/>
                            </g>
                            <text x="120" y="365" text-anchor="middle" fill="#71717a" font-size="9.5" font-weight="700" letter-spacing="1.6">BACK VIEW • 3D</text>
                        </svg>
                    </div>
                </div>
                <p class="mt-2 text-[11px] text-nova-text3">Gerakkan kursor untuk efek tilt 3D • Klik otot langsung</p>
            </div>

            {{-- Muscle Selector & Curated Workout Detail Panel --}}
            <div class="space-y-4 lg:col-span-7">
                <div class="flex flex-wrap gap-2">
                    @foreach (['chest' => 'Chest', 'shoulders' => 'Shoulders', 'back' => 'Back & Lats', 'arms' => 'Arms', 'core' => 'Core / Abs', 'glutes' => 'Glutes', 'legs' => 'Legs'] as $mKey => $mLabel)
                        <button type="button" data-mchip="{{ $mKey }}" onclick="w3dSelect('{{ $mKey }}')" class="w3d-chip rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $mKey === 'chest' ? 'border-nova-sky bg-nova-sky/15 text-nova-sky2' : 'border-nova-border bg-nova-bg3 text-nova-text2 hover:border-nova-sky/50' }}">
                            {{ $mLabel }} <span class="ml-1 font-mono text-[10px] opacity-80">{{ $muscleStats[$mKey] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="nv-subcard space-y-3 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span id="w3dSplitBadge" class="rounded-full border border-nova-sky/30 bg-nova-sky/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-nova-sky2">PUSH DAY</span>
                            <h3 id="w3dTitle" class="font-display mt-2 text-xl font-extrabold text-nova-text">Chest (Pectorals)</h3>
                        </div>
                        <div class="text-right">
                            <span class="block text-[10px] uppercase tracking-wider text-nova-text3">Tercatat</span>
                            <span id="w3dCount" class="font-mono text-2xl font-extrabold text-nova-green">{{ $muscleStats['chest'] }}</span>
                        </div>
                    </div>
                    <p id="w3dDesc" class="text-xs leading-relaxed text-nova-text2">Fokus ketebalan dada atas, tengah, &amp; kekuatan dorong (Push).</p>
                    <div id="w3dExercises" class="grid grid-cols-1 gap-2 sm:grid-cols-2"></div>
                    <div class="pt-2">
                        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'lifestyle']) }}" class="nv-btn-primary inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold">
                            <span>+ Catat Sesi Latihan Ini</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function(){
        const DATA = {
            chest: { view: 'front', split: 'PUSH DAY', title: 'Chest (Pectorals)', desc: 'Fokus ketebalan dada atas, tengah, & kekuatan dorong (Push).', count: {{ $muscleStats['chest'] }}, ex: [['Incline Dumbbell Press', '4×8–10'], ['Flat Bench / Push-Up', '4×10'], ['Cable / DB Flyes', '3×12–15'], ['Dips (Chest Lean)', '3×10']] },
            shoulders: { view: 'front', split: 'PUSH DAY', title: 'Shoulders (Deltoids)', desc: 'Bentuk bahu lebar 3D: front, side/lateral, & rear delts.', count: {{ $muscleStats['shoulders'] }}, ex: [['Overhead Press', '4×8'], ['Lateral Raises', '4×15'], ['Face Pulls', '3×15'], ['Rear Delt Fly', '3×12']] },
            arms: { view: 'front', split: 'PUSH / PULL', title: 'Arms (Biceps & Triceps)', desc: 'Balance volume biceps (pull) & triceps (push) untuk lengan proporsional.', count: {{ $muscleStats['arms'] }}, ex: [['Hammer / DB Curl', '3×12'], ['Incline Curl', '3×10–12'], ['Tricep Rope Pushdown', '3×12–15'], ['Overhead Extension', '3×12']] },
            core: { view: 'front', split: 'CORE / ABS', title: 'Core & Abs', desc: 'Stabilitas pinggang & kekuatan inti buat compound lift.', count: {{ $muscleStats['core'] }}, ex: [['Hanging Leg Raises', '3×12'], ['Cable Crunch', '3×15'], ['Weighted Plank', '3×45s'], ['Dead Bug', '3×10/sisi']] },
            back: { view: 'back', split: 'PULL DAY', title: 'Back, Traps & Lats', desc: 'Tarik lebar V-taper (lats) & ketebalan punggung atas.', count: {{ $muscleStats['back'] }}, ex: [['Pull-Up / Lat Pulldown', '4×8–10'], ['Barbell / Cable Row', '4×10'], ['Single-Arm DB Row', '3×12'], ['Shrugs (Traps)', '3×15']] },
            glutes: { view: 'back', split: 'LEGS / LOWER', title: 'Glutes & Hip Power', desc: 'Kekuatan pinggul, postur, & stabilitas lower back.', count: {{ $muscleStats['glutes'] }}, ex: [['Barbell Hip Thrust', '4×10'], ['Romanian Deadlift', '4×8–10'], ['Bulgarian Split Squat', '3×10'], ['Glute Bridge', '3×15']] },
            legs: { view: 'front', split: 'LEGS DAY', title: 'Legs (Quads, Hamstrings, Calves)', desc: 'Pondasi kekuatan tubuh, bakar kalori maksimal.', count: {{ $muscleStats['legs'] }}, ex: [['Squat / Goblet Squat', '4×8–10'], ['Leg Press', '3×12'], ['Hamstring Curl', '3×12'], ['Standing Calf Raise', '4×15']] },
        };
        window.w3dSetView = function(v) {
            const card = document.getElementById('w3dCard');
            const bf = document.getElementById('w3dBtnFront'), bb = document.getElementById('w3dBtnBack');
            if (!card) return;
            card.classList.toggle('is-back', v === 'back');
            if (bf && bb) {
                bf.className = v === 'front' ? 'nv-btn-primary px-3 py-1.5 text-xs' : 'nv-btn-ghost px-3 py-1.5 text-xs';
                bb.className = v === 'back' ? 'nv-btn-primary px-3 py-1.5 text-xs' : 'nv-btn-ghost px-3 py-1.5 text-xs';
            }
        };
        window.w3dTilt = function(e, el) {
            const card = document.getElementById('w3dCard');
            if (!card) return;
            const r = el.getBoundingClientRect();
            const pt = (e.touches && e.touches[0]) ? e.touches[0] : e;
            const dx = (pt.clientX - r.left) / Math.max(1, r.width) - 0.5;
            const dy = (pt.clientY - r.top) / Math.max(1, r.height) - 0.5;
            const base = card.classList.contains('is-back') ? 180 : 0;
            card.style.transform = `rotateY(${base + dx * 18}deg) rotateX(${-dy * 12}deg)`;
        };
        window.w3dResetTilt = function() {
            const card = document.getElementById('w3dCard');
            if (card) card.style.transform = '';
        };
        window.w3dSelect = function(key) {
            const d = DATA[key];
            if (!d) return;
            w3dSetView(d.view);
            document.querySelectorAll('.muscle-zone').forEach(el => el.classList.toggle('is-selected', el.dataset.muscle === key));
            document.querySelectorAll('.w3d-chip').forEach(el => {
                const on = el.dataset.mchip === key;
                el.className = 'w3d-chip rounded-full border px-3 py-1.5 text-xs font-semibold transition ' + (on ? 'border-nova-sky bg-nova-sky/15 text-nova-sky2' : 'border-nova-border bg-nova-bg3 text-nova-text2 hover:border-nova-sky/50');
            });
            document.getElementById('w3dSplitBadge').textContent = d.split;
            document.getElementById('w3dTitle').textContent = d.title;
            document.getElementById('w3dDesc').textContent = d.desc;
            document.getElementById('w3dCount').textContent = d.count;
            document.getElementById('w3dExercises').innerHTML = d.ex.map(([name, sets]) =>
                `<div class="flex items-center justify-between rounded-xl border border-nova-border bg-nova-bg2 px-3 py-2 text-xs"><span class="font-semibold text-nova-text">${name}</span><span class="font-mono text-nova-sky2">${sets}</span></div>`
            ).join('');
        };
        window.w3dApplySplit = function(sp) {
            const map = {
                push: { view: 'front', keys: ['chest', 'shoulders', 'arms'], label: 'PUSH SPLIT', title: 'Push Day (Chest + Shoulders + Arms)', desc: 'Fokus dorong: dada, bahu depan/samping, dan triceps.', ex: [['Incline DB Press', '4×8–10'], ['Overhead Press', '3×8–10'], ['Lateral Raises', '4×15'], ['Tricep Rope Pushdown', '3×12–15']] },
                pull: { view: 'back', keys: ['back', 'arms', 'shoulders'], label: 'PULL SPLIT', title: 'Pull Day (Back + Rear Delt + Biceps)', desc: 'Fokus tarik: lats lebar, traps, rear delt, dan biceps.', ex: [['Pull-Up / Lat Pulldown', '4×8–10'], ['Seated / Barbell Row', '4×10'], ['Face Pulls', '3×15'], ['Hammer Curl', '3×12']] },
                legs: { view: 'front', keys: ['legs', 'glutes', 'core'], label: 'LEGS SPLIT', title: 'Leg Day (Quads + Glutes + Core)', desc: 'Pondasi kaki penuh, glutes, dan stabilitas core.', ex: [['Squat / Leg Press', '4×8–10'], ['Romanian Deadlift', '4×10'], ['Bulgarian Split Squat', '3×10'], ['Hanging Leg Raise', '3×12']] },
            };
            const cfg = map[sp]; if (!cfg) return;
            w3dSetView(cfg.view);
            document.querySelectorAll('.muscle-zone').forEach(el => el.classList.toggle('is-selected', cfg.keys.includes(el.dataset.muscle)));
            document.querySelectorAll('.w3d-chip').forEach(el => {
                const on = cfg.keys.includes(el.dataset.mchip);
                el.className = 'w3d-chip rounded-full border px-3 py-1.5 text-xs font-semibold transition ' + (on ? 'border-nova-sky bg-nova-sky/15 text-nova-sky2' : 'border-nova-border bg-nova-bg3 text-nova-text2 hover:border-nova-sky/50');
            });
            document.getElementById('w3dSplitBadge').textContent = cfg.label;
            document.getElementById('w3dTitle').textContent = cfg.title;
            document.getElementById('w3dDesc').textContent = cfg.desc;
            document.getElementById('w3dExercises').innerHTML = cfg.ex.map(([n,st]) => `<div class="flex items-center justify-between rounded-xl border border-nova-border bg-nova-bg2 px-3 py-2 text-xs"><span class="font-semibold text-nova-text">${n}</span><span class="font-mono text-nova-sky2">${st}</span></div>`).join('');
        };
        w3dSelect('chest');
    })();
    </script>

    @if ($woMin + $gmMin > 0)
        <div class="nv-subcard p-3.5">
            <div class="flex items-center justify-between text-[11px] text-nova-text2">
                <span>Rasio Keseimbangan Minggu Ini</span>
                <span><strong class="text-nova-green">{{ $woPct }}% Workout</strong> / <strong class="text-nova-sky2">{{ 100 - $woPct }}% Gaming</strong></span>
            </div>
            <div class="mt-2 flex h-2 w-full overflow-hidden rounded-full bg-nova-bg2">
                <div class="bg-nova-green transition-all duration-700" style="width: {{ $woPct }}%"></div>
                <div class="bg-nova-sky transition-all duration-700" style="width: {{ 100 - $woPct }}%"></div>
            </div>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-display text-base font-bold text-nova-text">Riwayat Workout &amp; Gaming</h2>
            <p class="text-xs text-nova-text2">Rekap keseimbangan fisik &amp; hiburan minggu ini</p>
        </div>
        <a href="{{ route('dashboard', ['tab' => 'input', 'section' => 'lifestyle']) }}" class="nv-btn-primary inline-flex items-center gap-1.5 px-3.5 py-2 text-xs">
            <span>+ Catat Sesi</span>
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-nova-border text-[11px] uppercase tracking-wider text-nova-text3">
                <tr>
                    <th class="py-3 pr-4">Waktu (WIB)</th>
                    <th class="py-3 pr-4">Kategori</th>
                    <th class="py-3 pr-4">Aktivitas</th>
                    <th class="py-3 pr-4">Durasi</th>
                    <th class="py-3 pr-4">Catatan</th>
                    <th class="py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-nova-border/70">
                @forelse ($lifestyleLogs as $log)
                    <tr class="transition duration-300 hover:bg-nova-bg3/60">
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text2">{{ $log->logged_at->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        <td class="py-3 pr-4">
                            <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $log->category === 'workout' ? 'border-nova-green/30 bg-nova-green/10 text-nova-green' : 'border-nova-sky/30 bg-nova-sky/10 text-nova-sky2' }}">
                                {{ $log->category === 'workout' ? 'Workout' : 'Gaming' }}
                            </span>
                        </td>
                        <td class="py-3 pr-4 font-medium text-nova-text">{{ $log->activity }}</td>
                        <td class="py-3 pr-4 font-mono text-xs text-nova-text">{{ $log->duration_minutes }} menit</td>
                        <td class="py-3 pr-4 text-nova-text2">{{ $log->notes ?: '-' }}</td>
                        <td class="py-3 text-right">
                            <form method="POST" action="{{ route('dashboard.lifestyle.destroy', $log) }}" onsubmit="return confirm('Hapus catatan {{ $log->activity }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-nova-red/30 bg-nova-red/10 px-2.5 py-1 text-xs font-medium text-nova-red hover:bg-nova-red/20">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-xs text-nova-text3">Belum ada catatan workout atau gaming minggu ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
