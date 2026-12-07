@props([
    'hours' => null,
    'mode' => 'card', // 'topbar' | 'mobile-bar' | 'card'
])

@php
    $now = now('Asia/Jakarta');
    $dayOfWeek = $now->dayOfWeekIso; // 1 = Senin ... 7 = Minggu
    $minutesNow = ($now->hour * 60) + $now->minute;

    $scheduleConfig = [
        'monThuStart' => 8 * 60,
        'monThuEnd' => 15 * 60,
        'friStart' => 8 * 60,
        'friEnd' => 11 * 60 + 30,
    ];

    if (is_array($hours)) {
        foreach ($hours as $line) {
            if (! is_string($line)) {
                continue;
            }
            $lower = mb_strtolower($line);
            if (preg_match_all('/(\d{1,2})[.:](\d{2})/', $line, $matches) && count($matches[0]) >= 2) {
                $startMin = ((int) $matches[1][0] * 60) + (int) $matches[2][0];
                $endMin = ((int) $matches[1][1] * 60) + (int) $matches[2][1];
                if (str_contains($lower, 'senin')) {
                    $scheduleConfig['monThuStart'] = $startMin;
                    $scheduleConfig['monThuEnd'] = $endMin;
                } elseif (str_contains($lower, 'jumat')) {
                    $scheduleConfig['friStart'] = $startMin;
                    $scheduleConfig['friEnd'] = $endMin;
                }
            }
        }
    }

    $breakStart = 12 * 60;
    $breakEnd = 13 * 60;

    $statusKey = 'closed';
    $statusLabel = 'Layanan Tutup';
    $statusNote = 'Buka hari kerja mulai 08.00 WIB';

    if ($dayOfWeek >= 1 && $dayOfWeek <= 4) {
        if ($minutesNow >= $scheduleConfig['monThuStart'] && $minutesNow < $scheduleConfig['monThuEnd']) {
            if ($minutesNow >= $breakStart && $minutesNow < $breakEnd) {
                $statusKey = 'break';
                $statusLabel = 'Jam Istirahat';
                $statusNote = 'Pelayanan dibuka kembali pukul 13.00 WIB';
            } else {
                $statusKey = 'open';
                $statusLabel = 'Layanan Buka';
                $endFormatted = sprintf('%02d.%02d', intdiv($scheduleConfig['monThuEnd'], 60), $scheduleConfig['monThuEnd'] % 60);
                $statusNote = "Melayani hari ini hingga {$endFormatted} WIB";
            }
        } elseif ($minutesNow < $scheduleConfig['monThuStart']) {
            $startFormatted = sprintf('%02d.%02d', intdiv($scheduleConfig['monThuStart'], 60), $scheduleConfig['monThuStart'] % 60);
            $statusNote = "Buka hari ini pukul {$startFormatted} WIB";
        } else {
            $statusNote = $dayOfWeek === 4 ? 'Buka kembali Jumat pukul 08.00 WIB' : 'Buka kembali besok pukul 08.00 WIB';
        }
    } elseif ($dayOfWeek === 5) {
        if ($minutesNow >= $scheduleConfig['friStart'] && $minutesNow < $scheduleConfig['friEnd']) {
            $statusKey = 'open';
            $statusLabel = 'Layanan Buka';
            $endFormatted = sprintf('%02d.%02d', intdiv($scheduleConfig['friEnd'], 60), $scheduleConfig['friEnd'] % 60);
            $statusNote = "Pelayanan hari Jumat hingga {$endFormatted} WIB";
        } elseif ($minutesNow < $scheduleConfig['friStart']) {
            $startFormatted = sprintf('%02d.%02d', intdiv($scheduleConfig['friStart'], 60), $scheduleConfig['friStart'] % 60);
            $statusNote = "Buka hari ini pukul {$startFormatted} WIB";
        } else {
            $statusNote = 'Buka kembali hari Senin pukul 08.00 WIB';
        }
    } else {
        $statusNote = 'Akhir pekan, buka kembali Senin pukul 08.00 WIB';
    }

    $initialDate = $now->locale('id')->translatedFormat('D, j M Y');
    $initialTime = $now->format('H.i');
@endphp

