import FacilityImageManager from '@/Components/FacilityImageManager';
import InputError from '@/Components/InputError';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import BlackoutManager from './Partials/BlackoutManager';
import OperatingHoursForm from './Partials/OperatingHoursForm';

const OVERRIDE_FIELDS = [
    {
        field: 'buffer_minutes',
        label: 'Buffer (menit)',
        defaultKey: 'default_buffer_minutes',
        hint: 'Jeda pembersihan sebelum dan sesudah pemakaian.',
    },
    {
        field: 'min_duration_minutes',
        label: 'Durasi minimum (menit)',
        defaultKey: 'default_min_duration_minutes',
        hint: 'Batas bawah lama pemakaian.',
    },
    {
        field: 'max_duration_minutes',
        label: 'Durasi maksimum (menit)',
        defaultKey: 'default_max_duration_minutes',
        hint: 'Batas atas lama pemakaian.',
    },
    {
        field: 'min_notice_hours',
        label: 'Notice minimum (jam)',
        defaultKey: 'default_min_notice_hours',
        hint: 'Jarak minimum antara pemesanan dan waktu pakai.',
    },
    {
        field: 'max_advance_days',
        label: 'Maksimal maju (hari)',
        defaultKey: 'default_max_advance_days',
        hint: 'Seberapa jauh tanggal yang boleh dipesan.',
    },
    {
        field: 'weekly_quota',
        label: 'Kuota mingguan',
        defaultKey: 'default_weekly_quota',
        hint: 'Maksimal reservasi per user per minggu.',
    },
];

