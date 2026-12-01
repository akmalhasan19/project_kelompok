import InputError from '@/Components/InputError';
import { router, useForm } from '@inertiajs/react';

export default function CanteenTables({ canteenId, tables }) {
    return (
        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
            <h2 className="text-base font-bold text-[#0F172A]">Meja</h2>
            <p className="mt-1 text-sm text-[#475569]">
                Jumlah kursi per meja menentukan kapasitas reservasi. Meja
                aktif tidak dapat dihapus; arsipkan meja agar tidak dipesan
                lagi.
            </p>

            <NewTableForm canteenId={canteenId} />

            {tables.length === 0 ? (
                <p className="mt-4 rounded-lg border border-dashed border-[#E2E8F0] p-4 text-sm text-[#475569]">
                    Belum ada meja. Tambahkan meja pertama di atas.
                </p>
            ) : (
                <ul className="mt-4 space-y-3">
                    {tables.map((table) => (
                        <TableRow
                            key={table.id}
                            canteenId={canteenId}
                            table={table}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}

function NewTableForm({ canteenId }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        code: '',
        seat_count: 4,
        zone: '',
        is_active: true,
    });

    const submit = (event) => {
        event.preventDefault();

        post(route('admin.canteens.tables.store', canteenId), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <form
            onSubmit={submit}
            className="mt-4 grid gap-3 rounded-xl border border-[#E2E8F0] p-3 sm:grid-cols-[1fr_8rem_1fr_auto] sm:items-end"
        >
            <div>
                <label
                    htmlFor="new-table-code"
                    className="block text-xs font-medium text-[#475569]"
                >
                    Kode meja
                </label>
                <input
                    id="new-table-code"
                    type="text"
                    value={data.code}
                    onChange={(event) => setData('code', event.target.value)}
                    maxLength={20}
                    placeholder="M-09"
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm uppercase focus:border-[#1D4ED8] focus:outline-none"
                />
                <InputError message={errors.code} className="mt-1" />
            </div>

            <div>
                <label
                    htmlFor="new-table-seats"
                    className="block text-xs font-medium text-[#475569]"
                >
                    Kursi
                </label>
                <input
                    id="new-table-seats"
                    type="number"
                    min={1}
                    max={50}
                    value={data.seat_count}
                    onChange={(event) =>
                        setData('seat_count', event.target.value)
                    }
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                />
                <InputError message={errors.seat_count} className="mt-1" />
            </div>

            <div>
                <label
                    htmlFor="new-table-zone"
                    className="block text-xs font-medium text-[#475569]"
                >
                    Zona
                </label>
                <input
                    id="new-table-zone"
                    type="text"
                    value={data.zone}
                    onChange={(event) => setData('zone', event.target.value)}
                    maxLength={50}
                    placeholder="Dekat jendela"
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                />
                <InputError message={errors.zone} className="mt-1" />
            </div>

            <button
                type="submit"
                disabled={processing}
                className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#1E40AF] disabled:opacity-60"
            >
                {processing ? 'Menyimpan…' : 'Tambah meja'}
            </button>
        </form>
    );
}

function TableRow({ canteenId, table }) {
    const { data, setData, patch, processing, errors } = useForm({
        code: table.code,
        seat_count: table.seat_count,
        zone: table.zone ?? '',
        is_active: table.is_active,
    });

    const save = (event) => {
        event.preventDefault();

        patch(
            route('admin.canteens.tables.update', {
                canteen: canteenId,
                table: table.id,
            }),
            { preserveScroll: true },
        );
    };

    const toggleActive = () => {
        patch(
            route('admin.canteens.tables.update', {
                canteen: canteenId,
                table: table.id,
            }),
            {
                data: {
                    code: table.code,
                    seat_count: table.seat_count,
                    zone: table.zone ?? '',
                    is_active: !table.is_active,
                },
                preserveScroll: true,
            },
        );
    };

    const archive = () => {
        if (!window.confirm(`Arsipkan meja ${table.code}?`)) {
            return;
        }

        router.post(
            route('admin.canteens.tables.archive', {
                canteen: canteenId,
                table: table.id,
            }),
            {},
            { preserveScroll: true },
        );
    };

    const remove = () => {
        if (!window.confirm(`Hapus meja ${table.code}?`)) {
            return;
        }

        router.delete(
            route('admin.canteens.tables.destroy', {
                canteen: canteenId,
                table: table.id,
            }),
            { preserveScroll: true },
        );
    };

    return (
        <li className="rounded-xl border border-[#E2E8F0] p-3">
            <form
                onSubmit={save}
                className="grid gap-3 sm:grid-cols-[1fr_7rem_1fr_auto_auto] sm:items-end"
            >
                <div>
                    <label
                        htmlFor={`table-code-${table.id}`}
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Kode
                    </label>
                    <input
                        id={`table-code-${table.id}`}
                        type="text"
                        value={data.code}
                        onChange={(event) =>
                            setData('code', event.target.value)
                        }
                        maxLength={20}
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm uppercase focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.code} className="mt-1" />
                </div>

                <div>
                    <label
                        htmlFor={`table-seats-${table.id}`}
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Kursi
                    </label>
                    <input
                        id={`table-seats-${table.id}`}
                        type="number"
                        min={1}
                        max={50}
                        value={data.seat_count}
                        onChange={(event) =>
                            setData('seat_count', event.target.value)
                        }
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.seat_count} className="mt-1" />
                </div>

                <div>
                    <label
                        htmlFor={`table-zone-${table.id}`}
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Zona
                    </label>
                    <input
                        id={`table-zone-${table.id}`}
                        type="text"
                        value={data.zone}
                        onChange={(event) =>
                            setData('zone', event.target.value)
                        }
                        maxLength={50}
                        className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                    />
                    <InputError message={errors.zone} className="mt-1" />
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs font-semibold text-[#0F172A] hover:bg-slate-50 disabled:opacity-60"
                >
                    {processing ? 'Menyimpan…' : 'Simpan'}
                </button>

                <div className="flex items-center gap-2">
                    <span
                        className={`rounded-full px-2 py-0.5 text-xs font-semibold ${
                            table.is_active
                                ? 'bg-green-100 text-[#15803D]'
                                : 'bg-slate-200 text-[#475569]'
                        }`}
                    >
                        {table.is_active ? 'Aktif' : 'Arsip'}
                    </span>
                </div>
            </form>

            <div className="mt-2 flex flex-wrap gap-2 text-xs">
                <button
                    type="button"
                    onClick={toggleActive}
                    disabled={table.has_active_reservations}
                    className="rounded-md border border-[#E2E8F0] px-2 py-1 font-medium text-[#0F172A] hover:bg-slate-50 disabled:opacity-40"
                >
                    {table.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                </button>
                {table.is_active && (
                    <button
                        type="button"
                        onClick={archive}
                        className="rounded-md border border-amber-200 px-2 py-1 font-medium text-[#B45309] hover:bg-amber-50"
                    >
                        Arsipkan
                    </button>
                )}
                {!table.is_active && (
                    <button
                        type="button"
                        onClick={remove}
                        className="rounded-md border border-red-200 px-2 py-1 font-medium text-[#B91C1C] hover:bg-red-50"
                    >
                        Hapus
                    </button>
                )}
                {table.has_active_reservations && (
                    <span className="text-[#B45309]">
                        Dipakai reservasi aktif — tidak dapat diubah.
                    </span>
                )}
            </div>
        </li>
    );
}
