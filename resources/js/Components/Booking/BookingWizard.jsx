import TimeGrid from '@/Components/Booking/TimeGrid';
import InputError from '@/Components/InputError';
import useAvailability from '@/Hooks/useAvailability';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { Link, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';

function formatMinutes(minutes) {
    const value = Number(minutes) || 0;

    if (value >= 60) {
        const hours = Math.floor(value / 60);
        const rest = value % 60;

        return rest === 0 ? `${hours} jam` : `${hours} jam ${rest} menit`;
    }

    return `${value} menit`;
}

export default function BookingWizard({
    facilities = [],
    selectedFacilityId = null,
    initialDate = '',
    initialAvailability = null,
    defaultContact = { name: '', phone: '' },
}) {
    const [step, setStep] = useState(1);

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        resource_type: 'interval',
        resource_id: selectedFacilityId ?? facilities[0]?.id ?? '',
        service_date: initialDate,
        starts_at: '',
        ends_at: '',
        participant_count: 1,
        purpose: '',
        contact_name: defaultContact.name ?? '',
        contact_phone: defaultContact.phone ?? '',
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
    const hasSelectedTime = Boolean(data.starts_at && data.ends_at);
    const conflictError = errors.booking;

    const handleSelectFacility = (facilityId) => {
        setData((prev) => ({
            ...prev,
            resource_id: Number(facilityId),
            starts_at: '',
            ends_at: '',
        }));
        clearErrors('booking', 'starts_at', 'ends_at');
    };

    const handleSelectDate = (nextDate) => {
        setData((prev) => ({
            ...prev,
            service_date: nextDate,
            starts_at: '',
            ends_at: '',
        }));
        clearErrors('booking', 'service_date', 'starts_at', 'ends_at');
    };

    const handleSelectSlot = (slot) => {
        setData((prev) => ({
            ...prev,
            starts_at: slot.local_start,
            ends_at: slot.local_end,
        }));
        clearErrors('booking', 'starts_at', 'ends_at');
    };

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
            <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                <p className="text-base font-semibold text-[#0F172A]">
                    Belum ada fasilitas aktif untuk dibooking
                </p>
                <p className="mt-1 text-sm text-[#475569]">
                    Silakan kembali lagi setelah admin mengaktifkan ruangan.
                </p>
                <Link
                    href={route('facilities.index')}
                    className="mt-4 inline-block rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1E40AF]"
                >
                    Kembali ke katalog
                </Link>
            </div>
        );
    }

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <ol
                aria-label="Tahapan booking ruangan"
                className="flex items-center gap-2 text-xs font-semibold"
            >
                <li
                    className={`flex items-center gap-2 rounded-full px-3 py-1.5 ${
                        step === 1
                            ? 'bg-[#1D4ED8] text-white'
                            : 'bg-blue-50 text-[#1D4ED8]'
                    }`}
                >
                    <span>1</span>
                    <span>Pilih Ruangan &amp; Waktu</span>
                </li>
                <span aria-hidden="true" className="text-slate-300">
                    /
                </span>
                <li
                    className={`flex items-center gap-2 rounded-full px-3 py-1.5 ${
                        step === 2
                            ? 'bg-[#1D4ED8] text-white'
                            : 'bg-slate-100 text-[#475569]'
                    }`}
                >
                    <span>2</span>
                    <span>Detail Peserta &amp; Konfirmasi</span>
                </li>
            </ol>

            {conflictError && (
                <div
                    role="alert"
                    className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-[#B91C1C]"
                >
                    <p className="font-semibold">
                        Slot tidak dapat diproses (konflik ketersediaan)
                    </p>
                    <p className="mt-1">{conflictError}</p>
                    <div className="mt-3 flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => {
                                setStep(1);
                                availability.refresh();
                            }}
                            className="rounded-lg bg-[#B91C1C] px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-800"
                        >
                            Pilih slot lain &amp; segarkan ketersediaan
                        </button>
                    </div>
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
                <div className="space-y-6">
                    {step === 1 ? (
                        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                            <h2 className="text-base font-bold text-[#0F172A]">
                                1. Pilih ruangan, tanggal, dan slot waktu
                            </h2>

                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        htmlFor="facility_id"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Fasilitas / Ruangan
                                    </label>
                                    <select
                                        id="facility_id"
                                        name="resource_id"
                                        value={data.resource_id}
                                        onChange={(e) =>
                                            handleSelectFacility(e.target.value)
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    >
                                        {facilities.map((facility) => (
                                            <option
                                                key={facility.id}
                                                value={facility.id}
                                            >
                                                {facility.name} (
                                                {facility.building ??
                                                    facility.code}{' '}
                                                · maks {facility.capacity}{' '}
                                                orang)
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={errors.resource_id}
                                        className="mt-1"
                                    />
                                </div>

                                <div>
                                    <label
                                        htmlFor="service_date"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Tanggal layanan (WIB)
                                    </label>
                                    <input
                                        id="service_date"
                                        name="service_date"
                                        type="date"
                                        value={data.service_date}
                                        onChange={(e) =>
                                            handleSelectDate(e.target.value)
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    />
                                    <InputError
                                        message={errors.service_date}
                                        className="mt-1"
                                    />
                                </div>
                            </div>

                            <div className="mt-5">
                                <div className="mb-2 flex items-center justify-between">
                                    <p className="text-sm font-medium text-[#0F172A]">
                                        Slot tersedia pada {data.service_date}
                                    </p>
                                    <button
                                        type="button"
                                        onClick={availability.refresh}
                                        className="text-xs font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                                    >
                                        Segarkan slot
                                    </button>
                                </div>

                                <TimeGrid
                                    slots={slots}
                                    loading={availability.loading}
                                    error={availability.error}
                                    selectedStart={data.starts_at}
                                    selectedEnd={data.ends_at}
                                    onSelectSlot={handleSelectSlot}
                                    onRetry={availability.refresh}
                                />

                                <InputError
                                    message={errors.starts_at || errors.ends_at}
                                    className="mt-2"
                                />
                            </div>

                            <div className="mt-5 grid gap-4 border-t border-[#E2E8F0] pt-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        htmlFor="starts_at"
                                        className="block text-xs font-medium text-[#475569]"
                                    >
                                        Waktu mulai (WIB)
                                    </label>
                                    <input
                                        id="starts_at"
                                        name="starts_at"
                                        type="time"
                                        value={data.starts_at}
                                        onChange={(e) =>
                                            setData('starts_at', e.target.value)
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    />
                                </div>
                                <div>
                                    <label
                                        htmlFor="ends_at"
                                        className="block text-xs font-medium text-[#475569]"
                                    >
                                        Waktu selesai (WIB)
                                    </label>
                                    <input
                                        id="ends_at"
                                        name="ends_at"
                                        type="time"
                                        value={data.ends_at}
                                        onChange={(e) =>
                                            setData('ends_at', e.target.value)
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    />
                                </div>
                            </div>

                            <div className="mt-6 flex justify-end">
                                <button
                                    type="button"
                                    disabled={!hasSelectedTime}
                                    onClick={() => setStep(2)}
                                    className="rounded-lg bg-[#1D4ED8] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    Lanjut ke Konfirmasi →
                                </button>
                            </div>
                        </section>
                    ) : (
                        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-base font-bold text-[#0F172A]">
                                    2. Detail peserta &amp; konfirmasi reservasi
                                </h2>
                                <button
                                    type="button"
                                    onClick={() => setStep(1)}
                                    className="text-xs font-semibold text-[#1D4ED8] hover:text-[#1E40AF]"
                                >
                                    ← Ubah waktu
                                </button>
                            </div>

                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        htmlFor="participant_count"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Jumlah peserta (maks{' '}
                                        {selectedFacility?.capacity ?? 1} orang)
                                    </label>
                                    <input
                                        id="participant_count"
                                        name="participant_count"
                                        type="number"
                                        min="1"
                                        max={selectedFacility?.capacity ?? 1000}
                                        value={data.participant_count}
                                        onChange={(e) =>
                                            setData(
                                                'participant_count',
                                                Number(e.target.value),
                                            )
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    />
                                    <InputError
                                        message={errors.participant_count}
                                        className="mt-1"
                                    />
                                </div>

                                <div>
                                    <label
                                        htmlFor="contact_phone"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Nomor kontak
                                    </label>
                                    <input
                                        id="contact_phone"
                                        name="contact_phone"
                                        type="tel"
                                        placeholder="081234567890"
                                        value={data.contact_phone}
                                        onChange={(e) =>
                                            setData(
                                                'contact_phone',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    />
                                    <InputError
                                        message={errors.contact_phone}
                                        className="mt-1"
                                    />
                                </div>
                            </div>

                            <div className="mt-4">
                                <label
                                    htmlFor="contact_name"
                                    className="block text-sm font-medium text-[#0F172A]"
                                >
                                    Nama penanggung jawab
                                </label>
                                <input
                                    id="contact_name"
                                    name="contact_name"
                                    type="text"
                                    value={data.contact_name}
                                    onChange={(e) =>
                                        setData('contact_name', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                />
                                <InputError
                                    message={errors.contact_name}
                                    className="mt-1"
                                />
                            </div>

                            <div className="mt-4">
                                <label
                                    htmlFor="purpose"
                                    className="block text-sm font-medium text-[#0F172A]"
                                >
                                    Tujuan penggunaan
                                </label>
                                <textarea
                                    id="purpose"
                                    name="purpose"
                                    rows="3"
                                    placeholder="Contoh: Kuliah praktikum, rapat himpunan, seminar tugas akhir"
                                    value={data.purpose}
                                    onChange={(e) =>
                                        setData('purpose', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                                />
                                <InputError
                                    message={errors.purpose}
                                    className="mt-1"
                                />
                            </div>

                            <div className="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[#E2E8F0] pt-4">
                                <button
                                    type="button"
                                    onClick={() => setStep(1)}
                                    className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                >
                                    ← Kembali
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing || !hasSelectedTime}
                                    className="rounded-lg bg-[#1D4ED8] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {processing
                                        ? 'Memproses reservasi…'
                                        : rules.requires_approval
                                          ? 'Ajukan Reservasi'
                                          : 'Konfirmasi Reservasi'}
                                </button>
                            </div>
                        </section>
                    )}
                </div>

                <aside className="space-y-5">
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Ringkasan booking
                        </h2>
                        <dl className="mt-3 space-y-2.5 text-sm">
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">Ruangan</dt>
                                <dd className="text-right font-semibold text-[#0F172A]">
                                    {selectedFacility?.name ?? '—'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">Gedung</dt>
                                <dd className="text-right font-medium text-[#0F172A]">
                                    {selectedFacility?.building ?? '—'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">Tanggal</dt>
                                <dd className="text-right font-semibold text-[#0F172A]">
                                    {data.service_date || '—'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">Waktu</dt>
                                <dd className="text-right font-semibold text-[#1D4ED8]">
                                    {hasSelectedTime
                                        ? `${data.starts_at}–${data.ends_at} WIB`
                                        : 'Belum dipilih'}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-[#475569]">Peserta</dt>
                                <dd className="text-right font-semibold text-[#0F172A]">
                                    {data.participant_count} orang
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Aturan fasilitas
                        </h2>
                        <ul className="mt-3 space-y-2 text-xs text-[#475569]">
                            <li>
                                • Persetujuan:{' '}
                                <strong className="text-[#0F172A]">
                                    {rules.requires_approval
                                        ? 'Manual oleh Manager (kedaluwarsa 24 jam)'
                                        : 'Disetujui otomatis'}
                                </strong>
                            </li>
                            <li>
                                • Durasi:{' '}
                                <strong className="text-[#0F172A]">
                                    {formatMinutes(rules.min_duration_minutes)}{' '}
                                    –{' '}
                                    {formatMinutes(rules.max_duration_minutes)}
                                </strong>
                            </li>
                            <li>
                                • Buffer antar-booking:{' '}
                                <strong className="text-[#0F172A]">
                                    {formatMinutes(rules.buffer_minutes)}
                                </strong>
                            </li>
                            <li>
                                • Notice minimum:{' '}
                                <strong className="text-[#0F172A]">
                                    {rules.min_notice_hours ?? 0} jam
                                </strong>{' '}
                                · Maksimal maju:{' '}
                                <strong className="text-[#0F172A]">
                                    {rules.max_advance_days ?? 14} hari
                                </strong>
                            </li>
                            <li>
                                • Kuota aktif mingguan:{' '}
                                <strong className="text-[#0F172A]">
                                    {rules.weekly_quota ?? 3} reservasi
                                </strong>
                            </li>
                            <li>
                                • Pembatalan oleh pengguna maksimal 2 jam
                                sebelum waktu mulai.
                            </li>
                        </ul>
                    </section>
                </aside>
            </div>
        </form>
    );
}
