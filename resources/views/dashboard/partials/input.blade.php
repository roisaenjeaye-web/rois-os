@php
    $inputSections = [
        'cashflows' => ['label' => 'Cashflow', 'desc' => 'Catat pemasukan atau pengeluaran baru'],
        'budget' => ['label' => 'Limit Budget', 'desc' => 'Atur batas harian, mingguan, bulanan & pengeluaran besar'],
        'tasks' => ['label' => 'Tugas', 'desc' => 'Tambah tugas kuliah atau pribadi dengan deadline WIB'],
        'trades' => ['label' => 'Trading', 'desc' => 'Catat jurnal entry & hasil PnL XAUUSD'],
        'attendance' => ['label' => 'Absensi 15', 'desc' => 'Rekam kehadiran kuliah ke target 15 pertemuan'],
        'schedules' => ['label' => 'Jadwal Kuliah', 'desc' => 'Tambah jadwal rutin mata kuliah mingguan'],
        'betta' => ['label' => 'Cupang', 'desc' => 'Tambah rutinitas perawatan tank cupang'],
        'goals' => ['label' => 'Goals', 'desc' => 'Buat goal tabungan/investasi atau ilmu & tambah progres'],
        'lifestyle' => ['label' => 'Workout & Game', 'desc' => 'Catat sesi olahraga atau gaming timebox'],
        'kingdom' => ['label' => 'Kingdom Jockey', 'desc' => 'Input order atau catatan operasional KJ'],
        'notes' => ['label' => 'Catatan Cepat', 'desc' => 'Simpan ide, ringkasan, atau referensi Second Brain'],
    ];

    $activeGoals = $goals->where('status', 'active')->values();
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-nova-sky/30 bg-nova-sky/10 px-2.5 py-0.5 text-[11px] font-semibold text-nova-sky2">
                Terpisah dari Tampilan Dashboard
            </span>
            <h2 class="font-display mt-2 text-lg font-bold text-nova-text">Pilih Form Input</h2>
        </div>

        <a href="{{ route('dashboard', ['tab' => $activeSection === 'budget' ? 'cashflows' : $activeSection]) }}"
           id="inputViewResultLink"
           class="nv-btn-ghost inline-flex items-center gap-1.5 self-start px-3.5 py-2 text-xs font-medium">
            Lihat Data Modul Ini &rarr;
        </a>
    </div>

    {{-- Section Selector Grid --}}
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
        @foreach ($inputSections as $key => $sec)
            @php $isSecActive = $activeSection === $key; @endphp
            <button
                type="button"
                data-input-tab="{{ $key }}"
                onclick="switchInputSection('{{ $key }}')"
                class="input-sec-btn flex items-center gap-2 rounded-xl border px-3 py-2.5 text-left text-xs font-semibold transition duration-300 {{ $isSecActive ? 'border-nova-sky bg-nova-sky4 text-nova-text shadow-md shadow-nova-sky/15' : 'border-nova-border bg-nova-bg2 text-nova-text2 hover:border-nova-border2 hover:text-nova-text' }}"
            >
                <span class="h-2 w-2 shrink-0 rounded-full {{ $isSecActive ? 'bg-nova-sky' : 'bg-nova-border2' }}"></span>
                <span class="truncate">{{ $sec['label'] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Dynamic Input Panels --}}
    <div class="nv-subcard p-5 sm:p-6">
        {{-- 1. Cashflow --}}
        <div id="input-panel-cashflows" class="input-sec-panel {{ $activeSection === 'cashflows' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Catat Transaksi Cashflow</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['cashflows']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.cashflows.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="cashflows">

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Tipe</label>
                    <select name="type" class="nv-input w-full px-3 py-2.5 text-sm">
                        <option value="expense">Pengeluaran</option>
                        <option value="income">Pemasukan</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Nominal (Rp)</label>
                    <input type="number" name="amount" min="1" required placeholder="25000" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Kategori</label>
                    <input type="text" name="category" required placeholder="Makan, Kopi, Gaji..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Waktu (WIB)</label>
                    <input type="datetime-local" name="logged_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" class="nv-input w-full px-3 py-2.5 text-sm">
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Catatan Opsional</label>
                    <input type="text" name="notes" placeholder="Keterangan tambahan..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Simpan Transaksi
                    </button>
                </div>
            </form>
        </div>

        {{-- 2. Budget Settings --}}
        <div id="input-panel-budget" class="input-sec-panel {{ $activeSection === 'budget' ? 'tab-panel-animate' : 'hidden' }}">
            @php $budgetSettings = $budgetUsage['settings']; @endphp
            <h3 class="font-display text-base font-bold text-nova-text">Konfigurasi Limit Anti-Boros</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['budget']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.budget.update') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="budget">

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Limit Harian (Rp)</label>
                    <input type="number" name="daily_limit" min="1" required value="{{ $budgetSettings->daily_limit }}" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Limit Mingguan (Rp)</label>
                    <input type="number" name="weekly_limit" min="1" required value="{{ $budgetSettings->weekly_limit }}" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Limit Bulanan (Rp)</label>
                    <input type="number" name="monthly_limit" min="1" required value="{{ $budgetSettings->monthly_limit }}" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Batas Pengeluaran Besar (Rp)</label>
                    <input type="number" name="big_expense_threshold" min="1" required value="{{ $budgetSettings->big_expense_threshold }}" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-12 flex justify-end">
                    <button type="submit" class="nv-btn-primary px-6 py-2.5 text-sm">
                        Perbarui Limit Budget
                    </button>
                </div>
            </form>
        </div>

        {{-- 3. Tasks & Appointments --}}
        <div id="input-panel-tasks" class="input-sec-panel {{ $activeSection === 'tasks' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Tambah Tugas, Janji, atau Agenda Urgent</h3>
            <p class="mt-0.5 text-xs text-nova-text2">Pengingat berjenjang H-30 s/d D-30 aktif otomatis (jadwal kuliah dikecualikan)</p>
            <form method="POST" action="{{ route('dashboard.tasks.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="tasks">

                <div class="md:col-span-5">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Judul Tugas / Janji</label>
                    <input type="text" name="title" required placeholder="Judul tugas, janji bertemu, atau hal urgent..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Kategori</label>
                    <select name="source" class="nv-input w-full px-3 py-2.5 text-sm">
                        @foreach (\App\Models\Task::SOURCES as $srcKey => $srcLabel)
                            <option value="{{ $srcKey }}">{{ $srcLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Waktu / Deadline (WIB)</label>
                    <input type="datetime-local" step="1" name="deadline" required value="{{ now('Asia/Jakarta')->addDay()->format('Y-m-d\T23:59:00') }}" class="nv-input w-full px-3 py-2.5 text-sm">
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Link Referensi / Pengumpulan (Opsional)</label>
                    <input type="url" name="link" placeholder="https://..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Simpan Tugas
                    </button>
                </div>
            </form>
        </div>

        {{-- 4. Trades --}}
        <div id="input-panel-trades" class="input-sec-panel {{ $activeSection === 'trades' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Catat Jurnal Trading</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['trades']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.trades.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="trades">

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Pair</label>
                    <input type="text" name="pair" value="XAUUSD" placeholder="XAUUSD" class="nv-input w-full px-3.5 py-2.5 text-sm uppercase">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Hasil</label>
                    <select name="result" class="nv-input w-full px-3 py-2.5 text-sm">
                        <option value="win">WIN</option>
                        <option value="loss">LOSS</option>
                        <option value="be">BE</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">PnL</label>
                    <input type="number" step="0.01" name="pnl_amount" required placeholder="45.50" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Waktu Trade</label>
                    <input type="datetime-local" name="traded_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" class="nv-input w-full px-3 py-2.5 text-sm">
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Setup / Evaluasi</label>
                    <input type="text" name="notes" placeholder="Alasan entry, psikologi, RR..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Simpan Jurnal
                    </button>
                </div>
            </form>
        </div>

        {{-- 5. Attendance --}}
        <div id="input-panel-attendance" class="input-sec-panel {{ $activeSection === 'attendance' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Catat Presensi Kuliah (Target 15 Pertemuan)</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['attendance']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.attendance.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="attendance">

                <div class="md:col-span-4">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Dari Jadwal Kuliah</label>
                    <select name="class_schedule_id" class="nv-input w-full px-3 py-2.5 text-sm">
                        <option value="">-- Pilih dari Jadwal --</option>
                        @foreach ($schedules->where('is_active', true) as $schedule)
                            <option value="{{ $schedule->id }}">{{ $schedule->course_name }} ({{ $schedule->dayLabel() }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Atau Nama Matkul Manual</label>
                    <input type="text" name="course_name" placeholder="Nama mata kuliah..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-4">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Status Kehadiran</label>
                    <select name="status" class="nv-input w-full px-3 py-2.5 text-sm">
                        @foreach (\App\Models\CourseAttendance::STATUSES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Catatan Pertemuan</label>
                    <input type="text" name="notes" placeholder="Materi atau keterangan izin/sakit..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Catat Presensi
                    </button>
                </div>
            </form>
        </div>

        {{-- 6. Class Schedules --}}
        <div id="input-panel-schedules" class="input-sec-panel {{ $activeSection === 'schedules' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Tambah Jadwal Kuliah</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['schedules']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.schedules.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="schedules">

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Hari</label>
                    <select name="day_of_week" class="nv-input w-full px-3 py-2.5 text-sm">
                        @foreach (\App\Models\ClassSchedule::DAY_LABELS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-5">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Mata Kuliah</label>
                    <input type="text" name="course_name" required placeholder="Nama mata kuliah..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Jam Mulai</label>
                    <input type="time" name="start_time" required value="08:00" class="nv-input w-full px-3 py-2.5 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Jam Selesai</label>
                    <input type="time" name="end_time" required value="10:00" class="nv-input w-full px-3 py-2.5 text-sm">
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Ruang / Link Meeting</label>
                    <input type="text" name="room_or_link" placeholder="R.204 atau link Zoom/Meet" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>

        {{-- 7. Betta Care --}}
        <div id="input-panel-betta" class="input-sec-panel {{ $activeSection === 'betta' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Tambah Jadwal Perawatan Cupang</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['betta']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.betta.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="betta">

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Nama Tank</label>
                    <input type="text" name="tank_name" required placeholder="Tank Alpha" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Aktivitas</label>
                    <select name="activity" class="nv-input w-full px-3 py-2.5 text-sm">
                        @foreach (\App\Models\BettaSchedule::ACTIVITIES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Tipe Jadwal</label>
                    <select name="schedule_type" class="nv-input w-full px-3 py-2.5 text-sm">
                        <option value="interval">Interval (Hari)</option>
                        <option value="weekly">Mingguan (Hari)</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Nilai (Angka / Nama Hari)</label>
                    <input type="text" name="schedule_value" required placeholder="3 atau sunday" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Catatan Opsional</label>
                    <input type="text" name="notes" placeholder="Dosis ketapang, takaran pakan..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Simpan Jadwal
                    </button>
                </div>
            </form>
        </div>

        {{-- 8. Goals --}}
        <div id="input-panel-goals" class="input-sec-panel {{ $activeSection === 'goals' ? 'tab-panel-animate' : 'hidden' }} space-y-6">
            <div>
                <h3 class="font-display text-base font-bold text-nova-text">Tambah Goal Baru</h3>
                <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['goals']['desc'] }}</p>
                <form method="POST" action="{{ route('dashboard.goals.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                    @csrf
                    <input type="hidden" name="redirect_tab" value="input">
                    <input type="hidden" name="redirect_section" value="goals">

                    <div class="md:col-span-3">
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Kategori</label>
                        <select name="category" class="nv-input w-full px-3 py-2.5 text-sm">
                            <option value="finance">Uang / Investasi</option>
                            <option value="knowledge">Ilmu / Skill</option>
                        </select>
                    </div>

                    <div class="md:col-span-5">
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Judul Goal</label>
                        <input type="text" name="title" required placeholder="Dana Darurat, Kuasai Laravel..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Target Angka</label>
                        <input type="number" name="target_value" min="1" required placeholder="5000000" class="nv-input w-full px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Satuan</label>
                        <input type="text" name="unit" value="Rp" required placeholder="Rp / jam" class="nv-input w-full px-3 py-2.5 text-sm">
                    </div>

                    <div class="md:col-span-4">
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Target Tanggal (Opsional)</label>
                        <input type="date" name="target_date" class="nv-input w-full px-3 py-2.5 text-sm">
                    </div>

                    <div class="md:col-span-5">
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Catatan</label>
                        <input type="text" name="notes" placeholder="Strategi pencapaian..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="flex items-end md:col-span-3">
                        <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                            Simpan Goal
                        </button>
                    </div>
                </form>
            </div>

            @if ($activeGoals->isNotEmpty())
                <div class="border-t border-nova-border pt-5">
                    <h4 class="font-display text-sm font-bold text-nova-text">Update Progres Goal Aktif</h4>
                    <form id="quickGoalProgressForm" method="POST" action="{{ route('dashboard.goals.progress', $activeGoals->first()) }}" class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-12">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="redirect_tab" value="input">
                        <input type="hidden" name="redirect_section" value="goals">

                        <select id="quickGoalSelect" onchange="updateQuickGoalAction(this.value)" class="nv-input md:col-span-6 px-3 py-2.5 text-sm">
                            @foreach ($activeGoals as $ag)
                                <option value="{{ route('dashboard.goals.progress', $ag) }}">
                                    {{ $ag->title }} ({{ $ag->progressPercentage() }}% — {{ $ag->unit }})
                                </option>
                            @endforeach
                        </select>

                        <input type="number" name="delta" min="1" required placeholder="Tambah progres (+ nominal / modul)" class="nv-input md:col-span-4 px-3.5 py-2.5 text-sm">

                        <button type="submit" class="rounded-xl border border-nova-green/40 bg-nova-green/15 px-4 py-2.5 text-sm font-semibold text-nova-green transition hover:bg-nova-green/25 md:col-span-2">
                            + Progres
                        </button>
                    </form>
                </div>
            @endif
        </div>

        {{-- 9. Lifestyle --}}
        <div id="input-panel-lifestyle" class="input-sec-panel {{ $activeSection === 'lifestyle' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Catat Sesi Workout / Gaming</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['lifestyle']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.lifestyle.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="lifestyle">

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Kategori</label>
                    <select name="category" class="nv-input w-full px-3 py-2.5 text-sm">
                        <option value="workout">Workout</option>
                        <option value="gaming">Gaming</option>
                    </select>
                </div>

                <div class="md:col-span-4">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Aktivitas / Game</label>
                    <input type="text" name="activity" required placeholder="Push Day / Valorant / Lari..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Durasi (Menit)</label>
                    <input type="number" name="duration_minutes" min="1" max="1440" value="45" required class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Waktu</label>
                    <input type="datetime-local" name="logged_at" value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" class="nv-input w-full px-3 py-2.5 text-sm">
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Catatan / PR / Rank</label>
                    <input type="text" name="notes" placeholder="Catatan sesi..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Catat Sesi
                    </button>
                </div>
            </form>
        </div>

        {{-- 10. Kingdom Jockey --}}
        <div id="input-panel-kingdom" class="input-sec-panel {{ $activeSection === 'kingdom' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Tambah Order / Event Kingdom Jockey</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['kingdom']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.kingdom.store') }}" class="mt-4 grid grid-cols-1 gap-3.5 md:grid-cols-12">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="kingdom">

                <div class="md:col-span-5">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Judul Order</label>
                    <input type="text" name="title" required placeholder="Joki Mythic #1042" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-3">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Nominal (Rp)</label>
                    <input type="number" name="amount" min="0" value="0" placeholder="150000" class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="md:col-span-4">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Status</label>
                    <select name="status" class="nv-input w-full px-3 py-2.5 text-sm">
                        <option value="open">Open</option>
                        <option value="in_progress">In Progress</option>
                        <option value="done">Done</option>
                    </select>
                </div>

                <div class="md:col-span-9">
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Catatan Server / Hero / Customer</label>
                    <input type="text" name="notes" placeholder="Catatan order..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                </div>

                <div class="flex items-end md:col-span-3">
                    <button type="submit" class="nv-btn-primary w-full px-4 py-2.5 text-sm">
                        Simpan Order KJ
                    </button>
                </div>
            </form>
        </div>

        {{-- 11. Notes --}}
        <div id="input-panel-notes" class="input-sec-panel {{ $activeSection === 'notes' ? 'tab-panel-animate' : 'hidden' }}">
            <h3 class="font-display text-base font-bold text-nova-text">Tulis Catatan Cepat (Second Brain)</h3>
            <p class="mt-0.5 text-xs text-nova-text2">{{ $inputSections['notes']['desc'] }}</p>
            <form method="POST" action="{{ route('dashboard.notes.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <input type="hidden" name="redirect_tab" value="input">
                <input type="hidden" name="redirect_section" value="notes">

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Judul Opsional</label>
                        <input type="text" name="title" placeholder="Ringkasan materi / ide..." class="nv-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Tags (Pisah Koma)</label>
                        <input type="text" name="tags" placeholder="ide, kuliah, xauusd" class="nv-input w-full px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-[11px] uppercase tracking-wider text-nova-text3">Isi Catatan</label>
                    <textarea name="content" rows="4" required placeholder="Tulis catatan, ide, referensi, atau rangkuman..." class="nv-input w-full px-3.5 py-2.5 text-sm"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="nv-btn-primary px-6 py-2.5 text-sm">
                        Simpan Catatan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function switchInputSection(sectionKey) {
        document.querySelectorAll('.input-sec-panel').forEach((panel) => {
            const match = panel.id === `input-panel-${sectionKey}`;
            panel.classList.toggle('hidden', !match);
            if (match) {
                panel.classList.remove('tab-panel-animate');
                void panel.offsetWidth;
                panel.classList.add('tab-panel-animate');
            }
        });

        document.querySelectorAll('.input-sec-btn').forEach((btn) => {
            const active = btn.dataset.inputTab === sectionKey;
            btn.className = `input-sec-btn flex items-center gap-2 rounded-xl border px-3 py-2.5 text-left text-xs font-semibold transition duration-300 ${
                active
                    ? 'border-nova-sky bg-nova-sky4 text-nova-text shadow-md shadow-nova-sky/15'
                    : 'border-nova-border bg-nova-bg2 text-nova-text2 hover:border-nova-border2 hover:text-nova-text'
            }`;
            const dot = btn.querySelector('span:first-child');
            if (dot) {
                dot.className = `h-2 w-2 shrink-0 rounded-full ${active ? 'bg-nova-sky' : 'bg-nova-border2'}`;
            }
        });

        const viewTab = sectionKey === 'budget' ? 'cashflows' : sectionKey;
        const viewLink = document.getElementById('inputViewResultLink');
        if (viewLink) {
            viewLink.href = `{{ route('dashboard') }}?tab=${viewTab}`;
        }

        const url = new URL(window.location.href);
        url.searchParams.set('tab', 'input');
        url.searchParams.set('section', sectionKey);
        window.history.replaceState({}, '', url);
    }

    function updateQuickGoalAction(actionUrl) {
        const form = document.getElementById('quickGoalProgressForm');
        if (form && actionUrl) {
            form.action = actionUrl;
        }
    }
</script>
