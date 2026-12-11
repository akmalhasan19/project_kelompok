import AffectedReservationsPanel from '@/Components/Blackout/AffectedReservationsPanel';
import InputError from '@/Components/InputError';
import { router, useForm } from '@inertiajs/react';

export default function BlackoutManager({ facilityId, blackouts }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        title: '',
        starts_at: '',
        ends_at: '',
        reason: '',
    });

    const submit = (event) => {
        event.preventDefault();

        post(route('admin.facilities.blackouts.store', facilityId), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    const remove = (blackout) => {
        if (!window.confirm(`Hapus blackout "${blackout.title}"?`)) {
            return;
        }

        router.delete(
            route('admin.facilities.blackouts.destroy', {
                facility: facilityId,
                blackout: blackout.id,
            }),
            { preserveScroll: true },
        );
    };

    return (
        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
            <h2 className="text-base font-bold text-[#0F172A]">Blackout</h2>
            <p className="mt-1 text-sm text-[#475569]">
                Periode saat fasilitas tidak dapat dipesan. Waktu diisi dalam
                zona Asia/Jakarta dan disimpan sebagai UTC.
            </p>

            <form onSubmit={submit} className="mt-4 grid gap-3 sm:grid-cols-2">
                <div className="sm:col-span-2">
                    <label
                        htmlFor="blackout-title"
                        className="block text-sm font-medium text-[#0F172A]"
                    >
                        Judul
                    </label>
                    <input
                        id="blackout-title"
                        type="text"
                        value={data.title}
                        onChange={(event) => setData('title', event.target.value)}
                        maxLength={120}
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.title} className="mt-1" />
                </div>

                <div>
                    <label
                        htmlFor="blackout-start"
                        className="block text-sm font-medium text-[#0F172A]"
                    >
                        Mulai (WIB)
                    </label>
                    <input
                        id="blackout-start"
                        type="datetime-local"
                        value={data.starts_at}
                        onChange={(event) =>
                            setData('starts_at', event.target.value)
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.starts_at} className="mt-1" />
                </div>

                <div>
                    <label
                        htmlFor="blackout-end"
                        className="block text-sm font-medium text-[#0F172A]"
                    >
                        Selesai (WIB)
                    </label>
                    <input
                        id="blackout-end"
                        type="datetime-local"
                        value={data.ends_at}
                        onChange={(event) =>
                            setData('ends_at', event.target.value)
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.ends_at} className="mt-1" />
                </div>

                <div className="sm:col-span-2">
                    <label
                        htmlFor="blackout-reason"
                        className="block text-sm font-medium text-[#0F172A]"
                    >
                        Alasan (opsional)
                    </label>
                    <input
                        id="blackout-reason"
                        type="text"
                        value={data.reason}
                        onChange={(event) =>
                            setData('reason', event.target.value)
                        }
                        maxLength={255}
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.reason} className="mt-1" />
                </div>

                <div className="sm:col-span-2">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#1E40AF] disabled:opacity-60"
                    >
                        {processing ? 'Menyimpan…' : 'Tambah blackout'}
                    </button>
                </div>
            </form>

            {blackouts.length === 0 ? (
                <p className="mt-4 rounded-lg border border-dashed border-[#E2E8F0] p-4 text-sm text-[#475569]">
                    Belum ada blackout untuk fasilitas ini.
                </p>
            ) : (
                <ul className="mt-4 divide-y divide-[#E2E8F0]">
                    {blackouts.map((blackout) => (
                        <li key={blackout.id} className="py-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p className="text-sm font-semibold text-[#0F172A]">
                                        {blackout.title}
                                    </p>
                                    <p className="text-xs text-[#475569]">
                                        {blackout.starts_at_local} —{' '}
                                        {blackout.ends_at_local} WIB
                                    </p>
                                    {blackout.reason && (
                                        <p className="text-xs text-[#475569]">
                                            {blackout.reason}
                                        </p>
                                    )}
                                </div>
                                <button
                                    type="button"
                                    onClick={() => remove(blackout)}
                                    className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-[#B91C1C] hover:bg-red-50"
                                >
                                    Hapus
                                </button>
                            </div>

                            <AffectedReservationsPanel
                                blackout={blackout}
                                affectedReservations={
                                    blackout.affected_reservations ?? []
                                }
                                resolveRouteBuilder={(
                                    blackoutId,
                                    reservationId,
                                ) =>
                                    route(
                                        'admin.facilities.blackouts.resolve',
                                        {
                                            facility: facilityId,
                                            blackout: blackoutId,
                                            reservation: reservationId,
                                        },
                                    )
                                }
                            />
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
