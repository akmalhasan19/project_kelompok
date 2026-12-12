import { memo, useEffect, useMemo, useRef } from 'react';

const SHORT_DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const SHORT_MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

function parseIsoDate(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') {
        return null;
    }
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return null;
    }
    return new Date(parts[0], parts[1] - 1, parts[2]);
}

function toIsoDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function addDays(isoDate, delta) {
    const parsed = parseIsoDate(isoDate) ?? new Date();
    const next = new Date(
        parsed.getFullYear(),
        parsed.getMonth(),
        parsed.getDate() + delta,
    );
    return toIsoDate(next);
}

function getWeekDays(isoDate) {
    const base = parseIsoDate(isoDate) ?? new Date();
    const dayOfWeek = base.getDay(); // 0 = Sun, 1 = Mon, ...
    const diffToMonday = dayOfWeek === 0 ? -6 : 1 - dayOfWeek;
    const monday = new Date(
        base.getFullYear(),
        base.getMonth(),
        base.getDate() + diffToMonday,
    );

    return Array.from({ length: 7 }, (_, offset) => {
        const d = new Date(
            monday.getFullYear(),
            monday.getMonth(),
            monday.getDate() + offset,
        );
        return {
            iso: toIsoDate(d),
            dayLabel: SHORT_DAYS[d.getDay()],
            dayNumber: d.getDate(),
            monthLabel: SHORT_MONTHS[d.getMonth()],
            dateLabel: `${d.getDate()} ${SHORT_MONTHS[d.getMonth()]}`,
        };
    });
}

function timeToMinutes(hhmm) {
    if (!hhmm || typeof hhmm !== 'string') {
        return null;
    }
    const [h, m] = hhmm.split(':').map(Number);
    if (Number.isNaN(h) || Number.isNaN(m)) {
        return null;
    }
    return h * 60 + m;
}

function formatHourRange(hourNumber) {
    const startH = String(hourNumber % 24).padStart(2, '0');
    const endH = String((hourNumber + 1) % 24).padStart(2, '0');
    return `${startH}:00 – ${endH}:00`;
}

function classifyUnavailable(reason, bufferMinutes) {
    const text = (reason ?? '').toLowerCase();
    if (
        text.includes('blackout') ||
        text.includes('diblokir') ||
        text.includes('maintenance') ||
        text.includes('buffer')
    ) {
        return {
            variant: 'buffer',
            label: text.includes('buffer')
                ? `Buffer ${bufferMinutes} mnt`
                : 'Maintenance / Blackout',
        };
    }

    if (text.includes('reservasi') || text.includes('dipakai')) {
        return {
            variant: 'booked',
            label: 'Dipesan',
        };
    }

    if (text.includes('minimal') && text.includes('jam')) {
        return {
            variant: 'booked',
            label: 'Notice Min.',
        };
    }

    if (text.includes('kuota')) {
        return {
            variant: 'booked',
            label: 'Kuota Penuh',
        };
    }

    return {
        variant: 'booked',
        label: 'Tidak Tersedia',
    };
}

const BOOKED_STRIPE_STYLE = {
    backgroundImage:
        'repeating-linear-gradient(-45deg, #F1F5F9, #F1F5F9 6px, #E2E8F0 6px, #E2E8F0 11px)',
};

const BUFFER_STRIPE_STYLE = {
    backgroundImage:
        'repeating-linear-gradient(-45deg, #FFF1F2, #FFF1F2 6px, #FFE4E6 6px, #FFE4E6 11px)',
};

