import InputError from '@/Components/InputError';
import { useForm } from '@inertiajs/react';

export default function OperatingHoursForm({ facilityId, hours }) {
    return (
        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
            <h2 className="text-base font-bold text-[#0F172A]">Jam operasional</h2>
            <p className="mt-1 text-sm text-[#475569]">
                Satu baris per hari. Jam tutup yang sama atau lebih kecil dari
                jam buka berarti operasional melewati tengah malam (overnight).
            </p>

            <div className="mt-4 space-y-3">
                {hours.length === 0 ? (
                    <p className="rounded-lg border border-dashed border-[#E2E8F0] p-4 text-sm text-[#475569]">
                        Simpan fasilitas terlebih dahulu untuk mengatur jam
                        operasional.
                    </p>
                ) : (
                    hours.map((hour) => (
                        <HourRow
                            key={hour.day_of_week}
                            facilityId={facilityId}
                            hour={hour}
                        />
                    ))
                )}
            </div>
        </section>
    );
}

function HourRow({ facilityId, hour }) {
    const { data, setData, patch, processing, errors } = useForm({
        is_closed: hour.is_closed,
        opens_at: hour.opens_at ?? '08:00',
        closes_at: hour.closes_at ?? '17:00',
    });

    const submit = (event) => {
        event.preventDefault();

        patch(
            route('admin.facilities.hours.update', {
                facility: facilityId,
                day: hour.day_of_week,
            }),
            { preserveScroll: true },
        );
    };

    return (
        <form
            onSubmit={submit}
            className="grid gap-3 rounded-xl border border-[#E2E8F0] p-3 sm:grid-cols-[8rem_1fr_1fr_auto] sm:items-end"
        >
            <div>
                <p className="text-sm font-semibold text-[#0F172A]">
                    {hour.day_label}
                </p>
                <label className="mt-1 flex items-center gap-2 text-xs text-[#475569]">
                    <input
                        type="checkbox"
                        checked={data.is_closed}
                        onChange={(event) =>
                            setData('is_closed', event.target.checked)
                        }
                        className="rounded border-[#E2E8F0] text-[#1D4ED8]"
                    />
                    Tutup
                </label>
            </div>

            <div>
                <label
                    htmlFor={`opens-${hour.day_of_week}`}
                    className="block text-xs font-medium text-[#475569]"
                >
                    Buka
                </label>
                <input
                    id={`opens-${hour.day_of_week}`}
                    type="time"
                    value={data.opens_at}
                    disabled={data.is_closed}
                    onChange={(event) => setData('opens_at', event.target.value)}
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm disabled:bg-slate-100 disabled:text-slate-400"
                />
            </div>

            <div>
                <label
                    htmlFor={`closes-${hour.day_of_week}`}
                    className="block text-xs font-medium text-[#475569]"
                >
                    Tutup
                </label>
                <input
                    id={`closes-${hour.day_of_week}`}
                    type="time"
                    value={data.closes_at}
                    disabled={data.is_closed}
                    onChange={(event) => setData('closes_at', event.target.value)}
                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm disabled:bg-slate-100 disabled:text-slate-400"
                />
            </div>

            <button
                type="submit"
                disabled={processing}
                className="rounded-lg bg-[#0F172A] px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60"
            >
                {processing ? 'Menyimpan…' : 'Simpan'}
            </button>

            {(errors.opens_at || errors.closes_at || errors.is_closed) && (
                <div className="sm:col-span-4">
                    <InputError
                        message={
                            errors.opens_at ||
                            errors.closes_at ||
                            errors.is_closed
                        }
                    />
                </div>
            )}

            {hour.is_overnight && (
                <p className="text-xs font-medium text-[#B45309] sm:col-span-4">
                    Overnight: operasional berlanjut ke hari berikutnya.
                </p>
            )}
        </form>
    );
}
