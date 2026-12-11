import { memo } from 'react';

const CHECK_IN_METHOD_LABELS = {
    qr_scan: 'Scan QR',
    manual_code: 'Kode Manual / PIN',
    kiosk: 'Kiosk Kantin',
    self: 'Check-in Mandiri',
};

const STATUS_STYLES = {
    valid_ready_checkin: {
        container: 'border-emerald-300 bg-emerald-50',
        badge: 'bg-emerald-600 text-white',
    },
    valid_already_checked_in: {
        container: 'border-sky-300 bg-sky-50',
        badge: 'bg-sky-600 text-white',
    },
    too_early: {
        container: 'border-amber-300 bg-amber-50',
        badge: 'bg-amber-500 text-white',
    },
    wrong_canteen: {
        container: 'border-amber-300 bg-amber-50',
        badge: 'bg-amber-500 text-white',
    },
    invalid_token: {
        container: 'border-rose-300 bg-rose-50',
        badge: 'bg-rose-600 text-white',
    },
    expired_or_noshow: {
        container: 'border-rose-300 bg-rose-50',
        badge: 'bg-rose-600 text-white',
    },
    cancelled_or_rejected: {
        container: 'border-rose-300 bg-rose-50',
        badge: 'bg-rose-600 text-white',
    },
    not_active: {
        container: 'border-rose-300 bg-rose-50',
        badge: 'bg-rose-600 text-white',
    },
};

function CheckIcon({ className = 'h-5 w-5' }) {
    return (
        <svg
            aria-hidden="true"
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2.5"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
            <polyline points="22 4 12 14.01 9 11.01" />
        </svg>
    );
}

function ShieldAlertIcon({ className = 'h-5 w-5' }) {
    return (
        <svg
            aria-hidden="true"
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <path d="M12 22s8-3.6 8-10V5l-8-3-8 3v7c0 6.4 8 10 8 10z" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
    );
}

/**
 * Kartu hasil verifikasi booking kantin untuk petugas/kiosk.
 *
 * Warna ditegaskan per status backend: hijau untuk siap check-in, biru
 * untuk bukti pemilik meja sah yang aktif (sengketa meja), kuning untuk
 * terlalu awal/salah kantin, dan merah untuk kode tidak valid/kedaluwarsa.
 */
