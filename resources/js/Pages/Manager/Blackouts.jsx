import AffectedReservationsPanel from '@/Components/Blackout/AffectedReservationsPanel';
import InputError from '@/Components/InputError';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

export default function ManagerBlackouts({
    blackouts,
    assignedFacilities = [],
    buildings = [],
}) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({
            scope: 'single',
            facility_id: assignedFacilities[0]?.id ?? '',
            facility_ids: [],
            building_id: buildings[0]?.id ?? '',
            title: '',
            starts_at: '',
            ends_at: '',
            reason: '',
        });

    const changeScope = (scope) => {
        setData('scope', scope);
        clearErrors('scope');
        clearErrors('facility_id');
        clearErrors('facility_ids');
        clearErrors('building_id');
    };

    const toggleFacility = (facilityId) => {
        const selected = data.facility_ids.includes(facilityId)
            ? data.facility_ids.filter((id) => id !== facilityId)
            : [...data.facility_ids, facilityId];

        setData('facility_ids', selected);
    };

    const handleSubmit = (event) => {
        event.preventDefault();

        post(route('manager.blackouts.store'), {
            preserveScroll: true,
            onSuccess: () => reset('title', 'starts_at', 'ends_at', 'reason'),
        });
    };

    const handleDelete = (blackout) => {
        router.delete(route('manager.blackouts.destroy', blackout.id), {
            preserveScroll: true,
        });
    };

    const items = blackouts?.data ?? [];

    return (
        <>
            <Head title="Kelola Blackout Manager" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <nav className="text-xs font-medium text-[#475569]">
                        <Link
                            href={route('manager.index')}
                            className="text-[#0F766E] hover:text-teal-900"
                        >
                            Dashboard Manager
                        </Link>{' '}
                        / Blackout Fasilitas
                    </nav>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Blackout Fasilitas
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Tambahkan jadwal pemeliharaan atau blokir khusus pada
                        fasilitas yang Anda kelola (zona waktu WIB).
                    </p>
                </div>

                <Link
                    href={route('manager.calendar.index')}
                    className="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                >
                    Lihat Kalender →
                </Link>
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Tambah blackout baru
                    </h2>

                    {assignedFacilities.length === 0 ? (
                        <p className="mt-3 text-sm text-[#475569]">
                            Anda belum memiliki fasilitas ter-assign.
                        </p>
                    ) : (
                        <form onSubmit={handleSubmit} className="mt-4 space-y-4">
                            <div>
                                <label
                                    htmlFor="blackout_scope"
                                    className="block text-sm font-medium text-[#0F172A]"
                                >
                                    Cakupan target
                                </label>
                                <select
                                    id="blackout_scope"
                                    value={data.scope}
                                    onChange={(event) =>
                                        changeScope(event.target.value)
                                    }
                                    className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm"
                                >
                                    <option value="single">
                                        Satu Fasilitas
                                    </option>
                                    <option value="selected">
                                        Pilih Beberapa Fasilitas
                                    </option>
                                    <option value="building">
                                        Seluruh Fasilitas di Gedung
                                    </option>
                                    <option value="all_managed">
                                        Semua Fasilitas dalam Scope
                                    </option>
                                </select>
                                <InputError
                                    message={errors.scope}
                                    className="mt-1"
                                />
                            </div>

                            {data.scope === 'single' && (
                                <div>
                                    <label
                                        htmlFor="blackout_facility"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Fasilitas
                                    </label>
                                    <select
                                        id="blackout_facility"
                                        value={data.facility_id}
                                        onChange={(e) =>
                                            setData(
                                                'facility_id',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm"
                                    >
                                        {assignedFacilities.map((facility) => (
                                            <option
                                                key={facility.id}
                                                value={facility.id}
                                            >
                                                {facility.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={errors.facility_id}
                                        className="mt-1"
                                    />
                                </div>
                            )}

                            {data.scope === 'selected' && (
                                <div>
                                    <span className="block text-sm font-medium text-[#0F172A]">
                                        Fasilitas yang dipilih
                                    </span>
                                    <div className="mt-2 max-h-48 space-y-2 overflow-y-auto rounded-lg border border-[#E2E8F0] p-3">
                                        {assignedFacilities.map((facility) => (
                                            <label
                                                key={facility.id}
                                                className="flex items-start gap-2 text-sm text-[#0F172A]"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={data.facility_ids.includes(
                                                        facility.id,
                                                    )}
                                                    onChange={() =>
                                                        toggleFacility(
                                                            facility.id,
                                                        )
                                                    }
                                                    className="mt-0.5 rounded border-[#E2E8F0] text-[#1D4ED8]"
                                                />
                                                <span>
                                                    <span className="block font-medium">
                                                        {facility.name}
                                                    </span>
                                                    {facility.building && (
                                                        <span className="block text-xs text-[#475569]">
                                                            {facility.building}
                                                        </span>
                                                    )}
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                    <InputError
                                        message={errors.facility_ids}
                                        className="mt-1"
                                    />
                                </div>
                            )}

                            {data.scope === 'building' && (
                                <div>
                                    <label
                                        htmlFor="blackout_building"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Gedung
                                    </label>
                                    <select
                                        id="blackout_building"
                                        value={data.building_id}
                                        onChange={(e) =>
                                            setData(
                                                'building_id',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm"
                                    >
                                        {buildings.map((building) => (
                                            <option
                                                key={building.id}
                                                value={building.id}
                                            >
                                                {building.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={errors.building_id}
                                        className="mt-1"
                                    />
                                </div>
                            )}

                            {data.scope === 'all_managed' && (
                                <p className="rounded-lg border border-dashed border-[#E2E8F0] bg-slate-50 px-3 py-2 text-xs text-[#475569]">
                                    Blackout akan diterapkan ke semua fasilitas
                                    dalam scope Anda ({assignedFacilities.length}{' '}
                                    fasilitas).
                                </p>
                            )}

                            <div>
                                <label
                                    htmlFor="blackout_title"
                                    className="block text-sm font-medium text-[#0F172A]"
                                >
                                    Judul blackout
                                </label>
                                <input
                                    id="blackout_title"
                                    type="text"
                                    required
                                    placeholder="Contoh: Pemeliharaan AC & Proyektor"
                                    value={data.title}
                                    onChange={(e) =>
                                        setData('title', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm"
                                />
                                <InputError
                                    message={errors.title}
                                    className="mt-1"
                                />
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label
                                        htmlFor="blackout_start"
                                        className="block text-xs font-medium text-[#475569]"
                                    >
                                        Mulai (WIB)
                                    </label>
                                    <input
                                        id="blackout_start"
                                        type="datetime-local"
                                        required
                                        value={data.starts_at}
                                        onChange={(e) =>
                                            setData('starts_at', e.target.value)
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm"
                                    />
                                    <InputError
                                        message={errors.starts_at}
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <label
                                        htmlFor="blackout_end"
                                        className="block text-xs font-medium text-[#475569]"
                                    >
                                        Selesai (WIB)
                                    </label>
                                    <input
                                        id="blackout_end"
                                        type="datetime-local"
                                        required
                                        value={data.ends_at}
                                        onChange={(e) =>
                                            setData('ends_at', e.target.value)
                                        }
                                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm"
                                    />
                                    <InputError
                                        message={errors.ends_at}
                                        className="mt-1"
                                    />
                                </div>
                            </div>

                            <div>
                                <label
                                    htmlFor="blackout_reason"
                                    className="block text-sm font-medium text-[#0F172A]"
                                >
                                    Alasan (opsional)
                                </label>
                                <textarea
                                    id="blackout_reason"
                                    rows="2"
                                    value={data.reason}
                                    onChange={(e) =>
                                        setData('reason', e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm"
                                />
                                <InputError
                                    message={errors.reason}
                                    className="mt-1"
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full rounded-lg bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1E40AF] disabled:opacity-60"
                            >
                                {processing
                                    ? 'Menyimpan…'
                                    : 'Simpan Blackout'}
                            </button>
                        </form>
                    )}
                </section>

                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Daftar blackout aktif
                    </h2>

                    {items.length === 0 ? (
                        <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center">
                            <p className="text-sm font-semibold text-[#0F172A]">
                                Belum ada jadwal blackout
                            </p>
                        </div>
                    ) : (
                        <ul className="mt-4 divide-y divide-[#E2E8F0]">
                            {items.map((item) => (
                                <li key={item.id} className="py-3">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-bold text-[#0F172A]">
                                                {item.title}
                                            </p>
                                            <p className="text-xs font-medium text-[#0F766E]">
                                                {item.facility_name}
                                            </p>
                                            <p className="mt-0.5 text-xs text-[#475569]">
                                                {item.starts_at_local} –{' '}
                                                {item.ends_at_local}
                                            </p>
                                            {item.reason && (
                                                <p className="mt-1 text-xs text-[#475569]">
                                                    {item.reason}
                                                </p>
                                            )}
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => handleDelete(item)}
                                            className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-[#B91C1C] hover:bg-red-50"
                                        >
                                            Hapus
                                        </button>
                                    </div>

                                    <AffectedReservationsPanel
                                        blackout={item}
                                        affectedReservations={
                                            item.affected_reservations ?? []
                                        }
                                        resolveRouteBuilder={(
                                            blackoutId,
                                            reservationId,
                                        ) =>
                                            route('manager.blackouts.resolve', {
                                                blackout: blackoutId,
                                                reservation: reservationId,
                                            })
                                        }
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}

ManagerBlackouts.layout = renderAppLayout;
