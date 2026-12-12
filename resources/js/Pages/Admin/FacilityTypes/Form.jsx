import InputError from '@/Components/InputError';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const RULE_FIELDS = [
    {
        key: 'default_buffer_minutes',
        label: 'Buffer sebelum mulai (menit)',
        min: 0,
        max: 240,
    },
    {
        key: 'default_min_duration_minutes',
        label: 'Durasi minimum (menit)',
        min: 15,
        max: 480,
    },
    {
        key: 'default_max_duration_minutes',
        label: 'Durasi maksimum (menit)',
        min: 15,
        max: 1440,
    },
    {
        key: 'default_min_notice_hours',
        label: 'Pemberitahuan minimum (jam)',
        min: 0,
        max: 168,
    },
    {
        key: 'default_max_advance_days',
        label: 'Maksimal hari ke depan (hari)',
        min: 1,
        max: 365,
    },
    {
        key: 'default_weekly_quota',
        label: 'Kuota mingguan (reservasi/minggu)',
        min: 0,
        max: 50,
    },
];

export default function FacilityTypeForm({ facilityType, defaults }) {
    const isEdit = Boolean(facilityType);

    const { data, setData, post, patch, processing, errors } = useForm({
        name: facilityType?.name ?? '',
        slug: facilityType?.slug ?? '',
        default_buffer_minutes:
            facilityType?.default_buffer_minutes ??
            defaults.default_buffer_minutes,
        default_min_duration_minutes:
            facilityType?.default_min_duration_minutes ??
            defaults.default_min_duration_minutes,
        default_max_duration_minutes:
            facilityType?.default_max_duration_minutes ??
            defaults.default_max_duration_minutes,
        default_min_notice_hours:
            facilityType?.default_min_notice_hours ??
            defaults.default_min_notice_hours,
        default_max_advance_days:
            facilityType?.default_max_advance_days ??
            defaults.default_max_advance_days,
        default_weekly_quota:
            facilityType?.default_weekly_quota ??
            defaults.default_weekly_quota,
        requires_approval:
            facilityType?.requires_approval ?? defaults.requires_approval,
        requires_attachment:
            facilityType?.requires_attachment ??
            defaults.requires_attachment ??
            false,
        is_active: facilityType?.is_active ?? defaults.is_active,
    });

    const submit = (event) => {
        event.preventDefault();

        if (isEdit) {
            patch(route('admin.facility-types.update', facilityType.id));
        } else {
            post(route('admin.facility-types.store'));
        }
    };

    return (
        <>
            <Head
                title={isEdit ? 'Edit Tipe Fasilitas' : 'Tipe Fasilitas Baru'}
            />

            <div className="mb-4">
                <Link
                    href={route('admin.facility-types.index')}
                    className="text-sm font-medium text-[#1D4ED8] hover:text-[#1E40AF]"
                >
                    ← Kembali ke daftar tipe fasilitas
                </Link>
                <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                    {isEdit ? facilityType.name : 'Tipe fasilitas baru'}
                </h1>
                {isEdit && (
                    <p className="text-sm text-[#475569]">
                        {facilityType.slug} · Strategi booking:{' '}
                        {facilityType.booking_strategy} (terkunci untuk tipe
                        fasilitas ruangan)
                    </p>
                )}
            </div>

            <form onSubmit={submit} className="space-y-5">
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Data tipe fasilitas
                    </h2>
                    <p className="mt-1 text-sm text-[#475569]">
                        Aturan default ini otomatis berlaku untuk fasilitas
                        bertipe ini yang belum memiliki override khusus.
                        Perubahan di sini tidak menimpa nilai override yang
                        sudah disimpan pada fasilitas.
                    </p>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="facility-type-name"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Nama tipe
                            </label>
                            <input
                                id="facility-type-name"
                                type="text"
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                maxLength={100}
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.name}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="facility-type-slug"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Slug
                            </label>
                            <input
                                id="facility-type-slug"
                                type="text"
                                value={data.slug}
                                onChange={(event) =>
                                    setData('slug', event.target.value)
                                }
                                maxLength={100}
                                placeholder="Kosongkan untuk dibuat otomatis dari nama"
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <p className="mt-1 text-xs text-[#64748B]">
                                Kosongkan untuk dibuat otomatis dari nama tipe.
                            </p>
                            <InputError
                                message={errors.slug}
                                className="mt-1"
                            />
                        </div>

                        {RULE_FIELDS.map((field) => (
                            <div key={field.key}>
                                <label
                                    htmlFor={`facility-type-${field.key}`}
                                    className="block text-sm font-medium text-[#0F172A]"
                                >
                                    {field.label}
                                </label>
                                <input
                                    id={`facility-type-${field.key}`}
                                    type="number"
                                    min={field.min}
                                    max={field.max}
                                    value={data[field.key]}
                                    onChange={(event) =>
                                        setData(field.key, event.target.value)
                                    }
                                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                                />
                                <InputError
                                    message={errors[field.key]}
                                    className="mt-1"
                                />
                            </div>
                        ))}
                    </div>

                    <div className="mt-4 space-y-2">
                        <label className="flex items-center gap-2 text-sm font-medium text-[#0F172A]">
                            <input
                                type="checkbox"
                                checked={data.requires_approval}
                                onChange={(event) =>
                                    setData(
                                        'requires_approval',
                                        event.target.checked,
                                    )
                                }
                                className="rounded border-[#E2E8F0] text-[#1D4ED8]"
                            />
                            Memerlukan persetujuan manager
                        </label>
                        <label className="flex items-center gap-2 text-sm font-medium text-[#0F172A]">
                            <input
                                type="checkbox"
                                checked={data.requires_attachment}
                                onChange={(event) =>
                                    setData(
                                        'requires_attachment',
                                        event.target.checked,
                                    )
                                }
                                className="rounded border-[#E2E8F0] text-[#1D4ED8]"
                            />
                            Wajibkan lampiran dokumen pendukung (surat
                            pengantar/proposal)
                        </label>
                        <label className="flex items-center gap-2 text-sm font-medium text-[#0F172A]">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(event) =>
                                    setData('is_active', event.target.checked)
                                }
                                className="rounded border-[#E2E8F0] text-[#1D4ED8]"
                            />
                            Tipe fasilitas aktif dan tampil di filter katalog
                            publik
                        </label>
                        <InputError
                            message={errors.requires_approval}
                            className="mt-1"
                        />
                        <InputError
                            message={errors.requires_attachment}
                            className="mt-1"
                        />
                        <InputError
                            message={errors.is_active}
                            className="mt-1"
                        />
                    </div>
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
                              : 'Buat tipe fasilitas'}
                    </button>
                    <Link
                        href={route('admin.facility-types.index')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                </div>
            </form>
        </>
    );
}

FacilityTypeForm.layout = renderAppLayout;
