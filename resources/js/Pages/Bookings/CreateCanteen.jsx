import SlotPicker from '@/Components/Booking/SlotPicker';
import TablePicker from '@/Components/Booking/TablePicker';
import InputError from '@/Components/InputError';
import useAvailability from '@/Hooks/useAvailability';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useMemo } from 'react';

export default function CreateCanteen({
    canteens = [],
    selectedCanteenId = null,
    initialDate = '',
    initialParticipants = 2,
    initialAvailability = null,
    defaultContact = { name: '', phone: '' },
}) {
    const initialCanteen =
        canteens.find((item) => Number(item.id) === Number(selectedCanteenId)) ??
        canteens[0] ??
        null;

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        resource_type: 'table_slot',
        canteen_id: initialCanteen?.id ?? '',
        resource_id: '',
        time_slot_id: '',
        service_date: initialDate,
        participant_count: initialParticipants,
        purpose: 'Makan di kantin',
        contact_name: defaultContact.name ?? '',
        contact_phone: defaultContact.phone ?? '',
    });

    const selectedCanteen = useMemo(
        () =>
            canteens.find((item) => Number(item.id) === Number(data.canteen_id)) ??
            null,
        [canteens, data.canteen_id],
    );

    const availability = useAvailability({
        resourceType: 'canteen',
        resourceId: data.canteen_id,
        date: data.service_date,
        participants: data.participant_count || 1,
        initialData: initialAvailability,
    });

    const slots = availability.data?.slots ?? [];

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
        const parsed = Math.max(1, Number(nextCount) || 1);
        setData((prev) => ({
            ...prev,
            participant_count: parsed,
            resource_id: '',
        }));
        clearErrors('booking', 'participant_count', 'resource_id');
    };

    const handleSelectSlot = (slot) => {
        setData((prev) => ({
            ...prev,
            time_slot_id: slot.time_slot_id,
            resource_id: '',
        }));
        clearErrors('booking', 'time_slot_id', 'resource_id');
    };

    const handleSelectTable = (table) => {
        setData('resource_id', table.id);
        clearErrors('booking', 'resource_id');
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
        <AppLayout title="Booking Meja Kantin">
            <Head title="Booking Meja Kantin" />

            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <nav className="text-xs font-medium text-[#475569]">
                        <Link
                            href={route('canteens.index')}
                            className="text-[#0F766E] hover:text-teal-900"
                        >
                            Katalog Kantin
                        </Link>{' '}
                        / Booking Meja Kantin
                    </nav>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Booking Meja Kantin
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Pilih slot 30 menit dan meja sesuai jumlah orang.
                        Reservasi kantin langsung disetujui (auto-approve).
                    </p>
                </div>

                <Link
                    href={route('bookings.create', {
                        resource_type: 'interval',
                    })}
                    className="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-medium text-[#1D4ED8] transition hover:bg-blue-50"
                >
                    Booking Ruangan →
                </Link>
            </div>

            {canteens.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-8 text-center">
                    <p className="text-base font-semibold text-[#0F172A]">
                        Belum ada kantin aktif untuk dibooking
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Silakan kembali lagi setelah admin mengaktifkan kantin.
                    </p>
                    <Link
                        href={route('canteens.index')}
                        className="mt-4 inline-block rounded-lg bg-[#0F766E] px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800"
                    >
                        Kembali ke katalog kantin
                    </Link>
                </div>
            ) : (
                <form onSubmit={handleSubmit} className="space-y-6">
                    {errors.booking && (
                        <div
                            role="alert"
                            className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-[#B91C1C]"
                        >
                            <p className="font-semibold">
                                Meja atau slot tidak lagi tersedia
                            </p>
                            <p className="mt-1">{errors.booking}</p>
                            <button
                                type="button"
                                onClick={availability.refresh}
                                className="mt-3 rounded-lg bg-[#B91C1C] px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-800"
                            >
                                Segarkan ketersediaan meja
                            </button>
                        </div>
                    )}

                    <div className="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
                        <div className="space-y-6">
                            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                                <h2 className="text-base font-bold text-[#0F172A]">
                                    1. Pilih kantin, tanggal, dan jumlah orang
                                </h2>

                                <div className="mt-4 grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label
                                            htmlFor="canteen_id"
                                            className="block text-sm font-medium text-[#0F172A]"
                                        >
                                            Kantin
                                        </label>
                                        <select
                                            id="canteen_id"
                                            value={data.canteen_id}
                                            onChange={(e) =>
                                                handleCanteenChange(
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#0F766E] focus:ring-[#0F766E]"
                                        >
                                            {canteens.map((canteen) => (
                                                <option
                                                    key={canteen.id}
                                                    value={canteen.id}
                                                >
                                                    {canteen.name} (
                                                    {canteen.open_time}–
                                                    {canteen.close_time})
                                                </option>
                                            ))}
                                        </select>
                                    </div>

                                    <div>
                                        <label
                                            htmlFor="canteen_service_date"
                                            className="block text-sm font-medium text-[#0F172A]"
                                        >
                                            Tanggal (WIB)
                                        </label>
                                        <input
                                            id="canteen_service_date"
                                            type="date"
                                            value={data.service_date}
                                            onChange={(e) =>
                                                handleDateChange(e.target.value)
                                            }
                                            className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#0F766E] focus:ring-[#0F766E]"
                                        />
                                        <InputError
                                            message={errors.service_date}
                                            className="mt-1"
                                        />
                                    </div>

                                    <div>
                                        <label
                                            htmlFor="canteen_participants"
                                            className="block text-sm font-medium text-[#0F172A]"
                                        >
                                            Jumlah orang
                                        </label>
                                        <input
                                            id="canteen_participants"
                                            type="number"
                                            min="1"
                                            max={
                                                selectedCanteen?.max_seats || 20
                                            }
                                            value={data.participant_count}
                                            onChange={(e) =>
                                                handleParticipantsChange(
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#0F766E] focus:ring-[#0F766E]"
                                        />
                                        <InputError
                                            message={errors.participant_count}
                                            className="mt-1"
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                                <div className="mb-3 flex items-center justify-between gap-2">
                                    <h2 className="text-base font-bold text-[#0F172A]">
                                        2. Pilih slot waktu
                                    </h2>
                                    <button
                                        type="button"
                                        onClick={availability.refresh}
                                        className="text-xs font-semibold text-[#0F766E] hover:text-teal-900"
                                    >
                                        Segarkan
                                    </button>
                                </div>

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
                                    className="mt-2"
                                />
                            </section>

                            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                                <h2 className="mb-3 text-base font-bold text-[#0F172A]">
                                    3. Pilih meja tersedia
                                </h2>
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
                            </section>
                        </div>

                        <aside className="space-y-5">
                            <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                                <h2 className="text-base font-bold text-[#0F172A]">
                                    Ringkasan &amp; konfirmasi
                                </h2>

                                <dl className="mt-3 space-y-2.5 text-sm">
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-[#475569]">
                                            Kantin
                                        </dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {selectedCanteen?.name ?? '—'}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-[#475569]">
                                            Tanggal
                                        </dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {data.service_date || '—'}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-[#475569]">Slot</dt>
                                        <dd className="text-right font-semibold text-[#0F766E]">
                                            {selectedSlot
                                                ? `${selectedSlot.local_start}–${selectedSlot.local_end} WIB`
                                                : 'Belum dipilih'}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-[#475569]">Meja</dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {selectedTable
                                                ? `Meja ${selectedTable.code} (${selectedTable.seat_count} kursi)`
                                                : 'Belum dipilih'}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-[#475569]">
                                            Jumlah orang
                                        </dt>
                                        <dd className="text-right font-semibold text-[#0F172A]">
                                            {data.participant_count} orang
                                        </dd>
                                    </div>
                                </dl>

                                <div className="mt-4 space-y-3 border-t border-[#E2E8F0] pt-4">
                                    <div>
                                        <label
                                            htmlFor="canteen_contact_phone"
                                            className="block text-xs font-medium text-[#475569]"
                                        >
                                            Nomor kontak (opsional)
                                        </label>
                                        <input
                                            id="canteen_contact_phone"
                                            type="tel"
                                            placeholder="081234567890"
                                            value={data.contact_phone}
                                            onChange={(e) =>
                                                setData(
                                                    'contact_phone',
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#0F766E] focus:ring-[#0F766E]"
                                        />
                                        <InputError
                                            message={errors.contact_phone}
                                            className="mt-1"
                                        />
                                    </div>

                                    <div>
                                        <label
                                            htmlFor="canteen_purpose"
                                            className="block text-xs font-medium text-[#475569]"
                                        >
                                            Catatan singkat (opsional)
                                        </label>
                                        <input
                                            id="canteen_purpose"
                                            type="text"
                                            value={data.purpose}
                                            onChange={(e) =>
                                                setData(
                                                    'purpose',
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#0F766E] focus:ring-[#0F766E]"
                                        />
                                    </div>
                                </div>

                                <button
                                    type="submit"
                                    disabled={!canSubmit}
                                    className="mt-5 w-full rounded-lg bg-[#0F766E] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {processing
                                        ? 'Mengonfirmasi booking…'
                                        : 'Konfirmasi Booking Kantin'}
                                </button>
                            </section>

                            <section className="rounded-2xl border border-teal-200 bg-teal-50/70 p-5 text-xs text-[#0F172A]">
                                <h3 className="text-sm font-bold text-[#0F766E]">
                                    Aturan Auto-Approve &amp; No-Show
                                </h3>
                                <ul className="mt-2.5 space-y-2 text-[#475569]">
                                    <li>
                                        •{' '}
                                        <strong className="text-[#0F172A]">
                                            Auto-approve:
                                        </strong>{' '}
                                        Reservasi langsung berstatus{' '}
                                        <strong>Disetujui</strong> dan meja
                                        diklaim eksklusif untuk Anda.
                                    </li>
                                    <li>
                                        •{' '}
                                        <strong className="text-[#0F172A]">
                                            Window check-in:
                                        </strong>{' '}
                                        Check-in dibuka mulai 30 menit sebelum
                                        slot hingga{' '}
                                        {selectedCanteen?.no_show_grace_minutes ??
                                            15}{' '}
                                        menit setelah slot dimulai.
                                    </li>
                                    <li>
                                        •{' '}
                                        <strong className="text-[#0F172A]">
                                            Grace no-show:
                                        </strong>{' '}
                                        Jika belum check-in melewati{' '}
                                        {selectedCanteen?.no_show_grace_minutes ??
                                            15}{' '}
                                        menit, status menjadi{' '}
                                        <strong>Tidak hadir</strong> dan meja
                                        otomatis dilepas.
                                    </li>
                                </ul>
                            </section>
                        </aside>
                    </div>
                </form>
            )}
        </AppLayout>
    );
}
