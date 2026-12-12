import { Head } from '@inertiajs/react';

function valueOrDash(value) {
    return value === null || value === undefined || value === ''
        ? '—'
        : value;
}

const BADGE_STYLES = {
    valid: {
        bannerClassName: 'bg-emerald-600',
        title: 'BUKTI SAH & BERLAKU',
    },
    ended: {
        bannerClassName: 'bg-slate-600',
        title: 'JADWAL TELAH SELESAI',
    },
    invalid: {
        bannerClassName: 'bg-red-600',
        title: 'TIDAK BERLAKU',
    },
};

function StatusIcon({ badge }) {
    if (badge === 'valid') {
        return (
            <svg
                aria-hidden="true"
                className="h-10 w-10 shrink-0"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                <polyline points="22 4 12 14.01 9 11.01" />
            </svg>
        );
    }

    if (badge === 'ended') {
        return (
            <svg
                aria-hidden="true"
                className="h-10 w-10 shrink-0"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
            </svg>
        );
    }

    return (
        <svg
            aria-hidden="true"
            className="h-10 w-10 shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <circle cx="12" cy="12" r="10" />
            <line x1="15" y1="9" x2="9" y2="15" />
            <line x1="9" y1="9" x2="15" y2="15" />
        </svg>
    );
}

function DetailRow({ label, children }) {
    return (
        <div className="flex items-start justify-between gap-4 border-b border-slate-100 py-3 last:border-b-0">
            <dt className="text-sm text-slate-500">{label}</dt>
            <dd className="text-right text-sm font-semibold text-[#0F172A]">
                {children}
            </dd>
        </div>
    );
}

export default function VerifyRoomPass({ verification }) {
    const badge = BADGE_STYLES[verification.validity_badge]
        ? verification.validity_badge
        : 'invalid';
    const badgeStyle = BADGE_STYLES[badge];
    const facilityLabel = [
        verification.facility_name,
        verification.facility_code ? `(${verification.facility_code})` : null,
        verification.facility_type ? `· ${verification.facility_type}` : null,
    ]
        .filter(Boolean)
        .join(' ');

    return (
        <>
            <Head
                title={`Verifikasi Bukti Peminjaman Ruangan ${valueOrDash(verification.code)}`}
            />

            <div className="min-h-screen bg-slate-100 px-4 py-6 sm:py-10">
                <div className="mx-auto w-full max-w-md">
                    <header className="text-center">
                        <p className="text-sm font-bold uppercase tracking-[0.35em] text-[#1D4ED8]">
                            CampusSpace · Universitas Tidar
                        </p>
                        <h1 className="mt-1 text-xl font-bold text-[#0F172A]">
                            Verifikasi Bukti Peminjaman Ruangan
                        </h1>
                        <p className="mt-1 text-sm text-slate-500">
                            Status reservasi ditampilkan secara langsung
                            (live) saat halaman ini dibuka.
                        </p>
                    </header>

                    <section
                        className={`mt-5 flex items-center gap-4 rounded-2xl p-5 text-white shadow-sm ${badgeStyle.bannerClassName}`}
                        role="status"
                    >
                        <StatusIcon badge={badge} />
                        <div>
                            <h2 className="text-lg font-bold tracking-wide">
                                {badgeStyle.title}
                            </h2>
                            <p className="mt-0.5 text-sm text-white/90">
                                {valueOrDash(verification.validity_message)}
                            </p>
                            <p className="mt-1 text-xs font-medium text-white/75">
                                Status reservasi:{' '}
                                {valueOrDash(verification.status_label)}
                            </p>
                        </div>
                    </section>

                    <main className="mt-4 rounded-2xl bg-white p-5 shadow-sm">
                        <dl>
                            <DetailRow label="Kode Reservasi">
                                <span className="font-mono">
                                    {valueOrDash(verification.code)}
                                </span>
                            </DetailRow>
                            <DetailRow label="Ruangan">
                                {valueOrDash(facilityLabel || null)}
                            </DetailRow>
                            <DetailRow label="Gedung">
                                <span>{valueOrDash(verification.building_name)}</span>
                                {verification.building_address && (
                                    <span className="block text-xs font-normal text-slate-500">
                                        {verification.building_address}
                                    </span>
                                )}
                            </DetailRow>
                            <DetailRow label="Tanggal">
                                {valueOrDash(verification.service_date_label)}
                            </DetailRow>
                            <DetailRow label="Waktu">
                                {valueOrDash(verification.time_range_label)}
                                {verification.duration_label && (
                                    <span className="block text-xs font-normal text-slate-500">
                                        {verification.duration_label}
                                    </span>
                                )}
                            </DetailRow>
                            <DetailRow label="Jumlah Peserta">
                                {verification.participant_count !== null &&
                                verification.participant_count !== undefined
                                    ? `${verification.participant_count} orang`
                                    : '—'}
                            </DetailRow>
                            <DetailRow label="Keperluan">
                                {valueOrDash(verification.purpose)}
                            </DetailRow>
                            <DetailRow label="Pemohon">
                                {valueOrDash(verification.applicant_name)}
                            </DetailRow>
                            <DetailRow label="Disahkan oleh">
                                {valueOrDash(verification.approved_by_name)}
                            </DetailRow>
                            {verification.approved_at_local && (
                                <DetailRow label="Waktu Persetujuan">
                                    {verification.approved_at_local}
                                </DetailRow>
                            )}
                            {verification.checked_in_at_local && (
                                <DetailRow label="Waktu Check-in">
                                    {verification.checked_in_at_local}
                                </DetailRow>
                            )}
                            <DetailRow label="Waktu Verifikasi">
                                {valueOrDash(verification.verified_at_local)}
                            </DetailRow>
                        </dl>
                    </main>

                    <footer className="mt-4 text-center text-xs leading-relaxed text-slate-500">
                        <p>
                            Halaman verifikasi ini hanya menampilkan status
                            reservasi dan tidak dapat digunakan untuk
                            melakukan check-in atau perubahan reservasi.
                        </p>
                    </footer>
                </div>
            </div>
        </>
    );
}