export default memo(function VerificationResultCard({
    verification,
    confirmation = null,
    onConfirmCheckIn,
    confirming = false,
    onReset,
}) {
    if (!verification && !confirmation) {
        return null;
    }

    const summary = verification?.reservation_summary ?? null;
    const style =
        STATUS_STYLES[verification?.status_code] ??
        STATUS_STYLES.invalid_token;
    const isReadyToCheckIn = Boolean(verification?.can_confirm_check_in);
    const isActiveClaim =
        verification?.status_code === 'valid_already_checked_in';

    const detailRows = summary
        ? [
              { label: 'Nama Kantin', value: summary.canteen_name },
              { label: 'Zona', value: summary.zone },
              {
                  label: 'Kapasitas Meja',
                  value: summary.seat_count
                      ? `${summary.seat_count} kursi`
                      : null,
              },
              {
                  label: 'Tanggal',
                  value: summary.date_label ?? summary.service_date,
              },
              { label: 'Jam Slot (WIB)', value: summary.time_range_label },
              {
                  label: 'Window Check-in (WIB)',
                  value:
                      summary.window_start_local && summary.window_end_local
                          ? `${summary.window_start_local} – ${summary.window_end_local}`
                          : null,
              },
              { label: 'Nama Mahasiswa', value: summary.student_name },
              { label: 'NIM/NIP', value: summary.student_nim },
              {
                  label: 'Jumlah Orang',
                  value: summary.participant_count
                      ? `${summary.participant_count} orang`
                      : null,
              },
              { label: 'Kode Reservasi', value: summary.code, mono: true },
              {
                  label: 'Status Reservasi',
                  value: summary.status_label,
              },
              {
                  label: 'Check-in Pada',
                  value: summary.checked_in_at_local,
              },
              {
                  label: 'Diverifikasi Oleh',
                  value: summary.checked_in_by_name,
              },
          ].filter((row) => row.value !== null && row.value !== undefined)
        : [];

    const confirmedReservation = confirmation?.reservation ?? null;

    return (
        <section
            aria-label="Hasil verifikasi booking kantin"
            className={`rounded-2xl border-2 p-5 shadow-sm ${style.container}`}
        >
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <span
                        className={`inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-bold shadow-sm ${style.badge}`}
                    >
                        {isReadyToCheckIn || isActiveClaim ? (
                            <CheckIcon />
                        ) : (
                            <ShieldAlertIcon />
                        )}
                        <span>
                            {verification?.headline ??
                                'Check-in Berhasil Dicatat'}
                        </span>
                    </span>
                    {verification?.message && (
                        <p className="mt-3 max-w-xl text-sm leading-relaxed text-[#334155]">
                            {verification.message}
                        </p>
                    )}
                </div>

                {summary?.table_code && (
                    <div className="text-right">
                        <p className="text-xs font-semibold uppercase tracking-wide text-[#475569]">
                            Kode Meja
                        </p>
                        <p className="text-4xl font-extrabold tracking-tight text-[#0F172A]">
                            {summary.table_code}
                        </p>
                        {summary.zone && (
                            <p className="text-sm font-medium text-[#475569]">
                                Zona {summary.zone}
                            </p>
                        )}
                    </div>
                )}
            </div>

            {isActiveClaim && summary && (
                <div className="mt-4 rounded-xl bg-sky-600 px-4 py-3.5 text-white">
                    <p className="text-base font-extrabold tracking-wide">
                        PEMILIK MEJA SAH &amp; AKTIF
                    </p>
                    <p className="mt-1 text-sm leading-relaxed text-sky-50">
                        {summary.student_name ?? 'Mahasiswa'} memegang hak atas
                        meja {summary.table_code ?? '—'}
                        {summary.time_range_label
                            ? ` sampai selesai sesi ${summary.time_range_label}.`
                            : '.'}{' '}
                        Jika meja sedang diduduki orang lain, tunjukkan kartu
                        ini sebagai bukti kepemilikan.
                    </p>
                </div>
            )}

            {detailRows.length > 0 && (
                <dl className="mt-5 grid grid-cols-1 gap-3 border-t border-white/70 pt-5 min-[420px]:grid-cols-2">
                    {detailRows.map((row) => (
                        <div key={row.label} className="min-w-0">
                            <dt className="text-xs font-medium text-[#475569]">
                                {row.label}
                            </dt>
                            <dd
                                className={`mt-0.5 truncate text-sm font-semibold text-[#0F172A] ${
                                    row.mono ? 'font-mono' : ''
                                }`}
                                title={String(row.value)}
                            >
                                {row.value}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}

            {confirmedReservation && (
                <div
                    role="status"
                    className="mt-5 flex gap-3 rounded-xl border border-emerald-300 bg-white/80 p-4 text-sm text-emerald-950"
                >
                    <CheckIcon className="h-5 w-5 shrink-0 text-emerald-600" />
                    <div>
                        <p className="font-bold">
                            {confirmation.message ??
                                `Check-in ${confirmedReservation.code ?? ''} berhasil dicatat.`}
                        </p>
                        <p className="mt-1 text-xs leading-relaxed text-emerald-800">
                            {[
                                confirmedReservation.checked_in_at_local
                                    ? `Waktu check-in: ${confirmedReservation.checked_in_at_local}`
                                    : null,
                                confirmedReservation.checked_in_by_name
                                    ? `Oleh: ${confirmedReservation.checked_in_by_name}`
                                    : null,
                                confirmedReservation.check_in_method
                                    ? `Metode: ${
                                          CHECK_IN_METHOD_LABELS[
                                              confirmedReservation
                                                  .check_in_method
                                          ] ??
                                          confirmedReservation.check_in_method
                                      }`
                                    : null,
                            ]
                                .filter(Boolean)
                                .join(' · ') || 'Hak meja kini aktif.'}
                        </p>
                    </div>
                </div>
            )}

            {(isReadyToCheckIn && !confirmedReservation) || onReset ? (
                <div className="mt-5 flex flex-col gap-2.5 sm:flex-row">
                    {isReadyToCheckIn && !confirmedReservation && (
                        <button
                            type="button"
                            onClick={onConfirmCheckIn}
                            disabled={confirming || !onConfirmCheckIn}
                            className="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition enabled:hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {confirming ? (
                                <span>Memproses Check-in…</span>
                            ) : (
                                <span>Konfirmasi Check-in &amp; Klaim Meja</span>
                            )}
                        </button>
                    )}

                    {onReset && (
                        <button
                            type="button"
                            onClick={onReset}
                            disabled={confirming}
                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-3 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            Scan / Input Berikutnya
                        </button>
                    )}
                </div>
            ) : null}
        </section>
    );
});
