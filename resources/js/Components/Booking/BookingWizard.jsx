import AttachmentUploadField from '@/Components/Booking/AttachmentUploadField';
import TimeGrid from '@/Components/Booking/TimeGrid';
import InputError from '@/Components/InputError';
import useAvailability, { prefetchAvailability } from '@/Hooks/useAvailability';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { Link, useForm } from '@inertiajs/react';
import { useCallback, useMemo, useRef } from 'react';

const ID_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

function formatCompactMinutes(minutes) {
    const value = Number(minutes) || 0;

    if (value >= 60) {
        const hours = Math.floor(value / 60);
        const rest = value % 60;

        return rest === 0 ? `${hours} jam` : `${hours} jam ${rest} mnt`;
    }

    return `${value} mnt`;
}

function minParticipantsForCapacity(capacity) {
    return Math.max(1, Math.ceil((Number(capacity) || 0) * 0.2));
}

function formatDurationLabel(startsAt, endsAt) {
    if (!startsAt || !endsAt) {
        return '';
    }
    const [sh, sm] = startsAt.split(':').map(Number);
    const [eh, em] = endsAt.split(':').map(Number);
    if ([sh, sm, eh, em].some(Number.isNaN)) {
        return '';
    }
    let diff = eh * 60 + em - (sh * 60 + sm);
    if (diff <= 0) {
        diff += 24 * 60;
    }
    const hours = Math.floor(diff / 60);
    const mins = diff % 60;
    if (hours > 0 && mins > 0) {
        return `${hours} Jam ${mins} Mnt`;
    }
    if (hours > 0) {
        return `${hours} Jam`;
    }
    return `${mins} Menit`;
}

function formatIndonesianDate(isoDate) {
    if (!isoDate) {
        return 'Pilih tanggal';
    }
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return isoDate;
    }
    const [year, month, day] = parts;
    const date = new Date(year, month - 1, day);
    return ID_DATE_FORMATTER.format(date);
}

