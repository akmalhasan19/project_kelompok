import SlotPicker from '@/Components/Booking/SlotPicker';
import TablePicker from '@/Components/Booking/TablePicker';
import InputError from '@/Components/InputError';
import NoShowCooldownBanner from '@/Components/Booking/NoShowCooldownBanner';
import useAvailability from '@/Hooks/useAvailability';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef } from 'react';

const ID_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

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

export default function CreateCanteen({
    canteens = [],
    selectedCanteenId = null,
    initialDate = '',
    initialParticipants = 2,
    initialSlotCount = 1,
    initialAvailability = null,
    initialTimeSlotId = null,
    initialTableId = null,
    defaultContact = { name: '', phone: '' },
    noShowStatus = null,
}) {
    const initialCanteen =
        canteens.find((item) => Number(item.id) === Number(selectedCanteenId)) ??
        canteens[0] ??
        null;

    const firstInitialAvailableSlot =
        initialAvailability?.slots?.find((slot) => slot.available) ?? null;

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        resource_type: 'table_slot',
        canteen_id: initialCanteen?.id ?? '',
        resource_id: initialTableId ?? '',
        time_slot_id:
            initialTimeSlotId ?? firstInitialAvailableSlot?.time_slot_id ?? '',
        service_date: initialDate,
        participant_count: initialParticipants,
        slot_count: initialSlotCount,
        purpose: '',
        contact_name: defaultContact.name ?? '',
        contact_phone: defaultContact.phone ?? '',
    });

    const dateInputRef = useRef(null);

    const selectedCanteen = useMemo(
        () =>
            canteens.find(
                (item) => Number(item.id) === Number(data.canteen_id),
            ) ?? null,
        [canteens, data.canteen_id],
    );

    const availability = useAvailability({
        resourceType: 'canteen',
        resourceId: data.canteen_id,
        date: data.service_date,
        participants: data.participant_count || 1,
        slotCount: data.slot_count || 1,
        initialData: initialAvailability,
    });

    const slots = availability.data?.slots ?? [];

    // Automatically select the first available slot when slots load and no valid slot is active
    useEffect(() => {
        if (slots.length === 0) {
            return;
        }
        const currentSlot = slots.find(
            (slot) =>
                Number(slot.time_slot_id) === Number(data.time_slot_id),
        );
        // Jangan timpa meja terpilih (termasuk prefill initialTableId) selama
        // meja tersebut masih tersedia pada slot yang sedang aktif.
        if (currentSlot?.available && data.resource_id) {
            const tableStillAvailable = (
                currentSlot.tables ?? []
            ).some(
                (table) =>
                    Number(table.id) === Number(data.resource_id) &&
                    table.available,
            );
            if (tableStillAvailable) {
                return;
            }
        }
        const currentStillAvailable = Boolean(currentSlot?.available);
        if (!currentStillAvailable) {
            const firstAvailable = slots.find((slot) => slot.available);
            if (firstAvailable) {
                setData((prev) => ({
                    ...prev,
                    time_slot_id: firstAvailable.time_slot_id,
                    resource_id: '',
                }));
            }
        }
    }, [slots, data.time_slot_id]);

    const selectedSlot = useMemo(
        () =>
            slots.find(
                (slot) => Number(slot.time_slot_id) === Number(data.time_slot_id),
            ) ?? null,
        [slots, data.time_slot_id],
    );

    const tablesForSlot = selectedSlot?.tables ?? [];

    const selectedTable = useMemo(
        () =>
            tablesForSlot.find(
                (table) => Number(table.id) === Number(data.resource_id),
            ) ?? null,
        [tablesForSlot, data.resource_id],
    );

    const maxSeats = selectedCanteen?.max_seats || 20;
    const graceMinutes = selectedCanteen?.no_show_grace_minutes ?? 15;
    const formattedDate = useMemo(
        () => formatIndonesianDate(data.service_date),
        [data.service_date],
    );

    const handleCanteenChange = (canteenId) => {
        setData((prev) => ({
            ...prev,
            canteen_id: Number(canteenId),
            time_slot_id: '',
            resource_id: '',
        }));
        clearErrors('booking', 'resource_id', 'time_slot_id');
    };

    const handleDateChange = (nextDate) => {
        setData((prev) => ({
            ...prev,
            service_date: nextDate,
            time_slot_id: '',
            resource_id: '',
        }));
        clearErrors('booking', 'service_date', 'time_slot_id', 'resource_id');
    };

    const handleParticipantsChange = (nextCount) => {
        const parsed = Math.min(maxSeats, Math.max(1, Number(nextCount) || 1));
        setData((prev) => ({
            ...prev,
            participant_count: parsed,
            resource_id: '',
        }));
        clearErrors('booking', 'participant_count', 'resource_id');
    };

    const handleSlotCountChange = (nextCount) => {
        const parsed = Math.min(4, Math.max(1, Number(nextCount) || 1));

        setData((prev) => ({
            ...prev,
            slot_count: parsed,
            resource_id: '',
        }));
        clearErrors('booking', 'resource_id', 'slot_count');
    };

    const handleSelectSlot = useCallback(
        (slot) => {
            setData((prev) => ({
                ...prev,
                time_slot_id: slot.time_slot_id,
                resource_id: '',
            }));
            clearErrors('booking', 'time_slot_id', 'resource_id');
        },
        [setData, clearErrors],
    );

    const handleSelectTable = useCallback(
        (table) => {
            setData('resource_id', table.id);
            clearErrors('booking', 'resource_id');
        },
        [setData, clearErrors],
    );

    const handleSubmit = (event) => {
        event.preventDefault();

        if (processing) {
            return;
        }

        post(route('bookings.store'), {
            preserveScroll: true,
            onError: (serverErrors) => {
                if (
                    serverErrors.booking ||
                    serverErrors.time_slot_id ||
                    serverErrors.resource_id
                ) {
                    availability.refresh();
                }
            },
        });
    };

    const canSubmit =
        Boolean(data.time_slot_id) &&
        Boolean(data.resource_id) &&
        Boolean(data.service_date) &&
        !processing;

    return (
        <>
            <Head title="Booking Meja Kantin" />

            {/* Breadcrumb */}
            <nav
                aria-label="Breadcrumb"
                className="mb-2 flex items-center gap-1.5 text-xs font-medium text-[#64748B]"
            >
                <Link
                    href="/"
                    aria-label="Beranda"
                    className="inline-flex items-center text-[#64748B] transition hover:text-[#0F172A]"
                >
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
                        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z" />
                    </svg>
                </Link>
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 text-[#94A3B8]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <Link
                    href={route('canteens.index')}
                    className="transition hover:text-[#0F766E]"
                >
                    Katalog Kantin
                </Link>
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 text-[#94A3B8]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <span className="font-semibold text-[#0F172A]">
                    Booking Meja Kantin
                </span>
            </nav>

            {/* Title & Auto-Approve Pill */}
            <div className="mb-5 flex flex-wrap items-center gap-3">
                <h1 className="text-2xl font-extrabold tracking-tight text-[#0F172A] sm:text-[28px]">
                    Booking Meja Kantin
                </h1>
                <span className="inline-flex items-center gap-1.5 rounded-full border border-[#99F6E4]/80 bg-[#CCFBF1]/70 px-3 py-1 text-xs font-semibold text-[#0F766E]">
                    <svg
                        aria-hidden="true"
                        className="h-3.5 w-3.5 text-[#0284C7]"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                    >
                        <path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z" />
                    </svg>
                    <span>Auto-Approve · Konfirmasi Instan</span>
                </span>
            </div>

            <NoShowCooldownBanner
                noShowStatus={noShowStatus}
                className="mb-5"
            />

            {canteens.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#CBD5E1] bg-white p-10 text-center">
                    <p className="text-base font-bold text-[#0F172A]">
                        Belum ada kantin aktif untuk dibooking
                    </p>
                    <p className="mt-1 text-sm text-[#64748B]">
                        Silakan kembali lagi setelah admin mengaktifkan kantin.
                    </p>
                    <Link
                        href={route('canteens.index')}
                        className="mt-4 inline-flex items-center rounded-xl bg-[#0F766E] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#115E59]"
                    >
                        Kembali ke katalog kantin
                    </Link>
                </div>
            ) : (
                <form onSubmit={handleSubmit} className="space-y-4">
                    {errors.booking && (
                        <div
                            role="alert"
                            className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-[#B91C1C]"
                        >
                            <div>
                                <p className="font-semibold">
                                    Meja atau slot tidak lagi tersedia
                                </p>
                                <p className="mt-0.5 text-xs">
                                    {errors.booking}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={availability.refresh}
                                className="rounded-lg bg-[#B91C1C] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-800"
                            >
                                Segarkan ketersediaan meja
                            </button>
                        </div>
                    )}

                    {/* Top Control Filter Bar */}
                    <div className="grid gap-3 md:grid-cols-[1.25fr_1fr_auto_auto]">
                        {/* Canteen Selector */}
                        <div className="relative flex items-center rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2.5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition focus-within:border-[#0F766E] focus-within:ring-2 focus-within:ring-[#0F766E]/20">
                            <svg
                                aria-hidden="true"
                                className="mr-2.5 h-4 w-4 shrink-0 text-[#334155]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                <path d="M7 2v20" />
                                <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                            </svg>
                            <label htmlFor="canteen_id" className="sr-only">
                                Pilih Kantin
                            </label>
                            <select
                                id="canteen_id"
                                value={data.canteen_id}
                                onChange={(e) =>
                                    handleCanteenChange(e.target.value)
                                }
                                className="w-full appearance-none border-0 bg-transparent py-0.5 pl-0 pr-7 text-sm font-semibold text-[#0F172A] focus:outline-none focus:ring-0"
                            >
                                {canteens.map((canteen) => (
                                    <option key={canteen.id} value={canteen.id}>
                                        {canteen.name} · {canteen.open_time}–
                                        {canteen.close_time}
                                    </option>
                                ))}
                            </select>
                            <svg
                                aria-hidden="true"
                                className="pointer-events-none absolute right-3.5 h-4 w-4 text-[#64748B]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M6 9l6 6 6-6" />
                            </svg>
                        </div>

                        {/* Date Picker */}
                        <div>
                            <div
                                onClick={() => {
                                    if (dateInputRef.current?.showPicker) {
                                        dateInputRef.current.showPicker();
                                    } else {
                                        dateInputRef.current?.focus();
                                    }
                                }}
                                className="relative flex cursor-pointer items-center justify-between rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2.5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition focus-within:border-[#0F766E] focus-within:ring-2 focus-within:ring-[#0F766E]/20 hover:border-[#CBD5E1]"
                            >
                                <div className="flex items-center gap-2.5">
                                    <svg
                                        aria-hidden="true"
                                        className="h-4 w-4 shrink-0 text-[#334155]"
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
                                    </svg>
                                    <span className="text-sm font-semibold text-[#0F172A]">
                                        {formattedDate}
                                    </span>
                                </div>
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
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                                <label
                                    htmlFor="canteen_service_date"
                                    className="sr-only"
                                >
                                    Tanggal (WIB)
                                </label>
                                <input
                                    ref={dateInputRef}
                                    id="canteen_service_date"
                                    type="date"
                                    value={data.service_date}
                                    onChange={(e) =>
                                        handleDateChange(e.target.value)
                                    }
                                    className="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                />
                            </div>
                            <InputError
                                message={errors.service_date}
                                className="mt-1"
                            />
                        </div>

                        {/* Participant Count Stepper */}
                        <div>
                            <div className="flex items-center justify-between gap-4 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                                <div className="flex items-center gap-2 text-sm font-medium text-[#334155]">
                                    <svg
                                        aria-hidden="true"
                                        className="h-4 w-4 text-[#334155]"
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
                                    <span className="whitespace-nowrap">
                                        Jumlah Orang:
                                    </span>
                                </div>

                                <div className="flex items-center gap-3">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            handleParticipantsChange(
                                                Number(data.participant_count) -
                                                    1,
                                            )
                                        }
                                        disabled={
                                            Number(data.participant_count) <= 1
                                        }
                                        aria-label="Kurangi jumlah orang"
                                        className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#F1F5F9] text-base font-bold text-[#334155] transition hover:bg-[#E2E8F0] disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        −
                                    </button>
                                    <span
                                        id="canteen_participants"
                                        aria-live="polite"
                                        className="min-w-[20px] text-center text-sm font-bold text-[#0F172A]"
                                    >
                                        {data.participant_count}
                                    </span>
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
                                            maxSeats
                                        }
                                        aria-label="Tambah jumlah orang"
                                        className="inline-flex h-8 w-8 items-center justify-center rounded-full bg-[#F1F5F9] text-base font-bold text-[#334155] transition hover:bg-[#E2E8F0] disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        +
                                    </button>
                                </div>
                            </div>
                            <InputError
                                message={errors.participant_count}
                                className="mt-1"
                            />
                        </div>

                        {/* Duration Selector */}
                        <div>
                            <label
                                htmlFor="canteen_slot_count"
                                className="sr-only"
                            >
                                Durasi pemesanan
                            </label>
                            <div className="relative flex items-center rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2.5 shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition focus-within:border-[#0F766E] focus-within:ring-2 focus-within:ring-[#0F766E]/20">
                                <svg
                                    aria-hidden="true"
                                    className="mr-2.5 h-4 w-4 shrink-0 text-[#334155]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <circle cx="12" cy="12" r="9" />
                                    <polyline points="12 7 12 12 15 15" />
                                </svg>
                                <select
                                    id="canteen_slot_count"
                                    value={data.slot_count}
                                    onChange={(event) =>
                                        handleSlotCountChange(
                                            Number(event.target.value),
                                        )
                                    }
                                    className="min-w-[106px] flex-1 appearance-none bg-transparent pr-6 text-sm font-semibold text-[#0F172A] focus:outline-none"
                                >
                                    <option value={1}>30 menit</option>
                                    <option value={2}>60 menit</option>
                                    <option value={3}>90 menit</option>
                                    <option value={4}>120 menit</option>
                                </select>
                                <svg
                                    aria-hidden="true"
                                    className="pointer-events-none absolute right-3.5 h-4 w-4 text-[#64748B]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M6 9l6 6 6-6" />
                                </svg>
                            </div>
                            <InputError
                                message={errors.slot_count}
                                className="mt-1"
                            />
                        </div>
                    </div>

                    {/* Horizontal Slot Carousel */}
                    <div>
                        <SlotPicker
                            slots={slots}
                            loading={availability.loading}
                            error={availability.error}
                            selectedSlotId={data.time_slot_id}
                            onSelectSlot={handleSelectSlot}
                            onRetry={availability.refresh}
                        />
                        <InputError
                            message={errors.time_slot_id}
                            className="mt-1.5"
                        />
                    </div>

                    {/* Main 2-Column Workspace: Floor Plan + Reservation Summary */}
                    <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px] xl:grid-cols-[minmax(0,1fr)_385px]">
                        <div>
                            <TablePicker
                                tables={tablesForSlot}
                                participants={data.participant_count}
                                selectedTableId={data.resource_id}
                                onSelectTable={handleSelectTable}
                            />
                            <InputError
                                message={errors.resource_id}
                                className="mt-2"
                            />
                        </div>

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
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                            <polyline points="14 2 14 8 20 8" />
                                            <line x1="8" y1="13" x2="16" y2="13" />
                                            <line x1="8" y1="17" x2="13" y2="17" />
                                        </svg>
                                    </span>
                                    <h2 className="text-lg font-bold text-[#0F172A]">
                                        Ringkasan Reservasi
                                    </h2>
                                </div>

                                <dl className="mt-5 space-y-3.5 text-sm">
                                    <div className="flex items-start justify-between gap-3">
                                        <dt className="flex items-center gap-2 text-[#475569]">
                                            <svg
                                                aria-hidden="true"
                                                className="h-4 w-4 shrink-0 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.9"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                                                <path d="M7 2v20" />
                                                <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7" />
                                            </svg>
                                            <span>Kantin</span>
                                        </dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {selectedCanteen?.name ?? '—'}
                                        </dd>
                                    </div>

                                    <div className="flex items-start justify-between gap-3">
                                        <dt className="flex items-center gap-2 text-[#475569]">
                                            <svg
                                                aria-hidden="true"
                                                className="h-4 w-4 shrink-0 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.9"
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
                                            </svg>
                                            <span>Tanggal</span>
                                        </dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {formattedDate}
                                        </dd>
                                    </div>

                                    <div className="flex items-center justify-between gap-3">
                                        <dt className="flex items-center gap-2 text-[#475569]">
                                            <svg
                                                aria-hidden="true"
                                                className="h-4 w-4 shrink-0 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.9"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <circle cx="12" cy="12" r="9" />
                                                <polyline points="12 7 12 12 15 15" />
                                            </svg>
                                            <span>Waktu</span>
                                        </dt>
                                        <dd className="text-right">
                                            {selectedSlot ? (
                                                <span className="inline-flex flex-col items-end gap-0.5">
                                                    <span className="inline-flex rounded-full bg-[#CCFBF1]/80 px-2.5 py-0.5 text-xs font-bold text-[#0F766E]">
                                                        {selectedSlot.local_start}–
                                                        {selectedSlot.local_end} WIB
                                                    </span>
                                                    <span className="text-[11px] font-medium text-[#64748B]">
                                                        {selectedSlot.duration_minutes ??
                                                            Number(data.slot_count) * 30}{' '}
                                                        menit · {data.slot_count} slot
                                                    </span>
                                                </span>
                                            ) : (
                                                <span className="font-medium text-[#94A3B8]">
                                                    Belum dipilih
                                                </span>
                                            )}
                                        </dd>
                                    </div>

                                    <div className="flex items-start justify-between gap-3">
                                        <dt className="flex items-center gap-2 text-[#475569]">
                                            <svg
                                                aria-hidden="true"
                                                className="h-4 w-4 shrink-0 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.9"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <path d="M4 10h16" />
                                                <path d="M6 10v8" />
                                                <path d="M18 10v8" />
                                                <path d="M3 10l2-4h14l2 4" />
                                            </svg>
                                            <span>Meja Terpilih</span>
                                        </dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {selectedTable ? (
                                                <>
                                                    Meja {selectedTable.code}
                                                    {selectedTable.zone
                                                        ? ` · Zona ${selectedTable.zone}`
                                                        : ''}
                                                    <span className="block text-xs font-medium text-[#475569]">
                                                        {
                                                            selectedTable.seat_count
                                                        }{' '}
                                                        Kursi
                                                    </span>
                                                </>
                                            ) : (
                                                <span className="font-medium text-[#94A3B8]">
                                                    Klik meja di denah
                                                </span>
                                            )}
                                        </dd>
                                    </div>

                                    <div className="flex items-center justify-between gap-3">
                                        <dt className="flex items-center gap-2 text-[#475569]">
                                            <svg
                                                aria-hidden="true"
                                                className="h-4 w-4 shrink-0 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="1.9"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                                <circle cx="9" cy="7" r="4" />
                                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                            </svg>
                                            <span>Jumlah Orang</span>
                                        </dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {data.participant_count} orang
                                        </dd>
                                    </div>
                                </dl>

                                <div className="mt-5 space-y-4 border-t border-[#E2E8F0] pt-5">
                                    <div>
                                        <label
                                            htmlFor="canteen_contact_phone"
                                            className="flex items-center gap-2 text-xs font-bold text-[#0F172A]"
                                        >
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                                            </svg>
                                            <span>Nomor Kontak</span>
                                        </label>
                                        <input
                                            id="canteen_contact_phone"
                                            type="tel"
                                            placeholder="Contoh: 0812 3456 7890"
                                            value={data.contact_phone}
                                            onChange={(e) =>
                                                setData(
                                                    'contact_phone',
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1.5 block w-full rounded-xl border-[#CBD5E1] px-3.5 py-2.5 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#0F766E] focus:ring-[#0F766E]"
                                        />
                                        <InputError
                                            message={errors.contact_phone}
                                            className="mt-1"
                                        />
                                    </div>

                                    <div>
                                        <label
                                            htmlFor="canteen_purpose"
                                            className="flex items-center gap-2 text-xs font-bold text-[#0F172A]"
                                        >
                                            <svg
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5 text-[#475569]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <path d="M12 20h9" />
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
                                            </svg>
                                            <span>
                                                Catatan Singkat (opsional)
                                            </span>
                                        </label>
                                        <input
                                            id="canteen_purpose"
                                            type="text"
                                            placeholder="Misalnya: dekat jendela"
                                            value={data.purpose}
                                            onChange={(e) =>
                                                setData(
                                                    'purpose',
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1.5 block w-full rounded-xl border-[#CBD5E1] px-3.5 py-2.5 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#0F766E] focus:ring-[#0F766E]"
                                        />
                                        <InputError
                                            message={errors.purpose}
                                            className="mt-1"
                                        />
                                    </div>
                                </div>

                                <button
                                    type="submit"
                                    disabled={!canSubmit}
                                    className="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0F766E] px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#115E59] focus:outline-none focus:ring-2 focus:ring-[#0F766E] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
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
                                        <path d="M9 16l2 2 4-4" />
                                    </svg>
                                    <span>
                                        {processing
                                            ? 'Mengonfirmasi booking…'
                                            : 'Konfirmasi Booking Kantin'}
                                    </span>
                                </button>

                                <div className="mt-4 flex items-start gap-2.5 rounded-xl border border-[#CCFBF1] bg-[#F0FDFA] p-3.5 text-xs leading-relaxed text-[#334155]">
                                    <span
                                        aria-hidden="true"
                                        className="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#0F766E] text-[10px] font-bold text-white"
                                    >
                                        i
                                    </span>
                                    <p>
                                        <strong className="font-semibold text-[#0F766E]">
                                            Auto-approve langsung aktif.
                                        </strong>{' '}
                                        Check-in dibuka 30 menit sebelum slot;
                                        meja otomatis dilepas jika telat &gt;
                                        {graceMinutes} menit (No-Show).
                                    </p>
                                </div>
                            </section>
                        </aside>
                    </div>
                </form>
            )}
        </>
    );
}

CreateCanteen.layout = renderAppLayout;
