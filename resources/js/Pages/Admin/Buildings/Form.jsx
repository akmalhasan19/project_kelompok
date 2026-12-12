import InputError from '@/Components/InputError';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function BuildingForm({ building }) {
    const isEdit = Boolean(building);

    const { data, setData, post, patch, processing, errors } = useForm({
        code: building?.code ?? '',
        name: building?.name ?? '',
        address: building?.address ?? '',
        is_active: building?.is_active ?? true,
    });

    const submit = (event) => {
        event.preventDefault();

        if (isEdit) {
            patch(route('admin.buildings.update', building.id));
        } else {
            post(route('admin.buildings.store'));
        }
    };

    return (
        <>
            <Head title={isEdit ? 'Edit Gedung' : 'Gedung Baru'} />

            <div className="mb-4">
                <Link
                    href={route('admin.buildings.index')}
                    className="text-sm font-medium text-[#1D4ED8] hover:text-[#1E40AF]"
                >
                    ← Kembali ke daftar gedung
                </Link>
                <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                    {isEdit ? building.name : 'Gedung baru'}
                </h1>
                {isEdit && (
                    <p className="text-sm text-[#475569]">
                        {building.code} · {building.address ?? 'Tanpa alamat'}
                    </p>
                )}
            </div>

            <form onSubmit={submit} className="space-y-5">
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Data gedung
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="building-code"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Kode
                            </label>
                            <input
                                id="building-code"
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
                                htmlFor="building-name"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Nama gedung
                            </label>
                            <input
                                id="building-name"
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
                                htmlFor="building-address"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Alamat <span className="text-[#64748B]">(opsional)</span>
                            </label>
                            <input
                                id="building-address"
                                type="text"
                                value={data.address}
                                onChange={(event) =>
                                    setData('address', event.target.value)
                                }
                                maxLength={255}
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.address}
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
                        Gedung aktif dan tampil di filter katalog publik
                    </label>
                </section>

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
                              : 'Buat gedung'}
                    </button>
                    <Link
                        href={route('admin.buildings.index')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                </div>
            </form>
        </>
    );
}

BuildingForm.layout = renderAppLayout;
