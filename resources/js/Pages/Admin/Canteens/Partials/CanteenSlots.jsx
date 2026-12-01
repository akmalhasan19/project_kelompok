import InputError from '@/Components/InputError';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function CanteenSlots({ canteenId, slots, defaultDuration }) {
    return (
        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
            <h2 className="text-base font-bold text-[#0F172A]">Slot waktu</h2>
            <p className="mt-1 text-sm text-[#475569]">
                Slot adalah template harian dari jam buka sampai jam tutup.
                Menjalankan generator berulang tidak membuat duplikat.
            </p>

            <GeneratorForm
                canteenId={canteenId}
                defaultDuration={defaultDuration}
            />

            {slots.length === 0 ? (
                <p className="mt-4 rounded-lg border border-dashed border-[#E2E8F0] p-4 text-sm text-[#475569]">
                    Belum ada slot. Jalankan generator untuk membuat slot 30
                    menit.
                </p>
            ) : (
                <ul className="mt-4 divide-y divide-[#E2E8F0]">
                    {slots.map((slot) => (
                        <SlotRow
                            key={slot.id}
                            canteenId={canteenId}
                            slot={slot}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}

function GeneratorForm({ canteenId, defaultDuration }) {
    const [duration, setDuration] = useState(defaultDuration ?? 30);

    const { data, setData, post, processing, errors } = useForm({
        from: new Date().toISOString().slice(0, 10),
        to: new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10),
        duration: defaultDuration ?? 30,
    });

    const submit = (event) => {
        event.preventDefault();

        post(route('admin.canteens.slots.generate', canteenId), {
            preserveScroll: true,
        });
    };

    return (
        <form
            onSubmit={submit}
            className="mt-4 grid gap-3 rounded-xl border border-[#E2E8F0] p-3 sm:grid-cols-[1fr_1fr_8rem_auto] sm:items-end"
        >
            <div>
                <label
                    htmlFor="slot-from"
                    className="block text-xs font-medium text-[#475569]"
                >
                    Dari tanggal
                </label>
                <input
                    id="slot-from"
                    type="date"
                    value={data.from}
                    onChange={(event) => setData('from', event.target.value)}
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                />
                <InputError message={errors.from} className="mt-1" />
            </div>

            <div>
                <label
                    htmlFor="slot-to"
                    className="block text-xs font-medium text-[#475569]"
                >
                    Sampai tanggal
                </label>
                <input
                    id="slot-to"
                    type="date"
                    value={data.to}
                    onChange={(event) => setData('to', event.target.value)}
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                />
                <InputError message={errors.to} className="mt-1" />
            </div>

            <div>
                <label
                    htmlFor="slot-duration"
                    className="block text-xs font-medium text-[#475569]"
                >
                    Durasi (menit)
                </label>
                <input
                    id="slot-duration"
                    type="number"
                    min={15}
                    max={240}
                    step={5}
                    value={duration}
                    onChange={(event) => {
                        setDuration(event.target.value);
                        setData('duration', event.target.value);
                    }}
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                />
                <InputError message={errors.duration} className="mt-1" />
            </div>

            <button
                type="submit"
                disabled={processing}
                className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#1E40AF] disabled:opacity-60"
            >
                {processing ? 'Memproses…' : 'Generate slot'}
            </button>
        </form>
    );
}

function SlotRow({ canteenId, slot }) {
    const [processing, setProcessing] = useState(false);

    const toggle = () => {
        setProcessing(true);

        router.patch(
            route('admin.canteens.slots.update', {
                canteen: canteenId,
                slot: slot.id,
            }),
            { is_active: !slot.is_active },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const remove = () => {
        if (!window.confirm(`Hapus slot ${slot.label}?`)) {
            return;
        }

        router.delete(
            route('admin.canteens.slots.destroy', {
                canteen: canteenId,
                slot: slot.id,
            }),
            { preserveScroll: true },
        );
    };

    return (
        <li className="flex flex-wrap items-center justify-between gap-2 py-2.5">
            <div>
                <p className="text-sm font-semibold text-[#0F172A]">
                    {slot.label}
                </p>
                <p className="text-xs text-[#475569]">
                    Urutan {slot.sort_order + 1} ·{' '}
                    {slot.is_active ? 'Aktif' : 'Nonaktif'}
                </p>
            </div>

            <div className="flex flex-wrap items-center gap-2 text-xs">
                {slot.has_active_reservations && (
                    <span className="text-[#B45309]">
                        Dipakai reservasi aktif
                    </span>
                )}
                <button
                    type="button"
                    onClick={toggle}
                    disabled={processing || slot.has_active_reservations}
                    className="rounded-md border border-[#E2E8F0] px-2 py-1 font-medium text-[#0F172A] hover:bg-slate-50 disabled:opacity-40"
                >
                    {slot.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                </button>
                <button
                    type="button"
                    onClick={remove}
                    disabled={slot.has_active_reservations}
                    className="rounded-md border border-red-200 px-2 py-1 font-medium text-[#B91C1C] hover:bg-red-50 disabled:opacity-40"
                >
                    Hapus
                </button>
            </div>
        </li>
    );
}