<div
    x-data="{
        dateText: @js($initialDate),
        timeText: @js($initialTime),
        statusKey: @js($statusKey),
        statusLabel: @js($statusLabel),
        statusNote: @js($statusNote),
        cfg: @js($scheduleConfig),
        tick() {
            try {
                const now = new Date();
                const parts = new Intl.DateTimeFormat('en-GB', {
                    timeZone: 'Asia/Jakarta',
                    weekday: 'short',
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                }).formatToParts(now);
                const get = (t) => parts.find((p) => p.type === t)?.value || '';
                const hh = parseInt(get('hour'), 10);
                const mm = parseInt(get('minute'), 10);
                if (!Number.isNaN(hh) && !Number.isNaN(mm)) {
                    this.timeText = String(hh).padStart(2, '0') + '.' + String(mm).padStart(2, '0');
                    const mins = hh * 60 + mm;
                    const dayShort = get('weekday');
                    const dayMap = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 };
                    const dow = dayMap[dayShort] || 1;
                    const fmt = (m) => String(Math.floor(m / 60)).padStart(2, '0') + '.' + String(m % 60).padStart(2, '0');
                    if (dow >= 1 && dow <= 4) {
                        if (mins >= this.cfg.monThuStart && mins < this.cfg.monThuEnd) {
                            if (mins >= 720 && mins < 780) {
                                this.statusKey = 'break';
                                this.statusLabel = 'Jam Istirahat';
                                this.statusNote = 'Pelayanan dibuka kembali pukul 13.00 WIB';
                            } else {
                                this.statusKey = 'open';
                                this.statusLabel = 'Layanan Buka';
                                this.statusNote = 'Melayani hari ini hingga ' + fmt(this.cfg.monThuEnd) + ' WIB';
                            }
                        } else {
                            this.statusKey = 'closed';
                            this.statusLabel = 'Layanan Tutup';
                            this.statusNote = mins < this.cfg.monThuStart
                                ? 'Buka hari ini pukul ' + fmt(this.cfg.monThuStart) + ' WIB'
                                : (dow === 4 ? 'Buka kembali Jumat pukul 08.00 WIB' : 'Buka kembali besok pukul 08.00 WIB');
                        }
                    } else if (dow === 5) {
                        if (mins >= this.cfg.friStart && mins < this.cfg.friEnd) {
                            this.statusKey = 'open';
                            this.statusLabel = 'Layanan Buka';
                            this.statusNote = 'Pelayanan hari Jumat hingga ' + fmt(this.cfg.friEnd) + ' WIB';
                        } else {
                            this.statusKey = 'closed';
                            this.statusLabel = 'Layanan Tutup';
                            this.statusNote = mins < this.cfg.friStart
                                ? 'Buka hari ini pukul ' + fmt(this.cfg.friStart) + ' WIB'
                                : 'Buka kembali hari Senin pukul 08.00 WIB';
                        }
                    } else {
                        this.statusKey = 'closed';
                        this.statusLabel = 'Layanan Tutup';
                        this.statusNote = 'Akhir pekan, buka kembali Senin pukul 08.00 WIB';
                    }
                }
                this.dateText = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    weekday: 'short',
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric'
                }).format(now);
            } catch (e) {}
        },
        init() {
            this.tick();
            setInterval(() => this.tick(), 20000);
        }
    }"
    {{ $attributes }}
>
    @if($mode === 'topbar')
        <div class="inline-flex items-center gap-2.5 text-brand-mist/95">
            <span class="inline-flex items-center gap-1.5 tabular-nums">
                <x-ui.icon name="clock" class="w-3.5 h-3.5 shrink-0" />
                <span x-text="dateText">{{ $initialDate }}</span>
                <span aria-hidden="true">&bull;</span>
                <strong class="font-semibold text-white" x-text="timeText + ' WIB'">{{ $initialTime }} WIB</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                  :class="{
                      'bg-emerald-500/20 text-emerald-100 border border-emerald-300/35': statusKey === 'open',
                      'bg-amber-400/20 text-amber-100 border border-amber-300/35': statusKey === 'break',
                      'bg-white/10 text-brand-mist border border-white/20': statusKey === 'closed'
                  }">
                <span class="h-1.5 w-1.5 rounded-full"
                      :class="{
                          'bg-emerald-300': statusKey === 'open',
                          'bg-amber-300': statusKey === 'break',
                          'bg-slate-300': statusKey === 'closed'
                      }"
                      aria-hidden="true"></span>
                <span x-text="statusLabel">{{ $statusLabel }}</span>
            </span>
        </div>
    @elseif($mode === 'mobile-bar')
        <div class="flex items-center justify-between gap-2 text-[11px] text-brand-mist/95">
            <span class="inline-flex items-center gap-1.5 truncate tabular-nums">
                <x-ui.icon name="clock" class="w-3 h-3 shrink-0" />
                <span x-text="dateText">{{ $initialDate }}</span>
                <span aria-hidden="true">&bull;</span>
                <strong class="font-semibold text-white" x-text="timeText + ' WIB'">{{ $initialTime }} WIB</strong>
            </span>
            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                  :class="{
                      'bg-emerald-500/25 text-emerald-100': statusKey === 'open',
                      'bg-amber-400/25 text-amber-100': statusKey === 'break',
                      'bg-white/15 text-brand-mist': statusKey === 'closed'
                  }">
                <span class="h-1.5 w-1.5 rounded-full"
                      :class="{
                          'bg-emerald-300': statusKey === 'open',
                          'bg-amber-300': statusKey === 'break',
                          'bg-slate-300': statusKey === 'closed'
                      }"
                      aria-hidden="true"></span>
                <span x-text="statusLabel">{{ $statusLabel }}</span>
            </span>
        </div>
    @else
        <div class="rounded-md border border-line bg-surface-alt px-3.5 py-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="inline-flex items-center gap-1.5 text-xs font-medium text-ink tabular-nums">
                    <x-ui.icon name="clock" class="w-3.5 h-3.5 text-brand-green shrink-0" />
                    <span x-text="dateText + ' • ' + timeText + ' WIB'">{{ $initialDate }} &bull; {{ $initialTime }} WIB</span>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                      :class="{
                          'bg-semantic-success-bg text-semantic-success-text border border-semantic-success-border': statusKey === 'open',
                          'bg-semantic-warning-bg text-semantic-warning-text border border-semantic-warning-border': statusKey === 'break',
                          'bg-white text-ink-muted border border-line': statusKey === 'closed'
                      }">
                    <span class="h-1.5 w-1.5 rounded-full"
                          :class="{
                              'bg-emerald-600': statusKey === 'open',
                              'bg-amber-600': statusKey === 'break',
                              'bg-slate-400': statusKey === 'closed'
                          }"
                          aria-hidden="true"></span>
                    <span x-text="statusLabel">{{ $statusLabel }}</span>
                </span>
            </div>
            <p class="mt-1 text-xs text-ink-muted" x-text="statusNote">{{ $statusNote }}</p>
        </div>
    @endif
</div>

