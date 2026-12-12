import { Head, Link } from '@inertiajs/react';
import { QRCodeSVG } from 'qrcode.react';

/**
 * Aturan cetak khusus lembar bukti persetujuan.
 *
 * `@page` tidak dapat dinyatakan lewat utility Tailwind, sedangkan sisanya
 * cukup memakai varian `print:` pada markup.
 */
const PRINT_STYLES = `
    @page {
        size: A4 portrait;
        margin: 14mm;
    }

    @media print {
        html,
        body {
            background: #ffffff !important;
        }

        * {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-pass-sheet {
            box-shadow: none !important;
            margin: 0 !important;
            max-width: none !important;
            width: 100% !important;
            padding: 0 !important;
        }
    }
`;

function valueOrDash(value) {
    return value === null || value === undefined || value === ''
        ? '—'
        : value;
}

function DetailRow({ label, children }) {
    return (
        <tr className="border-b border-slate-200 align-top">
            <th
                scope="row"
                className="w-40 py-2.5 pr-4 text-left align-top text-sm font-semibold text-slate-600 sm:w-48"
            >
                {label}
            </th>
            <td className="py-2.5 text-sm font-medium text-[#0F172A]">
                {children}
            </td>
        </tr>
    );
}

export default function PrintPass({ pass }) {
    const isCheckedIn = pass.status === 'checked_in';
    const facilityLabel = [
        valueOrDash(pass.facility_name),
        pass.facility_code ? `(${pass.facility_code})` : null,
        pass.facility_type ? `· ${pass.facility_type}` : null,
    ]
        .filter(Boolean)
        .join(' ');

    return (
        <>
            <Head title={`Bukti Persetujuan ${pass.code}`} />
            <style>{PRINT_STYLES}</style>

            <div className="min-h-screen bg-slate-200 py-6 print:bg-white print:py-0 sm:py-10">
                <div className="mx-auto flex w-full max-w-[210mm] flex-wrap items-center justify-between gap-3 px-4 print:hidden sm:px-0">
                    <Link
                        href={route('bookings.show', pass.reservation_id)}
                        className="inline-flex items-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-semibold text-[#0F172A] shadow-sm transition hover:bg-slate-50"
                    >
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <line x1="19" y1="12" x2="5" y2="12" />
                            <polyline points="12 19 5 12 12 5" />
                        </svg>
                        <span>Kembali ke Detail</span>
                    </Link>

                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-2 rounded-xl bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                    >
                        <svg
                            aria-hidden="true"
                            className="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <polyline points="6 9 6 2 18 2 18 9" />
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                            <rect x="6" y="14" width="12" height="8" />
                        </svg>
                        <span>Cetak / Simpan PDF</span>
                    </button>
                </div>

                <main className="print-pass-sheet mx-auto mt-6 w-full max-w-[210mm] bg-white px-6 py-8 text-[#0F172A] shadow-xl print:mt-0 sm:mt-8 sm:px-12 sm:py-10">
                    <header className="border-b-4 border-double border-[#0F172A] pb-4 text-center">
                        <p className="text-sm font-bold uppercase tracking-[0.35em] text-[#1D4ED8]">
                            CampusSpace
                        </p>
                        <h1 className="mt-1 text-2xl font-bold uppercase tracking-wide">
                            Universitas Tidar
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Sistem Peminjaman Ruangan Universitas Tidar
                        </p>
                    </header>

                    <div className="mt-6 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 className="text-lg font-bold uppercase tracking-wide">
                                Bukti Persetujuan Peminjaman Ruangan
                            </h2>
                            <p className="mt-1 text-sm text-slate-600">
                                Kode Reservasi:{' '}
                                <span className="font-mono font-bold text-[#0F172A]">
                                    {valueOrDash(pass.code)}
                                </span>
                            </p>
                        </div>
                        <span
                            className={`inline-flex items-center gap-2 rounded-full px-3.5 py-1 text-sm font-semibold ${
                                isCheckedIn
                                    ? 'bg-[#DBEAFE] text-[#1D4ED8]'
                                    : 'bg-[#DCFCE7] text-[#15803D]'
                            }`}
                        >
                            <span
                                className={`h-2 w-2 rounded-full ${
                                    isCheckedIn
                                        ? 'bg-[#2563EB]'
                                        : 'bg-[#10B981]'
                                }`}
                            />
                            <span>{valueOrDash(pass.status_label)}</span>
                        </span>
                    </div>

                    <table className="mt-6 w-full border-t-2 border-[#0F172A]">
                        <tbody>
                            <DetailRow label="Ruangan">
                                {facilityLabel}
                            </DetailRow>
                            <DetailRow label="Gedung">
                                <span>{valueOrDash(pass.building_name)}</span>
                                {pass.building_address && (
                                    <span className="block text-xs font-normal text-slate-500">
                                        {pass.building_address}
                                    </span>
                                )}
                            </DetailRow>
                            <DetailRow label="Tanggal">
                                {valueOrDash(pass.service_date_label)}
                            </DetailRow>
                            <DetailRow label="Waktu">
                                {valueOrDash(pass.time_range_label)}
                                {pass.duration_label && (
                                    <span className="text-slate-500">
                                        {' '}
                                        ({pass.duration_label})
                                    </span>
                                )}
                            </DetailRow>
                            <DetailRow label="Jumlah Peserta">
                                {pass.participant_count !== null &&
                                pass.participant_count !== undefined
                                    ? `${pass.participant_count} orang`
                                    : '—'}
                            </DetailRow>
                            <DetailRow label="Keperluan">
                                {valueOrDash(pass.purpose)}
                            </DetailRow>
                        </tbody>
                    </table>

                    <section className="mt-6 rounded-xl border border-slate-200 p-5">
                        <h3 className="text-sm font-bold uppercase tracking-wide text-slate-700">
                            Identitas Pemohon
                        </h3>
                        <dl className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <dt className="text-xs font-medium text-slate-500">
                                    Nama Pemohon
                                </dt>
                                <dd className="mt-0.5 text-sm font-semibold">
                                    {valueOrDash(pass.applicant_name)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-slate-500">
                                    NIM / NIP
                                </dt>
                                <dd className="mt-0.5 text-sm font-semibold">
                                    {valueOrDash(pass.applicant_nim_nip)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-slate-500">
                                    Nama Kontak
                                </dt>
                                <dd className="mt-0.5 text-sm font-semibold">
                                    {valueOrDash(pass.contact_name)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium text-slate-500">
                                    Telepon Kontak
                                </dt>
                                <dd className="mt-0.5 text-sm font-semibold">
                                    {valueOrDash(pass.contact_phone)}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="mt-8 flex flex-wrap items-end justify-between gap-6">
                        <div>
                            <h3 className="text-sm font-bold uppercase tracking-wide text-slate-700">
                                Pengesahan
                            </h3>
                            <p className="mt-4 text-sm text-slate-600">
                                Disahkan oleh,
                            </p>
                            <p className="mt-8 text-base font-bold">
                                {valueOrDash(pass.approved_by_name)}
                            </p>
                            <p className="mt-1 text-sm text-slate-600">
                                {pass.approved_at_local
                                    ? `Pada ${pass.approved_at_local}`
                                    : '—'}
                            </p>
                        </div>

                        <div className="text-center">
                            <div className="inline-block rounded-lg border border-slate-300 bg-white p-2">
                                <QRCodeSVG
                                    value={pass.verification_url}
                                    size={112}
                                    level="M"
                                    marginSize={2}
                                    bgColor="#FFFFFF"
                                    fgColor="#000000"
                                    title={`Verifikasi reservasi ${valueOrDash(pass.code)}`}
                                />
                            </div>
                            <p className="mt-2 text-xs font-medium text-slate-500">
                                Pindai untuk verifikasi
                            </p>
                        </div>
                    </section>

                    <footer className="mt-10 border-t border-slate-300 pt-4 text-xs leading-relaxed text-slate-500">
                        <p>
                            Dokumen ini diterbitkan secara elektronik oleh
                            CampusSpace Universitas Tidar dan sah sebagai bukti
                            persetujuan peminjaman ruangan. Keabsahan dokumen
                            dapat diverifikasi dengan memindai QR Code di atas
                            atau membuka tautan detail reservasi:{' '}
                            <span className="font-mono break-all">
                                {pass.verification_url}
                            </span>
                        </p>
                        <p className="mt-2">
                            Dicetak pada {valueOrDash(pass.printed_at_local)}.
                            Tunjukkan bukti ini kepada petugas gedung atau
                            laboran saat memasuki ruangan.
                        </p>
                    </footer>
                </main>
            </div>
        </>
    );
}