export default memo(function TimeGrid({
    slots = [],
    loading = false,
    error = null,
    selectedStart = '',
    selectedEnd = '',
    onSelectSlot,
    onRetry,
    serviceDate = '',
    onSelectDate = null,
    onPrefetchDate = null,
    bufferMinutes = 15,
    minDurationMinutes = 30,
    maxDurationMinutes = 240,
}) {
    const buttonRefs = useRef([]);
    const activeDateRef = useRef(null);
    const previousWeekStartRef = useRef(null);

    const weekDays = useMemo(
        () => (serviceDate ? getWeekDays(serviceDate) : []),
        [serviceDate],
    );
    const weekStartIso = weekDays[0]?.iso ?? null;

    // Saat minggu berganti (panah/strip), pusatkan tanggal terpilih di strip
    // agar langsung terlihat tanpa menggeser halaman secara berlebihan.
    useEffect(() => {
        if (!weekStartIso || weekStartIso === previousWeekStartRef.current) {
            return;
        }
        const weekChanged = previousWeekStartRef.current !== null;
        previousWeekStartRef.current = weekStartIso;
        if (weekChanged) {
            activeDateRef.current?.scrollIntoView({
                block: 'nearest',
                inline: 'center',
            });
        }
    }, [weekStartIso]);

    const selStartMin = timeToMinutes(selectedStart);
    const selEndMin = timeToMinutes(selectedEnd);
    const hasSelection =
        selStartMin !== null && selEndMin !== null && selEndMin > selStartMin;
    const selectedDurationMinutes = hasSelection ? selEndMin - selStartMin : 0;
    const isBelowMinimumDuration =
        hasSelection && selectedDurationMinutes < (minDurationMinutes || 0);
    const blocksNeededForMinimum = isBelowMinimumDuration
        ? Math.ceil(
              (minDurationMinutes - selectedDurationMinutes) / 30,
          )
        : 0;

    // Group slots into hourly rows (each row has up to 2 half-hour segments: :00 and :30)
    const hourlyRows = useMemo(() => {
        const map = new Map();

        slots.forEach((slot, index) => {
            const startMin = timeToMinutes(slot.local_start);
            if (startMin === null) {
                return;
            }
            const hour = Math.floor(startMin / 60);
            const minute = startMin % 60;
            const bucket = minute < 30 ? 'first' : 'second';

            if (!map.has(hour)) {
                map.set(hour, {
                    hour,
                    label: formatHourRange(hour),
                    first: null,
                    second: null,
                });
            }

            const row = map.get(hour);
            row[bucket] = { ...slot, _index: index, _startMin: startMin };
        });

        return Array.from(map.values()).sort((a, b) => a.hour - b.hour);
    }, [slots]);

    const isSlotWithinSelection = (slot) => {
        if (!hasSelection || !slot) {
            return false;
        }
        const sMin = timeToMinutes(slot.local_start);
        if (sMin === null) {
            return false;
        }
        // A 30-min grid cell is selected if its start lies within [selStartMin, selEndMin)
        return sMin >= selStartMin && sMin < selEndMin;
    };

    // True bila semua blok yang mulai pada [fromMin, toMin) tersedia.
    const areBlocksAvailable = (fromMin, toMin) =>
        slots.every((candidate) => {
            const cStart = timeToMinutes(candidate.local_start);
            if (cStart === null || cStart < fromMin || cStart >= toMin) {
                return true;
            }
            return candidate.available;
        });

    const handleSlotClick = (slot) => {
        if (!slot?.available || !onSelectSlot) {
            return;
        }

        const clickedStart = timeToMinutes(slot.local_start);
        const clickedEnd = timeToMinutes(slot.local_end);
        if (clickedStart === null || clickedEnd === null) {
            return;
        }

        // Belum ada pilihan: klik blok untuk memilihnya (30 menit).
        if (!hasSelection) {
            onSelectSlot({
                local_start: slot.local_start,
                local_end: slot.local_end,
            });
            return;
        }

        // Blok yang sedang terpilih: klik lagi untuk membatalkan/memperpendek.
        if (clickedStart >= selStartMin && clickedStart < selEndMin) {
            if (clickedStart === selStartMin && clickedEnd === selEndMin) {
                // Satu-satunya blok terpilih: batalkan seluruh pilihan.
                onSelectSlot({ local_start: '', local_end: '' });
            } else if (clickedStart === selStartMin) {
                // Blok pertama: hapus blok ini, pilihan dimulai setelahnya.
                onSelectSlot({
                    local_start: slot.local_end,
                    local_end: selectedEnd,
                });
            } else {
                // Blok terakhir/tengah: akhiri pilihan sebelum blok ini
                // (blok ini dan semua blok sesudahnya dibatalkan).
                onSelectSlot({
                    local_start: selectedStart,
                    local_end: slot.local_start,
                });
            }
            return;
        }

        // Blok di luar pilihan: perluas pilihan bila terhubung penuh oleh
        // blok-blok tersedia dan tidak melewati durasi maksimal.
        const withinMax = (totalMinutes) =>
            !maxDurationMinutes || totalMinutes <= maxDurationMinutes;

        if (
            clickedEnd <= selStartMin &&
            withinMax(selEndMin - clickedStart) &&
            areBlocksAvailable(clickedStart, selStartMin)
        ) {
            onSelectSlot({
                local_start: slot.local_start,
                local_end: selectedEnd,
            });
            return;
        }

        if (
            clickedStart >= selEndMin &&
            withinMax(clickedEnd - selStartMin) &&
            areBlocksAvailable(selEndMin, clickedEnd)
        ) {
            onSelectSlot({
                local_start: selectedStart,
                local_end: slot.local_end,
            });
            return;
        }

        // Tidak terhubung atau melewati batas maks: mulai pilihan baru.
        onSelectSlot({
            local_start: slot.local_start,
            local_end: slot.local_end,
        });
    };

    const handleKeyDown = (event, currentIndex) => {
        const direction =
            event.key === 'ArrowRight' || event.key === 'ArrowDown'
                ? 1
                : event.key === 'ArrowLeft' || event.key === 'ArrowUp'
                  ? -1
                  : 0;

        if (direction === 0) {
            return;
        }

        event.preventDefault();
        const total = slots.length;
        for (let step = 1; step <= total; step++) {
            const nextIndex = (currentIndex + direction * step + total) % total;
            if (slots[nextIndex]?.available && buttonRefs.current[nextIndex]) {
                buttonRefs.current[nextIndex].focus();
                break;
            }
        }
    };

    const renderCell = (slot, isRowMergedSelected = false, position = 'single') => {
        if (!slot) {
            return (
                <div className="h-11 rounded-lg border border-dashed border-[#E2E8F0]/70 bg-slate-50/40" />
            );
        }

        const isSelected = isSlotWithinSelection(slot);
        const unavailableMeta = !slot.available
            ? classifyUnavailable(slot.reason, bufferMinutes)
            : null;

        const mergedRadius = isRowMergedSelected
            ? position === 'left'
                ? 'rounded-l-lg rounded-r-none border-r-0'
                : 'rounded-r-lg rounded-l-none border-l-0'
            : 'rounded-lg';

        if (!slot.available) {
            const isBuffer = unavailableMeta.variant === 'buffer';
            return (
                <button
                    key={`${slot.local_start}-${slot.local_end}`}
                    ref={(el) => {
                        buttonRefs.current[slot._index] = el;
                    }}
                    type="button"
                    disabled
                    title={slot.reason ?? unavailableMeta.label}
                    style={isBuffer ? BUFFER_STRIPE_STYLE : BOOKED_STRIPE_STYLE}
                    className={`flex h-11 w-full cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border px-2 text-xs font-semibold ${
                        isBuffer
                            ? 'border-[#FECDD3] text-[#BE123C]'
                            : 'border-[#E2E8F0] text-[#475569]'
                    }`}
                >
                    {isBuffer ? (
                        <svg
                            aria-hidden="true"
                            className="h-3.5 w-3.5 shrink-0 text-[#DC2626]"
                            viewBox="0 0 24 24"
                            fill="currentColor"
                        >
                            <path d="M12 2L1 21h22L12 2zm0 4.8L19.53 19H4.47L12 6.8zM11 10v4h2v-4h-2zm0 6v2h2v-2h-2z" />
                        </svg>
                    ) : (
                        <svg
                            aria-hidden="true"
                            className="h-3.5 w-3.5 shrink-0 text-[#64748B]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <rect
                                x="5"
                                y="11"
                                width="14"
                                height="10"
                                rx="2"
                            />
                            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                        </svg>
                    )}
                    <span className="truncate">{unavailableMeta.label}</span>
                </button>
            );
        }

        return (
            <button
                key={`${slot.local_start}-${slot.local_end}`}
                ref={(el) => {
                    buttonRefs.current[slot._index] = el;
                }}
                type="button"
                aria-pressed={isSelected}
                onClick={() => handleSlotClick(slot)}
                onKeyDown={(event) => handleKeyDown(event, slot._index)}
                title={
                    isSelected
                        ? `Terpilih ${selectedStart} – ${selectedEnd} WIB · klik untuk batalkan blok ${slot.local_start} – ${slot.local_end}`
                        : `Pilih blok 30 menit ${slot.local_start} – ${slot.local_end} WIB`
                }
                className={`group relative flex h-11 w-full items-center justify-center border px-2 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8] focus-visible:ring-offset-1 ${mergedRadius} ${
                    isSelected
                        ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-[0_2px_6px_rgba(37,99,235,0.25)]'
                        : 'border-[#E2E8F0] bg-white text-[#475569] hover:border-[#2563EB] hover:bg-[#EFF6FF] hover:text-[#1D4ED8]'
                }`}
            >
                {isSelected ? (
                    <span className="truncate text-[11px] font-bold tracking-tight">
                        {slot.local_start} – {slot.local_end}
                    </span>
                ) : (
                    <span className="text-[11px] font-medium text-[#94A3B8] transition group-hover:font-semibold group-hover:text-[#1D4ED8]">
                        {slot.local_start}
                    </span>
                )}
            </button>
        );
    };

    return (
        <div className="space-y-4">
            {/* 7-Day Date Strip: kartu tanggal tetap 60px dan bisa digeser di
                mobile (kartu berikutnya sengaja mengintip sebagai petunjuk),
                lalu melebar rata memenuhi baris mulai breakpoint sm. */}
            {onSelectDate && weekDays.length > 0 && (
                <div className="flex items-center gap-2">
                    <div className="scrollbar-none flex min-w-0 flex-1 snap-x gap-2 overflow-x-auto pb-1 pt-0.5">
                        {weekDays.map((day) => {
                            const isActive = day.iso === serviceDate;
                            return (
                                <button
                                    key={day.iso}
                                    ref={isActive ? activeDateRef : undefined}
                                    type="button"
                                    onClick={() => onSelectDate(day.iso)}
                                    onMouseEnter={() =>
                                        !isActive && onPrefetchDate?.(day.iso)
                                    }
                                    onFocus={() =>
                                        !isActive && onPrefetchDate?.(day.iso)
                                    }
                                    aria-pressed={isActive}
                                    aria-label={`${day.dayLabel}, ${day.dateLabel}`}
                                    className={`flex min-h-[64px] shrink-0 grow basis-[60px] snap-start flex-col items-center justify-center rounded-xl border px-1 py-2 text-center transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8] sm:basis-0 ${
                                        isActive
                                            ? 'border-[#2563EB] bg-[#2563EB] text-white shadow-[0_3px_10px_rgba(37,99,235,0.28)]'
                                            : 'border-[#E2E8F0] bg-white text-[#0F172A] hover:border-[#93C5FD] hover:bg-[#EFF6FF]/60'
                                    }`}
                                >
                                    <span
                                        className={`text-[11px] font-semibold leading-tight ${
                                            isActive
                                                ? 'text-blue-100'
                                                : 'text-[#64748B]'
                                        }`}
                                    >
                                        {day.dayLabel}
                                    </span>
                                    <span className="mt-0.5 text-base font-extrabold leading-none tabular-nums">
                                        {day.dayNumber}
                                    </span>
                                    <span
                                        className={`mt-0.5 text-[10px] font-medium leading-tight ${
                                            isActive
                                                ? 'text-blue-100'
                                                : 'text-[#64748B]'
                                        }`}
                                    >
                                        {day.monthLabel}
                                    </span>
                                </button>
                            );
                        })}
                    </div>

                    <div className="flex shrink-0 items-center gap-1.5">
                        <button
                            type="button"
                            onClick={() =>
                                onSelectDate(addDays(serviceDate, -7))
                            }
                            aria-label="Minggu sebelumnya"
                            className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-[#334155] transition hover:border-[#CBD5E1] hover:bg-slate-50"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2.2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M15 18l-6-6 6-6" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            onClick={() =>
                                onSelectDate(addDays(serviceDate, 7))
                            }
                            aria-label="Minggu berikutnya"
                            className="inline-flex h-10 w-10 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-[#334155] transition hover:border-[#CBD5E1] hover:bg-slate-50"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2.2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M9 18l6-6-6-6" />
                            </svg>
                        </button>
                    </div>
                </div>
            )}

            {/* Loading State */}
            {loading && slots.length === 0 ? (
                <div
                    aria-busy="true"
                    aria-label="Memuat ketersediaan slot"
                    className="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white"
                >
                    <div className="grid grid-cols-[100px_1fr_1fr] gap-2 border-b border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5">
                        <div className="h-4 w-12 rounded bg-slate-200 motion-safe:animate-pulse" />
                        <div className="h-4 w-20 rounded bg-slate-200 motion-safe:animate-pulse" />
                        <div className="h-4 w-20 rounded bg-slate-200 motion-safe:animate-pulse" />
                    </div>
                    <div className="divide-y divide-[#F1F5F9] p-3">
                        {Array.from({ length: 6 }).map((_, index) => (
                            <div
                                key={index}
                                className="grid grid-cols-[96px_1fr_1fr] items-center gap-2 py-2"
                            >
                                <div className="h-4 w-20 rounded bg-slate-100 motion-safe:animate-pulse" />
                                <div className="h-10 rounded-lg bg-slate-100 motion-safe:animate-pulse" />
                                <div className="h-10 rounded-lg bg-slate-100 motion-safe:animate-pulse" />
                            </div>
                        ))}
                    </div>
                </div>
            ) : error ? (
                <div
                    role="alert"
                    className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-[#B91C1C]"
                >
                    <p className="font-semibold">
                        Gagal memuat ketersediaan slot
                    </p>
                    <p className="mt-1 text-xs">{error}</p>
                    {onRetry && (
                        <button
                            type="button"
                            onClick={onRetry}
                            className="mt-3 min-h-[38px] rounded-lg bg-[#B91C1C] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-red-800"
                        >
                            Coba lagi
                        </button>
                    )}
                </div>
            ) : slots.length === 0 ? (
                <div className="rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-6 text-center">
                    <p className="text-sm font-semibold text-[#0F172A]">
                        Tidak ada jam operasional pada tanggal ini
                    </p>
                    <p className="mt-1 text-xs text-[#64748B]">
                        Fasilitas tutup pada hari yang dipilih. Silakan pilih
                        tanggal lain pada kalender di atas.
                    </p>
                </div>
            ) : (
                <>
                    {/* Visual Schedule Table */}
                    <div className="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
                        <div className="grid grid-cols-[92px_minmax(0,1fr)_minmax(0,1fr)] items-center border-b border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2.5 text-xs font-semibold text-[#475569] sm:grid-cols-[112px_minmax(0,1fr)_minmax(0,1fr)]">
                            <span>Waktu</span>
                            <span className="text-center">Menit :00 – :30</span>
                            <span className="text-center">Menit :30 – :00</span>
                        </div>

                        <div
                            role="group"
                            aria-label="Pilihan blok waktu 30 menit ruangan"
                            className="max-h-[380px] divide-y divide-[#F1F5F9] overflow-y-auto"
                        >
                            {hourlyRows.map((row) => {
                                const firstSelected = isSlotWithinSelection(
                                    row.first,
                                );
                                const secondSelected = isSlotWithinSelection(
                                    row.second,
                                );
                                const bothSelected =
                                    firstSelected && secondSelected;

                                return (
                                    <div
                                        key={row.hour}
                                        className="grid grid-cols-[92px_minmax(0,1fr)_minmax(0,1fr)] items-center gap-1.5 px-3 py-1.5 sm:grid-cols-[112px_minmax(0,1fr)_minmax(0,1fr)] sm:gap-2"
                                    >
                                        <span className="text-xs font-medium tabular-nums text-[#475569]">
                                            {row.label}
                                        </span>

                                        {bothSelected ? (
                                            <div className="col-span-2 grid grid-cols-2">
                                                {renderCell(
                                                    row.first,
                                                    true,
                                                    'left',
                                                )}
                                                {renderCell(
                                                    row.second,
                                                    true,
                                                    'right',
                                                )}
                                            </div>
                                        ) : (
                                            <>
                                                {renderCell(
                                                    row.first,
                                                    false,
                                                    'single',
                                                )}
                                                {renderCell(
                                                    row.second,
                                                    false,
                                                    'single',
                                                )}
                                            </>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* Legend & Refresh Status */}
                    <div className="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div className="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-[#475569]">
                            <span className="inline-flex items-center gap-1.5">
                                <span className="h-3.5 w-5 rounded border border-[#CBD5E1] bg-white" />
                                Tersedia
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <span className="h-3.5 w-5 rounded bg-[#2563EB]" />
                                Dipilih
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <span
                                    style={BOOKED_STRIPE_STYLE}
                                    className="h-3.5 w-5 rounded border border-[#CBD5E1]"
                                />
                                Terisi / Pending
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <span
                                    style={BUFFER_STRIPE_STYLE}
                                    className="h-3.5 w-5 rounded border border-[#FECDD3]"
                                />
                                Buffer / Maintenance
                            </span>
                        </div>

                        <div className="flex items-center gap-2 text-[11px] text-[#64748B]">
                            {loading ? (
                                <span className="font-semibold text-[#1D4ED8]">
                                    Menyegarkan…
                                </span>
                            ) : (
                                <span>
                                    Klik blok untuk memilih · klik lagi blok
                                    biru untuk membatalkan · tiap blok 30
                                    menit
                                    {isBelowMinimumDuration
                                        ? ` · pilih ${blocksNeededForMinimum} blok lagi (minimal ${minDurationMinutes} menit)`
                                        : ''}
                                </span>
                            )}
                            {hasSelection && onSelectSlot && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        onSelectSlot({
                                            local_start: '',
                                            local_end: '',
                                        })
                                    }
                                    className="shrink-0 rounded-md border border-red-200 px-2 py-1 text-[11px] font-semibold text-[#B91C1C] transition hover:bg-red-50"
                                >
                                    Batalkan pilihan
                                </button>
                            )}
                        </div>
                    </div>
                </>
            )}
        </div>
    );
});
