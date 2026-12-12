import AffectedReservationsPanel from '@/Components/Blackout/AffectedReservationsPanel';
import InputError from '@/Components/InputError';
import { router, useForm } from '@inertiajs/react';

export default function CanteenBlackouts({ canteenId, blackouts = [] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        title: '',
        starts_at: '',
        ends_at: '',
        reason: '',
    });

    const submit = (event) => {
        event.preventDefault();

        post(route('admin.canteens.blackouts.store', canteenId), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    const remove = (blackoutId) => {
        router.delete(
            route('admin.canteens.blackouts.destroy', {
                canteen: canteenId,
                blackout: blackoutId,
            }),
            { preserveScroll: true },
        );
    };

    return (
        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
            <h2 className="text-base font-bold text-[#0F172A]">
                Jadwal Tutup / Blackout Kantin
            </h2>
            <p className="mt-1 text-sm text-[#475569]">
                Tutup kantin sementara tanpa mengarsipkannya. Slot pada jadwal
                ini otomatis diblokir dan reservasi meja terdampak dapat
                ditindaklanjuti di bawah.
            </p>

            <form
                onSubmit={submit}
                className="mt-4 grid gap-3 rounded-xl border border-[#E2E8F0] p-3 sm:grid-cols-2 sm:items-end"
            >
                <div className="sm:col-span-2">
                    <label
                        htmlFor="canteen-blackout-title"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Judul jadwal tutup
                    </label>
                    <input
                        id="canteen-blackout-title"
                        type="text"
                        required
                        maxLength={120}
                        placeholder="Contoh: Libur Wisuda"
                        value={data.title}
                        onChange={(event) =>
                            setData('title', event.target.value)
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.title} className="mt-1" />
                </div>

                <div>
                    <label
                        htmlFor="canteen-blackout-start"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Mulai (WIB)
                    </label>
                    <input
                        id="canteen-blackout-start"
                        type="datetime-local"
                        required
                        value={data.starts_at}
                        onChange={(event) =>
                            setData('starts_at', event.target.value)
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.starts_at} className="mt-1" />
                </div>

                <div>
                    <label
                        htmlFor="canteen-blackout-end"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Selesai (WIB)
                    </label>
                    <input
                        id="canteen-blackout-end"
                        type="datetime-local"
                        required
                        value={data.ends_at}
                        onChange={(event) =>
                            setData('ends_at', event.target.value)
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.ends_at} className="mt-1" />
                </div>

                <div className="sm:col-span-2">
                    <label
                        htmlFor="canteen-blackout-reason"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Alasan (opsional)
                    </label>
                    <textarea
                        id="canteen-blackout-reason"
                        rows="2"
                        maxLength={255}
                        value={data.reason}
                        onChange={(event) =>
                            setData('reason', event.target.value)
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.reason} className="mt-1" />
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1E40AF] disabled:opacity-60 sm:w-auto"
                >
                    {processing ? 'Menyimpan…' : 'Tambah jadwal tutup'}
                </button>
            </form>

            {blackouts.length === 0 ? (
                <p className="mt-4 rounded-lg border border-dashed border-[#E2E8F0] p-4 text-sm text-[#475569]">
                    Belum ada jadwal tutup kantin.
                </p>
            ) : (
                <ul className="mt-4 divide-y divide-[#E2E8F0]">
                    {blackouts.map((blackout) => (
                        <li key={blackout.id} className="py-3">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p className="text-sm font-bold text-[#0F172A]">
                                        {blackout.title}
                                    </p>
                                    <p className="text-xs text-[#475569]">
                                        {blackout.starts_at_local} –{' '}
                                        {blackout.ends_at_local}
                                    </p>
                                    <p className="mt-0.5 text-xs text-[#475569]">
                                        {blackout.reason ?? 'Tanpa alasan'} ·{' '}
                                        {blackout.created_by_name}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => remove(blackout.id)}
                                    className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-[#B91C1C] hover:bg-red-50"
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
                                    route('admin.canteens.blackouts.resolve', {
                                        canteen: canteenId,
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
    );
}
