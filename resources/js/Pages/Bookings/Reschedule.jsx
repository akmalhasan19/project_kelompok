import AttachmentUploadField from '@/Components/Booking/AttachmentUploadField';
import TimeGrid from '@/Components/Booking/TimeGrid';
import InputError from '@/Components/InputError';
import useAvailability, { prefetchAvailability } from '@/Hooks/useAvailability';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useCallback, useMemo, useRef } from 'react';

const ID_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

function formatIndonesianDate(isoDate) {
    if (!isoDate) {
        return '—';
    }
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return isoDate;
    }
    const [year, month, day] = parts;
    return ID_DATE_FORMATTER.format(new Date(year, month - 1, day));
}

export default function Reschedule({ reservation, facilityRules = null }) {
    const dateInputRef = useRef(null);
    const rules = facilityRules ?? {};
    const maxCapacity = Number(reservation.capacity) || 1;
    const minParticipants = rules.min_participants ?? 1;

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        service_date: reservation.service_date ?? '',
        starts_at: reservation.starts_at ?? '',
        ends_at: reservation.ends_at ?? '',
        participant_count: reservation.participant_count ?? minParticipants,
        purpose: reservation.purpose ?? '',
        contact_name: reservation.contact_name ?? '',
        contact_phone: reservation.contact_phone ?? '',
        attachment: null,
        remove_attachment: false,
    });

    useFocusFirstError(errors);

    // Tanpa initialData: grid selalu diambil client dengan ignoreReservationId
    // agar slot lama milik sendiri tampil tersedia (pengecualian-diri).
    const availability = useAvailability({
        resourceType: 'interval',
        resourceId: reservation.facility_id,
        date: data.service_date,
        participants: data.participant_count || 1,
        ignoreReservationId: reservation.id,
    });

    const slots = availability.data?.slots ?? [];
    const conflictError = errors.booking;
    const hasSelectedTime = Boolean(data.starts_at && data.ends_at);
    const isBelowMinimum = Number(data.participant_count) < minParticipants;
    const minDurationMinutes = rules.min_duration_minutes ?? 30;
    const formattedDate = useMemo(
        () => formatIndonesianDate(data.service_date),
        [data.service_date],
    );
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
                resourceId: reservation.facility_id,
                date: targetDate,
                participants: data.participant_count || 1,
                ignoreReservationId: reservation.id,
            });
        },
        [reservation.facility_id, reservation.id, data.participant_count],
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

        post(route('bookings.reschedule.store', reservation.id), {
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

    const inputClass =
        'mt-1.5 block w-full rounded-xl border-[#CBD5E1] px-3.5 py-2.5 text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:border-[#1D4ED8] focus:ring-[#1D4ED8]';

    return (
        <>
            <Head title={`Ubah Jadwal ${reservation.code}`} />

            <nav
                aria-label="Breadcrumb"
                className="mb-4 flex flex-wrap items-center gap-1.5 text-xs font-medium text-[#64748B]"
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
                    >
                        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z" />
                    </svg>
                </Link>
                <span aria-hidden="true" className="text-slate-300">
                    ›
                </span>
                <Link
                    href={route('bookings.index')}
                    className="transition hover:text-[#0F172A]"
                >
                    Booking Saya
                </Link>
                <span aria-hidden="true" className="text-slate-300">
                    ›
                </span>
                <Link
                    href={route('bookings.show', reservation.id)}
                    className="transition hover:text-[#0F172A]"
                >
                    {reservation.code}
                </Link>
                <span aria-hidden="true" className="text-slate-300">
                    ›
                </span>
                <span className="font-semibold text-[#0F172A]">
                    Ubah Jadwal
                </span>
            </nav>

            <h1 className="text-2xl font-bold tracking-tight text-[#0F172A]">
                Ubah Jadwal Reservasi
            </h1>

            <div
                role="alert"
                className="mt-4 rounded-xl border border-amber-200/90 bg-[#FFFBEB] p-3.5 text-xs leading-relaxed text-[#78350F]"
            >
                <p className="font-bold text-[#92400E]">
                    Jadwal lama akan digantikan
                </p>
                <p className="mt-1">
                    Reservasi <strong>{reservation.code}</strong> di{' '}
                    <strong>{reservation.facility_name}</strong> —{' '}
                    {formatIndonesianDate(reservation.service_date)},{' '}
                    {reservation.starts_at} – {reservation.ends_at} WIB akan
                    digantikan jadwal baru di bawah ini. Fasilitas tidak dapat
                    diubah; untuk pindah ruangan silakan batalkan reservasi
                    ini lalu buat yang baru.
                </p>
            </div>

            <form onSubmit={handleSubmit} className="mt-5 space-y-5">
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p className="text-xs font-medium text-[#64748B]">
                                Fasilitas (terkunci)
                            </p>
                            <p className="mt-0.5 text-base font-bold text-[#0F172A]">
                                {reservation.facility_name}
                                {reservation.facility_code
                                    ? ` · ${reservation.facility_code}`
                                    : ''}
                            </p>
                            <p className="mt-0.5 text-xs text-[#64748B]">
                                Kapasitas maks {maxCapacity} orang · Minimal{' '}
                                {minParticipants} orang
                            </p>
                        </div>

                        <div className="flex items-center gap-2">
                            <div className="relative">
                                <span className="inline-flex items-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A]">
                                    <svg
                                        aria-hidden="true"
                                        className="h-4 w-4 text-[#64748B]"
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
                                        <path d="M16 2v4M8 2v4M3 10h18" />
                                    </svg>
                                    {formattedDate}
                                </span>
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

                    <InputError message={errors.service_date} className="mb-3" />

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
                        maxDurationMinutes={rules.max_duration_minutes ?? 240}
                    />

                    <InputError
                        message={errors.starts_at || errors.ends_at}
                        className="mt-2"
                    />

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
                                className={inputClass}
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
                                className={inputClass}
                            />
                        </div>
                    </div>

                    {hasSelectedTime && (
                        <p className="mt-3 text-xs font-semibold text-[#0F172A]">
                            Terpilih: {formattedDate} · {data.starts_at} –{' '}
                            {data.ends_at} WIB
                            {isBelowMinDuration
                                ? ` · durasi kurang dari minimal ${minDurationMinutes} menit`
                                : ''}
                        </p>
                    )}
                </section>

                {/* Conflict Error Banner */}
                {conflictError && (
                    <div
                        role="alert"
                        className="rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-[#B91C1C]"
                    >
                        <p className="font-bold">
                            Jadwal tidak dapat diproses (konflik ketersediaan)
                        </p>
                        <p className="mt-1 leading-relaxed">{conflictError}</p>
                        <button
                            type="button"
                            onClick={availability.refresh}
                            className="mt-2.5 rounded-lg bg-[#B91C1C] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-800"
                        >
                            Segarkan ketersediaan
                        </button>
                    </div>
                )}

                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:p-5">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Detail Kegiatan
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="participant_count"
                                className="block text-xs font-bold text-[#0F172A]"
                            >
                                Jumlah Peserta{' '}
                                <span className="text-[#DC2626]">*</span>
                            </label>
                            <div className="mt-1.5 flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() =>
                                        handleParticipantsChange(
                                            Number(data.participant_count) - 1,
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
                                        handleParticipantsChange(e.target.value)
                                    }
                                    className="w-20 border-0 bg-transparent text-center text-sm font-bold text-[#0F172A] focus:outline-none focus:ring-0"
                                />
                                <button
                                    type="button"
                                    onClick={() =>
                                        handleParticipantsChange(
                                            Number(data.participant_count) + 1,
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
                                Minimal {minParticipants} orang · Maks.{' '}
                                {maxCapacity} orang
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

                        <div>
                            <label
                                htmlFor="purpose"
                                className="block text-xs font-bold text-[#0F172A]"
                            >
                                Keperluan Kegiatan{' '}
                                <span className="text-[#DC2626]">*</span>
                            </label>
                            <input
                                id="purpose"
                                name="purpose"
                                type="text"
                                placeholder="mis. Rapat koordinasi organisasi"
                                value={data.purpose}
                                onChange={(e) =>
                                    setData('purpose', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError message={errors.purpose} className="mt-1" />
                        </div>

                        <div>
                            <label
                                htmlFor="contact_name"
                                className="block text-xs font-bold text-[#0F172A]"
                            >
                                Nama Kontak
                            </label>
                            <input
                                id="contact_name"
                                name="contact_name"
                                type="text"
                                value={data.contact_name}
                                onChange={(e) =>
                                    setData('contact_name', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.contact_name}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="contact_phone"
                                className="block text-xs font-bold text-[#0F172A]"
                            >
                                Nomor Kontak (WhatsApp)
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
                                className={inputClass}
                            />
                            <InputError
                                message={errors.contact_phone}
                                className="mt-1"
                            />
                        </div>
                    </div>

                    <div className="mt-5">
                        <AttachmentUploadField
                            file={data.attachment}
                            existingAttachment={
                                reservation.attachment ?? null
                            }
                            removeExisting={Boolean(data.remove_attachment)}
                            required={Boolean(
                                facilityRules?.requires_attachment,
                            )}
                            error={
                                errors.attachment ||
                                errors.remove_attachment
                            }
                            disabled={processing}
                            onChangeFile={(nextFile) => {
                                setData((prev) => ({
                                    ...prev,
                                    attachment: nextFile,
                                    remove_attachment: nextFile
                                        ? false
                                        : prev.remove_attachment,
                                }));
                                clearErrors(
                                    'attachment',
                                    'remove_attachment',
                                );
                            }}
                            onToggleRemoveExisting={(nextValue) => {
                                setData('remove_attachment', nextValue);
                                clearErrors('remove_attachment');
                            }}
                        />
                    </div>

                    <div className="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#E2E8F0] pt-4">
                        <Link
                            href={route('bookings.show', reservation.id)}
                            className="text-sm font-semibold text-[#64748B] transition hover:text-[#0F172A]"
                        >
                            ← Kembali ke detail
                        </Link>
                        <button
                            type="submit"
                            disabled={
                                processing ||
                                isBelowMinimum ||
                                !hasSelectedTime ||
                                isBelowMinDuration
                            }
                            className="inline-flex items-center gap-2 rounded-xl bg-[#1D4ED8] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? 'Menyimpan…' : 'Simpan Perubahan Jadwal'}
                        </button>
                    </div>
                </section>
            </form>
        </>
    );
}

Reschedule.layout = renderAppLayout;
