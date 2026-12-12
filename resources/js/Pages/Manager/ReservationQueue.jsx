import BadgeStatus from '@/Components/BadgeStatus';
import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import { renderAppLayout } from '@/Layouts/AppLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function ReservationQueue({
    reservations,
    assignedFacilities = [],
    filters = { status: 'pending', facility_id: '', date: '', q: '' },
    statusOptions = [],
}) {
    const pageErrors = usePage().props.errors ?? {};
    const [status, setStatus] = useState(filters.status ?? 'pending');
    const [facilityId, setFacilityId] = useState(filters.facility_id ?? '');
    const [date, setDate] = useState(filters.date ?? '');
    const [search, setSearch] = useState(filters.q ?? '');
    const [approveTarget, setApproveTarget] = useState(null);
    const [rejectTarget, setRejectTarget] = useState(null);

    const approveForm = useForm({ notes: '' });
    const rejectForm = useForm({ reason: '' });

    const applyFilters = (event) => {
        event.preventDefault();
        router.get(
            route('manager.reservations.index'),
            {
                status: status || 'pending',
                facility_id: facilityId || undefined,
                date: date || undefined,
                q: search.trim() || undefined,
            },
            {
                only: ['reservations', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const hasActiveFilters =
        search.trim() !== '' ||
        facilityId !== '' ||
        date !== '' ||
        (status || 'pending') !== 'pending';

    const resetFilters = () => {
        setSearch('');
        setStatus('pending');
        setFacilityId('');
        setDate('');
        router.get(
            route('manager.reservations.index'),
            { status: 'pending' },
            {
                only: ['reservations', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const submitApprove = (event) => {
        event.preventDefault();

        if (!approveTarget || approveForm.processing) {
            return;
        }

        approveForm.post(
            route('manager.reservations.approve', approveTarget.id),
            {
                preserveScroll: true,
                onSuccess: () => {
                    approveForm.reset();
                    setApproveTarget(null);
                },
            },
        );
    };

    const submitReject = (event) => {
        event.preventDefault();

        if (!rejectTarget || rejectForm.processing) {
            return;
        }

        rejectForm.post(
            route('manager.reservations.reject', rejectTarget.id),
            {
                preserveScroll: true,
                onSuccess: () => {
                    rejectForm.reset();
                    setRejectTarget(null);
                },
            },
        );
    };

    const items = reservations?.data ?? [];
    const links = reservations?.links ?? [];

    return (
        <>
            <Head title="Antrean Approval Manager" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <nav className="text-xs font-medium text-[#475569]">
                        <Link
                            href={route('manager.index')}
                            className="text-[#0F766E] hover:text-teal-900"
                        >
                            Dashboard Manager
                        </Link>{' '}
                        / Antrean Approval
                    </nav>
                    <h1 className="mt-1 text-2xl font-bold text-[#0F172A]">
                        Antrean Reservasi
                    </h1>
                    <p className="mt-1 text-sm text-[#475569]">
                        Setiap persetujuan otomatis mengulang pemeriksaan
                        kapasitas, blackout, dan konflik jadwal.
                    </p>
                </div>

                <div className="flex gap-2">
                    <Link
                        href={route('manager.calendar.index')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                    >
                        Kalender
                    </Link>
                    <Link
                        href={route('manager.blackouts.index')}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                    >
                        Blackout
                    </Link>
                </div>
            </div>

            {pageErrors.booking && (
                <div
                    role="alert"
                    className="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-[#B91C1C]"
                >
                    <p className="font-semibold">
                        Approval dibatalkan karena konflik terdeteksi
                    </p>
                    <p className="mt-1">{pageErrors.booking}</p>
                    <button
                        type="button"
                        onClick={() =>
                            router.reload({ only: ['reservations', 'filters'] })
                        }
                        className="mt-3 rounded-lg bg-[#B91C1C] px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-800"
                    >
                        Segarkan Antrean
                    </button>
                </div>
            )}

            <form
                onSubmit={applyFilters}
                className="mt-5 grid gap-3 rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-sm sm:grid-cols-4"
            >
                <div className="sm:col-span-4">
                    <label
                        htmlFor="queue_search"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Pencarian
                    </label>
                    <input
                        id="queue_search"
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari kode RSV, nama, NIM/NIP, atau keperluan..."
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                    />
                </div>

                <div>
                    <label
                        htmlFor="queue_status"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Status
                    </label>
                    <select
                        id="queue_status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                    >
                        {statusOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>

                <div>
                    <label
                        htmlFor="queue_facility"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Fasilitas
                    </label>
                    <select
                        id="queue_facility"
                        value={facilityId}
                        onChange={(e) => setFacilityId(e.target.value)}
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                    >
                        <option value="">Semua fasilitas ter-assign</option>
                        {assignedFacilities.map((facility) => (
                            <option key={facility.id} value={facility.id}>
                                {facility.name}
                            </option>
                        ))}
                    </select>
                </div>

                <div>
                    <label
                        htmlFor="queue_date"
                        className="block text-xs font-medium text-[#475569]"
                    >
                        Tanggal layanan
                    </label>
                    <input
                        id="queue_date"
                        type="date"
                        value={date}
                        onChange={(e) => setDate(e.target.value)}
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#1D4ED8] focus:ring-[#1D4ED8]"
                    />
                </div>

                <div className="flex items-end gap-2">
                    <button
                        type="submit"
                        className="flex-1 rounded-lg bg-[#0F172A] px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800"
                    >
                        Terapkan Filter
                    </button>
                    {hasActiveFilters && (
                        <button
                            type="button"
                            onClick={resetFilters}
                            className="shrink-0 rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                        >
                            Reset
                        </button>
                    )}
                </div>
            </form>

            {items.length === 0 ? (
                <div className="mt-6 rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-10 text-center">
                    <p className="text-base font-bold text-[#0F172A]">
                        Tidak ada reservasi dalam antrean
                    </p>
                    <p className="mt-1 text-sm text-[#475569]">
                        Ubah filter status/fasilitas atau tunggu pengajuan baru.
                    </p>
                </div>
            ) : (
                <div className="mt-6 space-y-3">
                    {items.map((item) => (
                        <article
                            key={item.id}
                            className="cv-auto rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-mono text-xs font-semibold text-[#475569]">
                                            {item.code}
                                        </span>
                                        <BadgeStatus
                                            status={item.status}
                                            label={item.status_label}
                                        />
                                    </div>
                                    <h2 className="mt-1 text-lg font-bold text-[#0F172A]">
                                        {item.resource_name}
                                    </h2>
                                    <p className="text-xs text-[#475569]">
                                        Pemohon:{' '}
                                        <strong className="text-[#0F172A]">
                                            {item.user.name}
                                        </strong>{' '}
                                        ({item.user.email})
                                        {item.user.phone
                                            ? ` · ${item.user.phone}`
                                            : ''}
                                    </p>
                                    {(item.user.recent_no_show_count ?? 0) > 0 && (
                                        <span className="mt-1.5 inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-[#B91C1C]">
                                            No-show 30 hr:{' '}
                                            {item.user.recent_no_show_count}
                                        </span>
                                    )}
                                    <p className="mt-1 text-sm font-medium text-[#0F172A]">
                                        {item.service_date_label} ·{' '}
                                        {item.time_range_label} ·{' '}
                                        {item.participant_count}
                                        {item.facility_capacity
                                            ? `/${item.facility_capacity}`
                                            : ''}{' '}
                                        orang
                                    </p>
                                    {item.purpose && (
                                        <p className="mt-1 text-xs text-[#475569]">
                                            Tujuan: {item.purpose}
                                        </p>
                                    )}
                                    {item.attachment && (
                                        <p className="mt-1.5">
                                            <a
                                                href={
                                                    item.attachment.preview_url
                                                }
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-100"
                                            >
                                                <svg
                                                    aria-hidden="true"
                                                    className="h-3.5 w-3.5"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="2"
                                                    strokeLinecap="round"
                                                    strokeLinejoin="round"
                                                >
                                                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                                                    <rect
                                                        x="8"
                                                        y="2"
                                                        width="8"
                                                        height="4"
                                                        rx="1"
                                                    />
                                                </svg>
                                                <span>
                                                    Lihat Lampiran (
                                                    {item.attachment.is_pdf
                                                        ? 'PDF'
                                                        : item.attachment
                                                              .mime_type ===
                                                            'image/png'
                                                          ? 'PNG'
                                                          : 'JPG'}
                                                    {item.attachment
                                                        .size_label
                                                        ? ` · ${item.attachment.size_label}`
                                                        : ''}
                                                    )
                                                </span>
                                            </a>
                                        </p>
                                    )}
                                </div>

                                <div className="flex flex-wrap items-center gap-2">
                                    {item.status === 'pending' && (
                                        <>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    approveForm.reset();
                                                    approveForm.clearErrors();
                                                    setApproveTarget(item);
                                                }}
                                                className="rounded-lg bg-[#15803D] px-4 py-2 text-xs font-semibold text-white transition hover:bg-green-800"
                                            >
                                                Setujui
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    rejectForm.reset();
                                                    rejectForm.clearErrors();
                                                    setRejectTarget(item);
                                                }}
                                                className="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-[#B91C1C] transition hover:bg-red-100"
                                            >
                                                Tolak
                                            </button>
                                        </>
                                    )}
                                    <Link
                                        href={route('bookings.show', item.id)}
                                        className="rounded-lg border border-[#E2E8F0] px-3 py-2 text-xs font-semibold text-[#0F172A] hover:bg-slate-50"
                                    >
                                        Detail
                                    </Link>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}

            {links.length > 3 && (
                <nav
                    aria-label="Navigasi halaman antrean"
                    className="mt-5 flex flex-wrap items-center justify-center gap-1"
                >
                    {links.map((link, index) => (
                        <Link
                            key={index}
                            href={link.url ?? '#'}
                            only={['reservations', 'filters']}
                            preserveState
                            preserveScroll
                            className={`rounded-lg px-3 py-1.5 text-xs font-semibold ${
                                link.active
                                    ? 'bg-[#1D4ED8] text-white'
                                    : link.url
                                      ? 'border border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50'
                                      : 'cursor-not-allowed text-slate-300'
                            }`}
                        >
                            {link.label
                                .replace(/&laquo;/g, '«')
                                .replace(/&raquo;/g, '»')}
                        </Link>
                    ))}
                </nav>
            )}

            <Modal
                show={approveTarget !== null}
                maxWidth="md"
                onClose={() => !approveForm.processing && setApproveTarget(null)}
            >
                <form onSubmit={submitApprove} className="p-6">
                    <h2 className="text-lg font-bold text-[#0F172A]">
                        Setujui Reservasi {approveTarget?.code}
                    </h2>
                    <p className="mt-1 text-sm text-[#475569]">
                        Periksa ringkasan berikut sebelum menyetujui reservasi.
                        Catatan bersifat opsional dan akan dikirim ke pemohon.
                    </p>

                    {approveTarget && (
                        <dl className="mt-4 space-y-1.5 rounded-lg bg-slate-50 p-3 text-sm text-[#475569]">
                            <div className="flex flex-wrap gap-1">
                                <dt className="font-medium">Kode:</dt>
                                <dd className="font-mono font-semibold text-[#0F172A]">
                                    {approveTarget.code}
                                </dd>
                            </div>
                            <div className="flex flex-wrap gap-1">
                                <dt className="font-medium">Ruangan:</dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {approveTarget.resource_name}
                                </dd>
                            </div>
                            <div className="flex flex-wrap gap-1">
                                <dt className="font-medium">Jadwal:</dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {approveTarget.service_date_label} ·{' '}
                                    {approveTarget.time_range_label}
                                </dd>
                            </div>
                            <div className="flex flex-wrap gap-1">
                                <dt className="font-medium">Pemohon:</dt>
                                <dd className="font-semibold text-[#0F172A]">
                                    {approveTarget.user.name} (
                                    {approveTarget.user.email})
                                </dd>
                            </div>
                        </dl>
                    )}

                    <div className="mt-4">
                        <label
                            htmlFor="approve_notes"
                            className="block text-sm font-medium text-[#0F172A]"
                        >
                            Catatan Persetujuan{' '}
                            <span className="text-xs font-normal text-[#475569]">
                                (opsional)
                            </span>
                        </label>
                        <textarea
                            id="approve_notes"
                            rows="3"
                            maxLength={500}
                            value={approveForm.data.notes}
                            onChange={(e) =>
                                approveForm.setData('notes', e.target.value)
                            }
                            placeholder="Contoh: Ambil kunci di loket BAUK 15 menit sebelum acara."
                            className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#15803D] focus:ring-[#15803D]"
                        />
                        <InputError
                            message={approveForm.errors.notes}
                            className="mt-1"
                        />
                    </div>

                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setApproveTarget(null)}
                            className="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={approveForm.processing}
                            className="rounded-lg bg-[#15803D] px-4 py-2 text-sm font-semibold text-white hover:bg-green-800 disabled:opacity-50"
                        >
                            {approveForm.processing
                                ? 'Memproses…'
                                : 'Konfirmasi Persetujuan'}
                        </button>
                    </div>
                </form>
            </Modal>

            <Modal
                show={rejectTarget !== null}
                maxWidth="md"
                onClose={() => !rejectForm.processing && setRejectTarget(null)}
            >
                <form onSubmit={submitReject} className="p-6">
                    <h2 className="text-lg font-bold text-[#0F172A]">
                        Tolak Reservasi {rejectTarget?.code}
                    </h2>
                    <p className="mt-1 text-sm text-[#475569]">
                        Berikan alasan penolakan yang jelas untuk pemohon.
                    </p>

                    <div className="mt-4">
                        <label
                            htmlFor="reject_reason"
                            className="block text-sm font-medium text-[#0F172A]"
                        >
                            Alasan penolakan{' '}
                            <span className="text-[#B91C1C]">*</span>
                        </label>
                        <textarea
                            id="reject_reason"
                            rows="3"
                            required
                            minLength={5}
                            maxLength={255}
                            value={rejectForm.data.reason}
                            onChange={(e) =>
                                rejectForm.setData('reason', e.target.value)
                            }
                            placeholder="Contoh: Ruangan dipakai kegiatan fakultas yang sudah terjadwal."
                            className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#B91C1C] focus:ring-[#B91C1C]"
                        />
                        <InputError
                            message={rejectForm.errors.reason}
                            className="mt-1"
                        />
                    </div>

                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => setRejectTarget(null)}
                            className="rounded-lg border border-[#E2E8F0] px-4 py-2 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={
                                rejectForm.processing ||
                                rejectForm.data.reason.trim().length < 5
                            }
                            className="rounded-lg bg-[#B91C1C] px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-50"
                        >
                            {rejectForm.processing
                                ? 'Memproses…'
                                : 'Konfirmasi Penolakan'}
                        </button>
                    </div>
                </form>
            </Modal>
        </>
    );
}

ReservationQueue.layout = renderAppLayout;