export default function FacilityForm({
    facility,
    buildings,
    types,
    hours,
    blackouts,
    images,
    amenityOptions = [],
}) {
    const isEdit = Boolean(facility);

    const {
        data,
        setData,
        post,
        patch,
        processing,
        errors,
        transform,
    } = useForm({
        building_id: facility?.building_id ?? '',
        facility_type_id: facility?.facility_type_id ?? '',
        code: facility?.code ?? '',
        name: facility?.name ?? '',
        description: facility?.description ?? '',
        amenities: facility?.amenities ?? [],
        capacity: facility?.capacity ?? 30,
        buffer_minutes: facility?.buffer_minutes ?? '',
        min_duration_minutes: facility?.min_duration_minutes ?? '',
        max_duration_minutes: facility?.max_duration_minutes ?? '',
        min_notice_hours: facility?.min_notice_hours ?? '',
        max_advance_days: facility?.max_advance_days ?? '',
        weekly_quota: facility?.weekly_quota ?? '',
        requires_approval:
            facility?.requires_approval === null ||
            facility?.requires_approval === undefined
                ? ''
                : facility.requires_approval
                  ? '1'
                  : '0',
        requires_attachment:
            facility?.requires_attachment === null ||
            facility?.requires_attachment === undefined
                ? ''
                : facility.requires_attachment
                  ? '1'
                  : '0',
        is_active: facility?.is_active ?? true,
    });
    useFocusFirstError(errors);

    const selectedType = types.find(
        (type) => String(type.id) === String(data.facility_type_id),
    );

    const toggleAmenity = (value) => {
        const current = Array.isArray(data.amenities) ? data.amenities : [];
        const exists = current.includes(value);
        setData(
            'amenities',
            exists
                ? current.filter((item) => item !== value)
                : [...current, value],
        );
    };

    const submit = (event) => {
        event.preventDefault();

        transform((values) => ({
            ...values,
            ...Object.fromEntries(
                OVERRIDE_FIELDS.map((field) => [
                    field.field,
                    values[field.field] === '' || values[field.field] === null
                        ? null
                        : Number(values[field.field]),
                ]),
            ),
            requires_approval:
                values.requires_approval === ''
                    ? null
                    : values.requires_approval === '1',
            requires_attachment:
                values.requires_attachment === ''
                    ? null
                    : values.requires_attachment === '1',
        }));

        if (isEdit) {
            patch(route('admin.facilities.update', facility.id));
        } else {
            post(route('admin.facilities.store'));
        }
    };

    return (
        <>
            <Head title={isEdit ? 'Edit Fasilitas' : 'Fasilitas Baru'} />

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link
                        href={route('admin.facilities.index')}
                        className="text-sm font-medium text-[#1D4ED8] hover:text-[#1E40AF]"
                    >
                        ← Kembali ke daftar fasilitas
                    </Link>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        {isEdit ? facility.name : 'Fasilitas baru'}
                    </h1>
                    {isEdit && (
                        <p className="text-sm text-[#475569]">
                            {facility.code} · {facility.building?.name} ·{' '}
                            {facility.type?.name}
                        </p>
                    )}
                </div>
            </div>

           <form onSubmit={submit} className="space-y-5" noValidate>
                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Data fasilitas
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="building_id"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Gedung
                            </label>
                            <select
                                id="building_id"
                                value={data.building_id}
                                onChange={(event) =>
                                    setData('building_id', event.target.value)
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            >
                                <option value="">Pilih gedung</option>
                                {buildings.map((building) => (
                                    <option key={building.id} value={building.id}>
                                        {building.code} — {building.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.building_id}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="facility_type_id"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Tipe fasilitas
                            </label>
                            <select
                                id="facility_type_id"
                                value={data.facility_type_id}
                                onChange={(event) =>
                                    setData(
                                        'facility_type_id',
                                        event.target.value,
                                    )
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            >
                                <option value="">Pilih tipe</option>
                                {types.map((type) => (
                                    <option key={type.id} value={type.id}>
                                        {type.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.facility_type_id}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="code"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Kode
                            </label>
                            <input
                                id="code"
                                type="text"
                                value={data.code}
                                onChange={(event) =>
                                    setData('code', event.target.value)
                                }
                                maxLength={20}
                                required
                                aria-invalid={errors.code ? 'true' : undefined}
                                aria-describedby={
                                    errors.code
                                        ? 'code-hint code-error'
                                        : 'code-hint'
                                        }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm uppercase focus:border-[#1D4ED8] focus:outline-none"
                            />
                           <p id="code-hint" className="mt-1 text-xs text-[#475569]">
                                Unik per gedung. Huruf kapital, angka, dan
                                tanda hubung.
                            </p>
                            <InputError
                                id="code-error"
                                message={errors.code}
                                className="mt-1"
                            />
                        </div>

                                                <div>
                            <label
                                htmlFor="capacity"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Kapasitas (orang)
                            </label>

                            <input
                                id="capacity"
                                type="number"
                                min={1}
                                max={1000}
                                value={data.capacity}
                                onChange={(event) =>
                                    setData('capacity', event.target.value)
                                }
                                required
                                aria-invalid={errors.capacity ? 'true' : undefined}
                                aria-describedby={
                                    errors.capacity
                                        ? 'capacity-error'
                                        : undefined
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />

                            <InputError
                                id="capacity-error"
                                message={errors.capacity}
                                className="mt-1"
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <label
                                htmlFor="name"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Nama fasilitas
                            </label>
                            <input
                            id="name"
                            type="text"
                            value={data.name}
                            onChange={(event) =>
                                setData('name', event.target.value)
                            }
                            maxLength={120}
                            required
                            aria-invalid={errors.name ? 'true' : undefined}
                            aria-describedby={
                                errors.name ? 'name-error' : undefined
                            }
                            className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                        />
                        <InputError
                            id="name-error"
                            message={errors.name}
                            className="mt-1"/>
                        </div>

                        <div className="sm:col-span-2">
                            <label
                                htmlFor="description"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Deskripsi
                            </label>
                            <textarea
                                id="description"
                                rows={3}
                                value={data.description}
                                onChange={(event) =>
                                    setData('description', event.target.value)
                                }
                                maxLength={1000}
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            />
                            <InputError
                                message={errors.description}
                                className="mt-1"
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <span className="block text-sm font-medium text-[#0F172A]">
                                Perlengkapan / Amenitas Ruangan
                            </span>
                            <p className="mt-0.5 text-xs text-[#475569]">
                                Pilih perlengkapan yang tersedia agar pengguna
                                dapat memfilter ruangan di katalog.
                            </p>
                            <div className="mt-2.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                {amenityOptions.map((option) => {
                                    const checked = (
                                        data.amenities ?? []
                                    ).includes(option.value);
                                    return (
                                        <label
                                            key={option.value}
                                            className={`flex cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2 text-xs font-medium transition ${
                                                checked
                                                    ? 'border-[#1D4ED8] bg-[#EFF6FF] text-[#1E3A8A]'
                                                    : 'border-[#E2E8F0] bg-white text-[#334155] hover:border-[#CBD5E1]'
                                            }`}
                                        >
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                onChange={() =>
                                                    toggleAmenity(option.value)
                                                }
                                                className="h-4 w-4 rounded border-[#CBD5E1] text-[#1D4ED8] focus:ring-[#1D4ED8]"
                                            />
                                            <span>{option.label}</span>
                                        </label>
                                    );
                                })}
                            </div>
                            <InputError
                                message={
                                    errors.amenities || errors['amenities.0']
                                }
                                className="mt-1"
                            />
                        </div>
                    </div>
                </section>

                <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
                    <h2 className="text-base font-bold text-[#0F172A]">
                        Aturan booking
                    </h2>
                    <p className="mt-1 text-sm text-[#475569]">
                        Kosongkan untuk mengikuti default tipe fasilitas.
                        {selectedType && (
                            <>
                                {' '}
                                Default {selectedType.name}: buffer{' '}
                                {selectedType.default_buffer_minutes} menit,
                                durasi{' '}
                                {selectedType.default_min_duration_minutes}–
                                {selectedType.default_max_duration_minutes}{' '}
                                menit, notice{' '}
                                {selectedType.default_min_notice_hours} jam,
                                advance{' '}
                                {selectedType.default_max_advance_days} hari,
                                kuota {selectedType.default_weekly_quota}.
                            </>
                        )}
                    </p>

                    <div className="mt-4 grid gap-4 sm:grid-cols-3">
                        {OVERRIDE_FIELDS.map((field) => (
                            <div key={field.field}>
                                <label
                                    htmlFor={field.field}
                                    className="block text-sm font-medium text-[#0F172A]"
                                >
                                    {field.label}
                                </label>
                                <input
                                    id={field.field}
                                    type="number"
                                    min={0}
                                    value={data[field.field]}
                                    placeholder={
                                        selectedType
                                            ? `Default ${selectedType[field.defaultKey]}`
                                            : 'Ikuti default'
                                    }
                                    onChange={(event) =>
                                        setData(
                                            field.field,
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                                />
                                <p className="mt-1 text-xs text-[#475569]">
                                    {field.hint}
                                </p>
                                <InputError
                                    message={errors[field.field]}
                                    className="mt-1"
                                />
                            </div>
                        ))}

                        <div>
                            <label
                                htmlFor="requires_approval"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Butuh approval
                            </label>
                            <select
                                id="requires_approval"
                                value={data.requires_approval}
                                onChange={(event) =>
                                    setData(
                                        'requires_approval',
                                        event.target.value,
                                    )
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            >
                                <option value="">Ikuti default</option>
                                <option value="1">Ya</option>
                                <option value="0">Tidak</option>
                            </select>
                            <InputError
                                message={errors.requires_approval}
                                className="mt-1"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="requires_attachment"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Wajib lampiran
                            </label>
                            <select
                                id="requires_attachment"
                                value={data.requires_attachment}
                                onChange={(event) =>
                                    setData(
                                        'requires_attachment',
                                        event.target.value,
                                    )
                                }
                                className="mt-1 block w-full rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                            >
                                <option value="">
                                    Ikuti default tipe fasilitas
                                </option>
                                <option value="1">Wajib lampiran</option>
                                <option value="0">Opsional</option>
                            </select>
                            {selectedType && (
                                <p className="mt-1 text-xs text-[#475569]">
                                    Default {selectedType.name}:{' '}
                                    {selectedType.requires_attachment
                                        ? 'wajib lampiran'
                                        : 'opsional'}
                                    .
                                </p>
                            )}
                            <InputError
                                message={errors.requires_attachment}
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
                        Fasilitas aktif dan tampil di katalog publik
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
                              : 'Buat fasilitas'}
                    </button>
                    <Link
                        href={route('admin.facilities.index')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                    >
                        Batal
                    </Link>
                </div>
            </form>

            {isEdit && (
                <div className="mt-6 space-y-5">
                    <OperatingHoursForm facilityId={facility.id} hours={hours} />
                    <BlackoutManager
                        facilityId={facility.id}
                        blackouts={blackouts}
                    />
                    <FacilityImageManager
                        facilityId={facility.id}
                        images={images}
                    />
                </div>
            )}
        </>
    );
}

FacilityForm.layout = renderAppLayout;