export default function BookingWizard({
    facilities = [],
    selectedFacilityId = null,
    initialDate = '',
    initialStartsAt = '',
    initialEndsAt = '',
    initialParticipants = null,
    initialAvailability = null,
    defaultContact = { name: '', phone: '' },
}) {
    const dateInputRef = useRef(null);

    const initialFacility =
        facilities.find(
            (item) => Number(item.id) === Number(selectedFacilityId),
        ) ??
        facilities[0] ??
        null;
    const initialMinParticipants =
        initialFacility?.rules?.min_participants ??
        minParticipantsForCapacity(initialFacility?.capacity ?? 1);
    const initialMaxParticipants = initialFacility?.capacity ?? initialMinParticipants;
    const initialParticipantCount =
        initialParticipants === null || initialParticipants === undefined
            ? initialMinParticipants
            : Math.max(
                  initialMinParticipants,
                  Math.min(
                      Number(initialParticipants) || initialMinParticipants,
                      initialMaxParticipants,
                  ),
              );

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        resource_type: 'interval',
        resource_id: selectedFacilityId ?? facilities[0]?.id ?? '',
        service_date: initialDate,
        starts_at: initialStartsAt ?? '',
        ends_at: initialEndsAt ?? '',
        participant_count: initialParticipantCount,
        purpose: '',
        contact_name: defaultContact.name ?? '',
        contact_phone: defaultContact.phone ?? '',
        attachment: null,
    });

    useFocusFirstError(errors);

    const selectedFacility = useMemo(
        () =>
            facilities.find(
                (item) => Number(item.id) === Number(data.resource_id),
            ) ?? null,
        [facilities, data.resource_id],
    );

    const availability = useAvailability({
        resourceType: 'interval',
        resourceId: data.resource_id,
        date: data.service_date,
        participants: data.participant_count || 1,
        initialData: initialAvailability,
    });

    const slots = availability.data?.slots ?? [];
    const rules = selectedFacility?.rules ?? {};
    const maxCapacity = selectedFacility?.capacity ?? 1;
    const minParticipants =
        rules.min_participants ?? minParticipantsForCapacity(maxCapacity);
    const isBelowMinimum =
        Number(data.participant_count) < minParticipants;
    const hasSelectedTime = Boolean(data.starts_at && data.ends_at);
    const conflictError = errors.booking;
    const formattedDate = useMemo(
        () => formatIndonesianDate(data.service_date),
        [data.service_date],
    );
    const durationLabel = useMemo(
        () => formatDurationLabel(data.starts_at, data.ends_at),
        [data.starts_at, data.ends_at],
    );

    const minDurationMinutes = rules.min_duration_minutes ?? 30;
    const selectedDurationMinutes = useMemo(() => {
        if (!data.starts_at || !data.ends_at) {
            return 0;
        }
        const [sh, sm] = data.starts_at.split(':').map(Number);
        const [eh, em] = data.ends_at.split(':').map(Number);
        if ([sh, sm, eh, em].some(Number.isNaN)) {
            return 0;
        }
        let diff = eh * 60 + em - (sh * 60 + sm);
        if (diff <= 0) {
            diff += 24 * 60;
        }
        return diff;
    }, [data.starts_at, data.ends_at]);
    const isBelowMinDuration =
        hasSelectedTime && selectedDurationMinutes < minDurationMinutes;

    const handleSelectFacility = (facilityId) => {
        const nextFacility = facilities.find(
            (item) => Number(item.id) === Number(facilityId),
        );
        const nextMax = nextFacility?.capacity ?? 1;
        const nextMin =
            nextFacility?.rules?.min_participants ??
            minParticipantsForCapacity(nextMax);
        setData((prev) => ({
            ...prev,
            resource_id: Number(facilityId),
            starts_at: '',
            ends_at: '',
            participant_count: Math.max(
                nextMin,
                Math.min(prev.participant_count || nextMin, nextMax),
            ),
        }));
        clearErrors(
            'booking',
            'starts_at',
            'ends_at',
            'resource_id',
            'participant_count',
            'attachment',
        );
    };

    const handleSelectDate = useCallback(
        (nextDate) => {
            if (!nextDate) {
                return;
            }
            setData((prev) => ({
                ...prev,
                service_date: nextDate,
                starts_at: '',
                ends_at: '',
            }));
            clearErrors('booking', 'service_date', 'starts_at', 'ends_at');
        },
        [setData, clearErrors],
    );

    const handleSelectSlot = useCallback(
        (slot) => {
            setData((prev) => ({
                ...prev,
                starts_at: slot.local_start,
                ends_at: slot.local_end,
            }));
            clearErrors('booking', 'starts_at', 'ends_at');
        },
        [setData, clearErrors],
    );

    const handlePrefetchDate = useCallback(
        (targetDate) => {
            prefetchAvailability({
                resourceType: 'interval',
                resourceId: data.resource_id,
                date: targetDate,
                participants: data.participant_count || 1,
            });
        },
        [data.resource_id, data.participant_count],
    );

    const handleParticipantsChange = (nextCount) => {
        const clamped = Math.min(
            maxCapacity,
            Math.max(minParticipants, Number(nextCount) || minParticipants),
        );
        setData('participant_count', clamped);
        clearErrors('participant_count');
    };

    const handleSubmit = (event) => {
        event.preventDefault();

        if (
            processing ||
            isBelowMinimum ||
            !hasSelectedTime ||
            isBelowMinDuration
        ) {
            return;
        }

        post(route('bookings.store'), {
            preserveScroll: true,
            onError: (serverErrors) => {
                if (
                    serverErrors.booking ||
                    serverErrors.starts_at ||
                    serverErrors.ends_at
                ) {
                    availability.refresh();
                }
            },
        });
    };

    if (facilities.length === 0) {
        return (
            <div className="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center">
                <p className="text-base font-bold text-[#0F172A]">
                    Belum ada fasilitas aktif untuk dibooking
                </p>
                <p className="mt-1 text-sm text-[#64748B]">
                    Silakan kembali lagi setelah admin mengaktifkan ruangan.
                </p>
                <Link
                    href={route('facilities.index')}
                    className="mt-4 inline-flex items-center rounded-xl bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E40AF]"
                >
                    Kembali ke katalog
                </Link>
            </div>
        );
    }

    return (
        <form onSubmit={handleSubmit} className="space-y-5">
            {/* Hero Facility Card */}
            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-[0_1px_3px_rgba(15,23,42,0.04)] sm:p-5">
                <div className="grid gap-5 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:items-center">
                    {/* Left Visual / Room Selector Panel */}
                    <div className="flex h-full flex-col justify-between overflow-hidden rounded-xl bg-gradient-to-br from-[#1E3A8A] via-[#1D4ED8] to-[#2563EB] p-5 text-white">
                        <div className="flex items-start justify-between gap-3">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white">
                                <svg
                                    aria-hidden="true"
                                    className="h-3.5 w-3.5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M3 21h18" />
                                    <path d="M5 21V7l8-4v18" />
                                    <path d="M19 21V11l-6-4" />
                                </svg>
                                {selectedFacility?.code ?? 'RUANG'}
                            </span>
                            {selectedFacility && (
                                <Link
                                    href={route(
                                        'facilities.show',
                                        selectedFacility.id,
                                    )}
                                    className="text-xs font-semibold text-blue-100 underline-offset-2 transition hover:text-white hover:underline"
                                >
                                    Lihat foto &amp; detail →
                                </Link>
                            )}
                        </div>

                        <div className="mt-6">
                            <label
                                htmlFor="facility_id"
                                className="block text-[11px] font-semibold uppercase tracking-wider text-blue-100"
                            >
                                Ganti Ruangan
                            </label>
                            <div className="relative mt-1.5">
                                <select
                                    id="facility_id"
                                    name="resource_id"
                                    value={data.resource_id}
                                    onChange={(e) =>
                                        handleSelectFacility(e.target.value)
                                    }
                                    className="w-full appearance-none rounded-xl border border-white/25 bg-white/10 py-2.5 pl-3.5 pr-9 text-sm font-semibold text-white transition-colors focus:border-white focus:bg-white/20 focus:outline-none focus:ring-0"
                                >
                                    {facilities.map((facility) => (
                                        <option
                                            key={facility.id}
                                            value={facility.id}
                                            className="text-[#0F172A]"
                                        >
                                            {facility.name} (
                                            {facility.building ?? facility.code}{' '}
                                            · maks {facility.capacity} org)
                                        </option>
                                    ))}
                                </select>
                                <svg
                                    aria-hidden="true"
                                    className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-blue-100"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.2"
                                >
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </div>
                            <InputError
                                message={errors.resource_id}
                                className="mt-1 text-red-200"
                            />
                        </div>
                    </div>

                    {/* Right Info & 4 Spec Cards */}
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-[#1D4ED8] px-3 py-1 text-xs font-semibold text-white">
                            <svg
                                aria-hidden="true"
                                className="h-3.5 w-3.5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                            <span>
                                {selectedFacility?.type ?? 'Ruangan'} ·{' '}
                                {selectedFacility?.code}
                            </span>
                        </span>

                        <h1 className="mt-2.5 text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-[28px]">
                            {selectedFacility?.name}
                        </h1>

                        <p className="mt-1 flex items-center gap-1.5 text-sm font-medium text-[#475569]">
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4 shrink-0 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            <span>
                                {selectedFacility?.building ??
                                    'Gedung Kampus'}
                            </span>
                        </p>

                        {/* 4 Spec Cards */}
                        <div className="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            <div className="flex items-center gap-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]/70 px-3 py-2.5">
                                <span
                                    aria-hidden="true"
                                    className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#334155] shadow-sm"
                                >
                                    <svg
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                </span>
                                <div className="min-w-0">
                                    <p className="text-[11px] font-medium text-[#64748B]">
                                        Kapasitas
                                    </p>
                                    <p className="truncate text-xs font-bold text-[#0F172A]">
                                        {maxCapacity} Orang
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center gap-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]/70 px-3 py-2.5">
                                <span
                                    aria-hidden="true"
                                    className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#334155] shadow-sm"
                                >
                                    <svg
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </span>
                                <div className="min-w-0">
                                    <p className="text-[11px] font-medium text-[#64748B]">
                                        Persetujuan
                                    </p>
                                    <p className="truncate text-xs font-bold text-[#0F172A]">
                                        {rules.requires_approval
                                            ? 'Perlu Approval'
                                            : 'Otomatis'}
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center gap-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]/70 px-3 py-2.5">
                                <span
                                    aria-hidden="true"
                                    className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#334155] shadow-sm"
                                >
                                    <svg
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <circle cx="12" cy="12" r="9" />
                                        <polyline points="12 7 12 12 15 15" />
                                    </svg>
                                </span>
                                <div className="min-w-0">
                                    <p className="text-[11px] font-medium text-[#64748B]">
                                        Buffer
                                    </p>
                                    <p className="truncate text-xs font-bold text-[#0F172A]">
                                        {rules.buffer_minutes ?? 0} Menit
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-center gap-2.5 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC]/70 px-3 py-2.5">
                                <span
                                    aria-hidden="true"
                                    className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-[#334155] shadow-sm"
                                >
                                    <svg
                                        className="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <rect
                                            x="3"
                                            y="4"
                                            width="18"
                                            height="18"
                                            rx="2"
                                        />
                                        <path d="M16 2v4" />
                                        <path d="M8 2v4" />
                                        <path d="M3 10h18" />
                                    </svg>
                                </span>
                                <div className="min-w-0">
                                    <p className="text-[11px] font-medium text-[#64748B]">
                                        Durasi
                                    </p>
                                    <p className="truncate text-xs font-bold text-[#0F172A]">
                                        {formatCompactMinutes(
                                            rules.min_duration_minutes,
                                        )}{' '}
                                        –{' '}
                                        {formatCompactMinutes(
                                            rules.max_duration_minutes,
                                        )}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Main 2-Column Workspace */}
            <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_370px] xl:grid-cols-[minmax(0,1fr)_395px]">
                {/* Left Column: Schedule Grid + Rules */}
                <div className="space-y-5">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-[0_1px_3px_rgba(15,23,42,0.04)] sm:p-5">
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div className="flex items-center gap-2">
                                <svg
                                    aria-hidden="true"
                                    className="h-5 w-5 text-[#1D4ED8]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4" />
                                    <path d="M8 2v4" />
                                    <path d="M3 10h18" />
                                    <path d="m9 16 2 2 4-4" />
                                </svg>
                                <h2 className="text-base font-bold text-[#0F172A]">
                                    Pilih Jadwal Tersedia · WIB
                                </h2>
                            </div>

                            <div className="flex items-center gap-2">
                                <div className="relative">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                dateInputRef.current?.showPicker
                                            ) {
                                                dateInputRef.current.showPicker();
                                            } else {
                                                dateInputRef.current?.focus();
                                            }
                                        }}
                                        className="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] px-2.5 py-1.5 text-xs font-semibold text-[#334155] transition hover:border-[#CBD5E1] hover:bg-slate-100"
                                    >
                                        <svg
                                            aria-hidden="true"
                                            className="h-3.5 w-3.5"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2"
                                        >
                                            <rect
                                                x="3"
                                                y="4"
                                                width="18"
                                                height="18"
                                                rx="2"
                                            />
                                            <path d="M16 2v4" />
                                            <path d="M8 2v4" />
                                            <path d="M3 10h18" />
                                        </svg>
                                        <span>Pilih Tanggal</span>
                                    </button>
                                    <label
                                        htmlFor="service_date"
                                        className="sr-only"
                                    >
                                        Tanggal layanan (WIB)
                                    </label>
                                    <input
                                        ref={dateInputRef}
                                        id="service_date"
                                        name="service_date"
                                        type="date"
                                        value={data.service_date}
                                        onChange={(e) =>
                                            handleSelectDate(e.target.value)
                                        }
                                        className="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                    />
                                </div>

                                <button
                                    type="button"
                                    onClick={availability.refresh}
                                    className="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-50"
                                >
                                    Segarkan
                                </button>
                            </div>
                        </div>

                        <InputError
                            message={errors.service_date}
                            className="mb-3"
                        />

                        <TimeGrid
                            slots={slots}
                            loading={availability.loading}
                            error={availability.error}
                            selectedStart={data.starts_at}
                            selectedEnd={data.ends_at}
                            onSelectSlot={handleSelectSlot}
                            onRetry={availability.refresh}
                            serviceDate={data.service_date}
                            onSelectDate={handleSelectDate}
                            onPrefetchDate={handlePrefetchDate}
                            bufferMinutes={rules.buffer_minutes ?? 15}
                            minDurationMinutes={minDurationMinutes}
                            maxDurationMinutes={
                                rules.max_duration_minutes ?? 240
                            }
                        />

                        <InputError
                            message={errors.starts_at || errors.ends_at}
                            className="mt-2"
                        />

                        {/* Manual time fine-tuning row */}
                        <div className="mt-4 grid gap-3 border-t border-[#E2E8F0] pt-4 sm:grid-cols-2">
                            <div>
                                <label
                                    htmlFor="starts_at"
                                    className="block text-xs font-semibold text-[#475569]"
                                >
                                    Waktu Mulai (WIB)
                                </label>
                                <input
                                    id="starts_at"
                                    name="starts_at"
                                    type="time"
                                    value={data.starts_at}
                                    onChange={(e) =>
                                        setData('starts_at', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-xl border-[#CBD5E1] text-sm font-medium text-[#0F172A] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                />
                            </div>
                            <div>
                                <label
                                    htmlFor="ends_at"
                                    className="block text-xs font-semibold text-[#475569]"
                                >
                                    Waktu Selesai (WIB)
                                </label>
                                <input
                                    id="ends_at"
                                    name="ends_at"
                                    type="time"
                                    value={data.ends_at}
                                    onChange={(e) =>
                                        setData('ends_at', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-xl border-[#CBD5E1] text-sm font-medium text-[#0F172A] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                />
                            </div>
                        </div>
                    </section>

                    {/* Aturan Booking Card */}
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-[0_1px_3px_rgba(15,23,42,0.04)] sm:p-5">
                        <div className="mb-4 flex items-center gap-2">
                            <svg
                                aria-hidden="true"
                                className="h-5 w-5 text-[#1D4ED8]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                            >
                                <circle cx="12" cy="12" r="9" />
                                <polyline points="12 7 12 12 15 15" />
                            </svg>
                            <h2 className="text-base font-bold text-[#0F172A]">
                                Aturan Booking Ruangan
                            </h2>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div className="flex items-start gap-2.5">
                                <svg
                                    aria-hidden="true"
                                    className="mt-0.5 h-4 w-4 shrink-0 text-[#475569]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <circle cx="12" cy="12" r="9" />
                                    <polyline points="12 7 12 12 15 15" />
                                </svg>
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">
                                        Minimal Notice
                                    </p>
                                    <p className="text-sm font-bold text-[#0F172A]">
                                        {rules.min_notice_hours ?? 0} Jam
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-start gap-2.5">
                                <svg
                                    aria-hidden="true"
                                    className="mt-0.5 h-4 w-4 shrink-0 text-[#475569]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4" />
                                    <path d="M8 2v4" />
                                    <path d="M3 10h18" />
                                </svg>
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">
                                        Maks. Reservasi
                                    </p>
                                    <p className="text-sm font-bold text-[#0F172A]">
                                        {rules.max_advance_days ?? 14} Hari ke
                                        Depan
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-start gap-2.5">
                                <svg
                                    aria-hidden="true"
                                    className="mt-0.5 h-4 w-4 shrink-0 text-[#475569]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">
                                        Kuota Mingguan
                                    </p>
                                    <p className="text-sm font-bold text-[#0F172A]">
                                        {rules.weekly_quota ?? 3} Reservasi
                                        Aktif
                                    </p>
                                </div>
                            </div>

                            <div className="flex items-start gap-2.5">
                                <svg
                                    aria-hidden="true"
                                    className="mt-0.5 h-4 w-4 shrink-0 text-[#475569]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                >
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                </svg>
                                <div>
                                    <p className="text-xs font-medium text-[#64748B]">
                                        Pembatalan
                                    </p>
                                    <p className="text-sm font-bold text-[#0F172A]">
                                        Maks. 2 Jam Sebelum
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                {/* Right Column: Sticky Reservation Form Card */}
                <aside className="lg:sticky lg:top-20">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-[0_1px_3px_rgba(15,23,42,0.04)] sm:p-6">
                        <div className="flex items-center gap-2.5">
                            <span
                                aria-hidden="true"
                                className="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#CCFBF1]/80 text-[#0F766E]"
                            >
                                <svg
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <rect
                                        x="3"
                                        y="4"
                                        width="18"
                                        height="18"
                                        rx="2"
                                    />
                                    <path d="M16 2v4" />
                                    <path d="M8 2v4" />
                                    <path d="M3 10h18" />
                                    <path d="m9 16 2 2 4-4" />
                                </svg>
                            </span>
                            <h2 className="text-lg font-bold text-[#0F172A]">
                                Form Reservasi Ruangan
                            </h2>
                        </div>

                        {/* Conflict Error Banner */}
                        {conflictError && (
                            <div
                                role="alert"
                                className="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-[#B91C1C]"
                            >
                                <p className="font-bold">
                                    Slot tidak dapat diproses (konflik
                                    ketersediaan)
                                </p>
                                <p className="mt-1 leading-relaxed">
                                    {conflictError}
                                </p>
                                <button
                                    type="button"
                                    onClick={availability.refresh}
                                    className="mt-2.5 rounded-lg bg-[#B91C1C] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-800"
                                >
                                    Segarkan ketersediaan
                                </button>
                            </div>
                        )}

                        {/* Selected Slot Status Banner */}
                        {hasSelectedTime && isBelowMinDuration ? (
                            <div className="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-200/90 bg-[#FFFBEB] p-3.5">
                                <span
                                    aria-hidden="true"
                                    className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#D97706] text-xs font-bold text-white"
                                >
                                    !
                                </span>
                                <div className="min-w-0 text-xs">
                                    <p className="font-bold leading-snug text-[#0F172A]">
                                        {formattedDate} · {data.starts_at} –{' '}
                                        {data.ends_at} WIB
                                        {durationLabel
                                            ? ` · ${durationLabel}`
                                            : ''}
                                    </p>
                                    <p className="mt-1 font-semibold leading-relaxed text-[#B45309]">
                                        Durasi kurang dari minimal{' '}
                                        {minDurationMinutes} menit — klik blok
                                        biru lain untuk menambah durasi (tiap
                                        blok 30 menit).
                                    </p>
                                </div>
                            </div>
                        ) : hasSelectedTime ? (
                            <div className="mt-4 flex items-start gap-2.5 rounded-xl border border-emerald-200/90 bg-[#ECFDF5] p-3.5">
                                <span
                                    aria-hidden="true"
                                    className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#10B981] text-white"
                                >
                                    <svg
                                        className="h-3 w-3"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="3"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <polyline points="20 6 9 17 4 12" />
                                    </svg>
                                </span>
                                <div className="min-w-0 text-xs">
                                    <p className="font-bold leading-snug text-[#0F172A]">
                                        {formattedDate} · {data.starts_at} –{' '}
                                        {data.ends_at} WIB
                                        {durationLabel
                                            ? ` · ${durationLabel}`
                                            : ''}
                                    </p>
                                    <p className="mt-1 flex items-center gap-1.5 font-semibold text-[#15803D]">
                                        <span className="h-2 w-2 rounded-full bg-[#10B981]" />
                                        Slot tersedia, tidak bentrok
                                    </p>
                                </div>
                            </div>
                        ) : (
                            <div className="mt-4 rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-3.5 text-xs text-[#475569]">
                                <p className="font-semibold text-[#0F172A]">
                                    Belum ada jadwal dipilih
                                </p>
                                <p className="mt-0.5">
                                    Klik blok 30 menit pada grid jadwal untuk
                                    menentukan waktu reservasi. Klik blok biru
                                    yang sama lagi untuk membatalkan &
                                    memperpendek durasi — minimal booking{' '}
                                    {minDurationMinutes} menit (1 blok).
                                </p>
                            </div>
                        )}

                        {/* Form Fields */}
                        <div className="mt-5 space-y-4">
                            {/* Jumlah Peserta Stepper */}
                            <div>
                                <label
                                    htmlFor="participant_count"
                                    className="flex items-center gap-1.5 text-xs font-bold text-[#0F172A]"
                                >
                                    <svg
                                        aria-hidden="true"
                                        className="h-3.5 w-3.5 text-[#475569]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                    <span>
                                        Jumlah Peserta{' '}
                                        <span className="text-[#DC2626]">*</span>
                                    </span>
                                </label>
                                <div className="mt-1.5 flex items-center justify-between rounded-xl border border-[#CBD5E1] bg-white px-2.5 py-1.5">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            handleParticipantsChange(
                                                Number(data.participant_count) -
                                                    1,
                                            )
                                        }
                                        disabled={
                                            Number(data.participant_count) <=
                                            minParticipants
                                        }
                                        aria-label="Kurangi jumlah peserta"
                                        className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#F1F5F9] text-base font-bold text-[#334155] transition hover:bg-[#E2E8F0] disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        −
                                    </button>
                                    <input
                                        id="participant_count"
                                        name="participant_count"
                                        type="number"
                                        min={minParticipants}
                                        max={maxCapacity}
                                        value={data.participant_count}
                                        onChange={(e) =>
                                            handleParticipantsChange(
                                                e.target.value,
                                            )
                                        }
                                        className="w-20 border-0 bg-transparent text-center text-sm font-bold text-[#0F172A] focus:outline-none focus:ring-0"
                                    />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            handleParticipantsChange(
                                                Number(data.participant_count) +
                                                    1,
                                            )
                                        }
                                        disabled={
                                            Number(data.participant_count) >=
                                            maxCapacity
                                        }
                                        aria-label="Tambah jumlah peserta"
                                        className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#F1F5F9] text-base font-bold text-[#334155] transition hover:bg-[#E2E8F0] disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        +
                                    </button>
                                </div>
                                <p className="mt-1 text-[11px] font-medium text-[#64748B]">
                                    Minimal {minParticipants} orang (20% dari
                                    kapasitas) · Maks. {maxCapacity} orang
                                </p>
                                {isBelowMinimum && (
                                    <p className="mt-1 text-[11px] font-semibold text-[#DC2626]">
                                        Jumlah peserta kurang dari minimal{' '}
                                        {minParticipants} orang.
                                    </p>
                                )}
                                <InputError
                                    message={errors.participant_count}
                                    className="mt-1"
                                />
                            </div>

                            {/* Tujuan / Nama Kegiatan */}
                            <div>
                                <label
                                    htmlFor="purpose"
                                    className="flex items-center gap-1.5 text-xs font-bold text-[#0F172A]"
                                >
                                    <svg
                                        aria-hidden="true"
                                        className="h-3.5 w-3.5 text-[#475569]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                        <rect
                                            x="8"
                                            y="2"
                                            width="8"
                                            height="4"
                                            rx="1"
                                        />
                                    </svg>
                                    <span>
                                        Tujuan / Nama Kegiatan{' '}
                                        <span className="text-[#DC2626]">*</span>
                                    </span>
                                </label>
                                <input
                                    id="purpose"
                                    name="purpose"
                                    type="text"
                                    placeholder="Contoh: Presentasi Proyek Pemrograman Web"
                                    value={data.purpose}
                                    onChange={(e) =>
                                        setData('purpose', e.target.value)
                                    }
                                    className="mt-1.5 block w-full rounded-xl border-[#CBD5E1] px-3.5 py-2.5 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                />
                                <InputError
                                    message={errors.purpose}
                                    className="mt-1"
                                />
                            </div>

                            {/* Nomor Kontak (WhatsApp) */}
                            <div>
                                <label
                                    htmlFor="contact_phone"
                                    className="flex items-center gap-1.5 text-xs font-bold text-[#0F172A]"
                                >
                                    <svg
                                        aria-hidden="true"
                                        className="h-3.5 w-3.5 text-[#475569]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                    >
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                    </svg>
                                    <span>
                                        Nomor Kontak (WhatsApp){' '}
                                        <span className="text-[#DC2626]">*</span>
                                    </span>
                                </label>
                                <input
                                    id="contact_phone"
                                    name="contact_phone"
                                    type="tel"
                                    placeholder="0812 3456 7890"
                                    value={data.contact_phone}
                                    onChange={(e) =>
                                        setData('contact_phone', e.target.value)
                                    }
                                    className="mt-1.5 block w-full rounded-xl border-[#CBD5E1] px-3.5 py-2.5 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                />
                                <InputError
                                    message={errors.contact_phone}
                                    className="mt-1"
                                />
                            </div>

                            {/* Dokumen Pendukung */}
                            <AttachmentUploadField
                                file={data.attachment}
                                required={Boolean(
                                    selectedFacility?.rules
                                        ?.requires_attachment,
                                )}
                                error={errors.attachment}
                                disabled={processing}
                                onChangeFile={(nextFile) => {
                                    setData('attachment', nextFile);
                                    clearErrors('attachment');
                                }}
                            />
                        </div>

                        {/* Approval Notice Box */}
                        {rules.requires_approval ? (
                            <div className="mt-5 flex items-start gap-2.5 rounded-xl border border-amber-200/80 bg-[#FFFBEB] p-3.5 text-xs leading-relaxed text-[#78350F]">
                                <span
                                    aria-hidden="true"
                                    className="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#D97706] text-[10px] font-bold text-white"
                                >
                                    !
                                </span>
                                <p>
                                    Reservasi ruangan memerlukan persetujuan
                                    Manager. Slot ditahan sementara selama 24
                                    jam.
                                </p>
                            </div>
                        ) : (
                            <div className="mt-5 flex items-start gap-2.5 rounded-xl border border-[#CCFBF1] bg-[#F0FDFA] p-3.5 text-xs leading-relaxed text-[#134E4A]">
                                <span
                                    aria-hidden="true"
                                    className="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#0F766E] text-[10px] font-bold text-white"
                                >
                                    i
                                </span>
                                <p>
                                    Reservasi ruangan ini disetujui otomatis
                                    tanpa perlu menunggu persetujuan Manager.
                                </p>
                            </div>
                        )}

                        {/* Primary CTA Button */}
                        <button
                            type="submit"
                            disabled={
                                processing ||
                                !hasSelectedTime ||
                                isBelowMinimum ||
                                isBelowMinDuration
                            }
                            className="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#1D4ED8] px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#1E40AF] focus:outline-none focus:ring-2 focus:ring-[#1D4ED8] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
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
                                <line x1="22" y1="2" x2="11" y2="13" />
                                <polygon points="22 2 15 22 11 13 2 9 22 2" />
                            </svg>
                            <span>
                                {processing
                                    ? 'Memproses reservasi…'
                                    : rules.requires_approval
                                      ? 'Ajukan Reservasi Ruangan'
                                      : 'Konfirmasi Reservasi Ruangan'}
                            </span>
                        </button>
                    </section>
                </aside>
            </div>
        </form>
    );
}
