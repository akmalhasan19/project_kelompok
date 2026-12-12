import InputError from '@/Components/InputError';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import CanteenBlackouts from './Partials/CanteenBlackouts';
import CanteenSlots from './Partials/CanteenSlots';
import CanteenTables from './Partials/CanteenTables';

export default function CanteenForm({
    canteen,
    tables,
    slots,
    defaults,
    staff = [],
    staffOptions = [],
    blackouts = [],
}) {
    const isEdit = Boolean(canteen);

    const { data, setData, post, patch, processing, errors } = useForm({
        code: canteen?.code ?? '',
        name: canteen?.name ?? '',
        location: canteen?.location ?? '',
        open_time: canteen?.open_time ?? defaults.open_time,
        close_time: canteen?.close_time ?? defaults.close_time,
        no_show_grace_minutes:
            canteen?.no_show_grace_minutes ?? defaults.no_show_grace_minutes,
        auto_release_before_minutes:
            canteen?.auto_release_before_minutes ??
            defaults.auto_release_before_minutes,
        is_active: canteen?.is_active ?? true,
        staff_ids: staff.map((member) => member.id),
    });

    const submit = (event) => {
        event.preventDefault();

        if (isEdit) {
            patch(route('admin.canteens.update', canteen.id));
        } else {
            post(route('admin.canteens.store'));
        }
    };

    return (
        <>
            <Head title={isEdit ? 'Edit Kantin' : 'Kantin Baru'} />

            <div className="mb-4">
                <Link
                    href={route('admin.canteens.index')}
                    className="text-sm font-medium text-[#1D4ED8] hover:text-[#1E40AF]"
                >
                    ← Kembali ke daftar kantin
                </Link>
                <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                    {isEdit ? canteen.name : 'Kantin baru'}
                </h1>
                {isEdit && (
                    <p className="text-sm text-[#475569]">
                        {canteen.code} · {canteen.location ?? 'Tanpa lokasi'}
                    </p>
                )}
            </div>

            <form onSubmit={submit} className="space-y-5">
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Data kantin
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="canteen-code"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Kode
                            </label>
                            <input
                                id="canteen-code"
                                type="text"
                                value={data.code}
                                onChange={(event) =>
                                    setData('code', event.target.value)
                                }
                                maxLength={20}
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm uppercase focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError message={errors.code} className="mt-1" />
                        </div>

                        <div>
                            <label
                                htmlFor="canteen-name"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Nama kantin
                            </label>
                            <input
                                id="canteen-name"
                                type="text"
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                maxLength={120}
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError message={errors.name} className="mt-1" />
                        </div>

                        <div className="sm:col-span-2">
                            <label
                                htmlFor="canteen-location"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Lokasi
                            </label>
                            <input
                                id="canteen-location"
                                type="text"
                                value={data.location}
                                onChange={(event) =>
                                    setData('location', event.target.value)
                                }
                                maxLength={255}
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.location}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="canteen-open"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Jam buka
                            </label>
                            <input
                                id="canteen-open"
                                type="time"
                                value={data.open_time}
                                onChange={(event) =>
                                    setData('open_time', event.target.value)
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.open_time}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="canteen-close"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Jam tutup
                            </label>
                            <input
                                id="canteen-close"
                                type="time"
                                value={data.close_time}
                                onChange={(event) =>
                                    setData('close_time', event.target.value)
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.close_time}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="canteen-grace"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Grace no-show (menit)
                            </label>
                            <input
                                id="canteen-grace"
                                type="number"
                                min={0}
                                max={120}
                                value={data.no_show_grace_minutes}
                                onChange={(event) =>
                                    setData(
                                        'no_show_grace_minutes',
                                        event.target.value,
                                    )
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.no_show_grace_minutes}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="canteen-auto-release"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Auto release sebelum (menit)
                            </label>
                            <input
                                id="canteen-auto-release"
                                type="number"
                                min={0}
                                max={120}
                                value={data.auto_release_before_minutes}
                                onChange={(event) =>
                                    setData(
                                        'auto_release_before_minutes',
                                        event.target.value,
                                    )
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.auto_release_before_minutes}
                                className="mt-1"
                            />
                        </div>
                    </div>

                    <label className="mt-4 flex items-center gap-2 text-sm font-medium text-[#0F172A]">
                        <input
                            type="checkbox"
                            checked={data.is_active}
                            onChange={(event) =>
                                setData('is_active', event.target.checked)
                            }
                            className="rounded border-[#E2E8F0] text-[#1D4ED8]"
                        />
                        Kantin aktif dan tampil di katalog publik
                    </label>
                </section>

                {isEdit && (
                    <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Penjaga kantin
                        </h2>
                        <p className="mt-1 text-sm text-[#475569]">
                            Pilih akun CanteenStaff yang bertugas memverifikasi
                            QR Pass di kantin ini.
                        </p>

                        {staffOptions.length === 0 ? (
                            <p className="mt-3 rounded-lg border border-dashed border-[#E2E8F0] bg-slate-50 px-3 py-2 text-sm text-[#475569]">
                                Belum ada akun penjaga kantin. Tambahkan user
                                ber-role CanteenStaff terlebih dahulu.
                            </p>
                        ) : (
                            <div className="mt-4 grid gap-2 sm:grid-cols-2">
                                {staffOptions.map((option) => (
                                    <label
                                        key={option.id}
                                        className="flex items-start gap-3 rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={data.staff_ids.includes(
                                                option.id,
                                            )}
                                            onChange={(event) => {
                                                const next = event.target
                                                    .checked
                                                    ? [
                                                          ...data.staff_ids,
                                                          option.id,
                                                      ]
                                                    : data.staff_ids.filter(
                                                          (id) =>
                                                              id !== option.id,
                                                      );

                                                setData('staff_ids', next);
                                            }}
                                            className="mt-0.5 rounded border-[#E2E8F0] text-[#1D4ED8]"
                                        />
                                        <span>
                                            <span className="block font-medium text-[#0F172A]">
                                                {option.name}
                                            </span>
                                            <span className="block text-xs text-[#475569]">
                                                {option.email}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                            </div>
                        )}
                        <InputError
                            message={errors.staff_ids}
                            className="mt-2"
                        />
                    </section>
                )}

                <div className="flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-[#1D4ED8] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1E40AF] disabled:opacity-60"
                    >
                        {processing
                            ? 'Menyimpan…'
                            : isEdit
                              ? 'Simpan perubahan'
                              : 'Buat kantin'}
                    </button>
                    <Link
                        href={route('admin.canteens.index')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                </div>
            </form>

            {isEdit && (
                <div className="mt-6 space-y-5">
                    <CanteenTables canteenId={canteen.id} tables={tables} />
                    <CanteenSlots
                        canteenId={canteen.id}
                        slots={slots}
                        defaultDuration={defaults.slot_duration}
                    />
                    <CanteenBlackouts
                        canteenId={canteen.id}
                        blackouts={blackouts}
                    />
                </div>
            )}
        </>
    );
}

CanteenForm.layout = renderAppLayout;
