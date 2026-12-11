import Modal from '@/Components/Modal';
import { QRCodeSVG } from 'qrcode.react';
import { useEffect, useRef, useState } from 'react';

const CHECK_IN_METHOD_LABELS = {
    qr_scan: 'Scan QR',
    manual_code: 'Kode Manual / PIN',
    kiosk: 'Kiosk Kantin',
    self: 'Check-in Mandiri',
};

function formatCode(code) {
    return code ?? '—';
}

export default function CanteenQrPassCard({ reservation, qrPass }) {
    const [showFullscreen, setShowFullscreen] = useState(false);
    const [copied, setCopied] = useState(false);
    const [actionError, setActionError] = useState(null);
    const qrSvgRef = useRef(null);
    const copyTimeoutRef = useRef(null);
    const mountedRef = useRef(true);

    useEffect(() => {
        mountedRef.current = true;
        return () => {
            mountedRef.current = false;
            if (copyTimeoutRef.current) {
                window.clearTimeout(copyTimeoutRef.current);
            }
        };
    }, []);

    const payload = qrPass?.payload ?? null;
    const pin = qrPass?.pin ?? null;
    const bookingCode = qrPass?.code ?? reservation?.code ?? null;
    const isCheckedIn = reservation?.status === 'checked_in';
    const isApproved = reservation?.status === 'approved';
    const canteenName =
        reservation?.canteen?.name ?? reservation?.resource_name ?? 'Kantin';
    const tableCode = reservation?.canteen?.table_code ?? null;
    const zone = reservation?.canteen?.zone ?? null;
    const dateLabel =
        reservation?.service_date_full_label ??
        reservation?.service_date_label ??
        '—';
    const timeLabel = reservation?.time_range_label ?? '—';
    const bookerName = reservation?.contact_name ?? '—';
    const participantCount = reservation?.participant_count ?? '—';
    const windowStart = qrPass?.window_start_local ?? null;
    const windowEnd = qrPass?.window_end_local ?? null;
    const checkedInByName = qrPass?.checked_in_by_name ?? null;
    const checkInMethodLabel = qrPass?.check_in_method
        ? (CHECK_IN_METHOD_LABELS[qrPass.check_in_method] ??
          qrPass.check_in_method)
        : null;

    if (!payload) {
        return null;
    }

    const copyPin = async () => {
        if (!pin) {
            return;
        }

        setActionError(null);

        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(pin);
            } else {
                const textarea = document.createElement('textarea');
                textarea.value = pin;
                textarea.setAttribute('readonly', '');
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
            }

            setCopied(true);

            if (copyTimeoutRef.current) {
                window.clearTimeout(copyTimeoutRef.current);
            }

            copyTimeoutRef.current = window.setTimeout(() => {
                setCopied(false);
            }, 2000);
        } catch {
            setActionError(
                'Gagal menyalin PIN. Salin PIN secara manual dari kartu ini.',
            );
        }
    };

    const downloadPng = () => {
        const svg = qrSvgRef.current;

        if (!svg) {
            return;
        }

        setActionError(null);

        const exportSize = 1024;
        const clonedSvg = svg.cloneNode(true);
        clonedSvg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        clonedSvg.setAttribute('width', String(exportSize));
        clonedSvg.setAttribute('height', String(exportSize));

        const svgMarkup = new XMLSerializer().serializeToString(clonedSvg);
        const svgBlob = new Blob([svgMarkup], {
            type: 'image/svg+xml;charset=utf-8',
        });
        const svgUrl = URL.createObjectURL(svgBlob);
        const image = new Image();

        image.onload = () => {
            if (!mountedRef.current) {
                URL.revokeObjectURL(svgUrl);
                return;
            }

            const canvas = document.createElement('canvas');
            canvas.width = exportSize;
            canvas.height = exportSize;

            const context = canvas.getContext('2d');

            if (!context) {
                URL.revokeObjectURL(svgUrl);
                setActionError('Gagal membuat PNG. Coba lagi sebentar lagi.');
                return;
            }

            context.fillStyle = '#FFFFFF';
            context.fillRect(0, 0, exportSize, exportSize);
            context.drawImage(image, 0, 0, exportSize, exportSize);
            URL.revokeObjectURL(svgUrl);

            canvas.toBlob((blob) => {
                if (!blob) {
                    if (mountedRef.current) {
                        setActionError(
                            'Gagal membuat PNG. Coba lagi sebentar lagi.',
                        );
                    }
                    return;
                }

                const pngUrl = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = pngUrl;
                link.download = `qr-pass-${formatCode(bookingCode)}.png`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(pngUrl);
            }, 'image/png');
        };

        image.onerror = () => {
            URL.revokeObjectURL(svgUrl);
            if (mountedRef.current) {
                setActionError('Gagal membuat PNG. Coba lagi sebentar lagi.');
            }
        };

        image.src = svgUrl;
    };

    const statusBadge = isCheckedIn ? (
        <span className="inline-flex items-center gap-2 rounded-full bg-[#16A34A] px-3.5 py-1.5 text-sm font-bold text-white shadow-sm">
            <svg
                aria-hidden="true"
                className="h-4 w-4"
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
            <span>TERVERIFIKASI · HAK MEJA AKTIF</span>
        </span>
    ) : (
        <span className="inline-flex items-center gap-2 rounded-full bg-[#FEF3C7] px-3.5 py-1.5 text-sm font-semibold text-[#B45309]">
            <span className="h-2 w-2 rounded-full bg-[#F59E0B]" />
            <span>Siap Discan di Kantin</span>
        </span>
    );

    const statusNote = isCheckedIn ? (
        <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-950">
            <p className="font-semibold">Bukti resmi hak meja Anda</p>
            <p className="mt-1 text-xs leading-relaxed text-emerald-800">
                Tunjukkan QR Pass ini kepada penjaga kantin jika meja Anda
                sedang diduduki orang lain. Scan ulang QR oleh petugas akan
                memverifikasi kembali kepemilikan meja pada slot ini.
            </p>
            <dl className="mt-3 space-y-1 text-xs text-emerald-900">
                {reservation?.checked_in_at_local && (
                    <div className="flex flex-wrap gap-1.5">
                        <dt className="font-semibold">Waktu check-in:</dt>
                        <dd>{reservation.checked_in_at_local}</dd>
                    </div>
                )}
                {checkedInByName && (
                    <div className="flex flex-wrap gap-1.5">
                        <dt className="font-semibold">Diverifikasi oleh:</dt>
                        <dd>{checkedInByName}</dd>
                    </div>
                )}
                {checkInMethodLabel && (
                    <div className="flex flex-wrap gap-1.5">
                        <dt className="font-semibold">Metode:</dt>
                        <dd>{checkInMethodLabel}</dd>
                    </div>
                )}
            </dl>
        </div>
    ) : (
        isApproved && (
            <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                <p className="font-semibold">
                    Tunjukkan QR Code ini di lokasi kantin
                </p>
                <p className="mt-1 text-xs leading-relaxed text-amber-800">
                    {windowStart && windowEnd
                        ? `Check-in dibuka pukul ${windowStart}–${windowEnd} WIB (mulai 30 menit sebelum jadwal hingga batas grace period). Datanglah ke penjaga kantin atau alat scanner dan tunjukkan QR ini untuk verifikasi.`
                        : 'Check-in dibuka mulai 30 menit sebelum jadwal hingga batas grace period. Datanglah ke penjaga kantin atau alat scanner dan tunjukkan QR ini untuk verifikasi.'}
                </p>
            </div>
        )
    );

    const detailRows = [
        { label: 'Nama Kantin', value: canteenName },
        {
            label: 'Zona',
            value: zone ?? '—',
        },
        { label: 'Tanggal', value: dateLabel },
        { label: 'Jam Slot (WIB)', value: timeLabel },
        { label: 'Nama Pemesan', value: bookerName },
        {
            label: 'Jumlah Orang',
            value:
                participantCount === '—'
                    ? '—'
                    : `${participantCount} orang`,
        },
        { label: 'Kode Reservasi', value: formatCode(bookingCode), mono: true },
    ];

    return (
        <section
            aria-label="Kartu bukti booking kantin"
            className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6"
        >
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p className="text-xs font-semibold uppercase tracking-wide text-[#0F766E]">
                        Kartu Bukti Booking
                    </p>
                    <h2 className="mt-1 text-base font-bold text-[#0F172A]">
                        QR Pass Kantin
                    </h2>
                    <p className="mt-1 text-xs text-[#64748B]">
                        Tunjukkan kepada penjaga kantin atau alat scanner saat
                        tiba di lokasi.
                    </p>
                </div>
                {statusBadge}
            </div>

            <div className="mt-5 flex flex-col items-center">
                <div className="rounded-2xl bg-white p-3 ring-1 ring-slate-200">
                    <QRCodeSVG
                        ref={qrSvgRef}
                        value={payload}
                        size={224}
                        level="Q"
                        marginSize={4}
                        bgColor="#FFFFFF"
                        fgColor="#000000"
                        title={`QR Code reservasi ${formatCode(bookingCode)}`}
                    />
                </div>

                <p className="mt-4 text-xs font-medium uppercase tracking-wide text-[#64748B]">
                    Kode Meja
                </p>
                <p className="mt-1 text-center text-4xl font-extrabold tracking-tight text-[#0F172A]">
                    {tableCode ?? '—'}
                </p>
                {zone && (
                    <p className="mt-1 text-sm font-medium text-[#475569]">
                        Zona {zone}
                    </p>
                )}
            </div>

            <dl className="mt-5 grid grid-cols-1 gap-3 border-t border-[#F1F5F9] pt-5 min-[420px]:grid-cols-2">
                {detailRows.map((row) => (
                    <div key={row.label} className="min-w-0">
                        <dt className="text-xs font-medium text-[#64748B]">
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

                <div className="min-w-0">
                    <dt className="text-xs font-medium text-[#64748B]">
                        PIN 6 Digit
                    </dt>
                    <dd className="mt-1 flex flex-wrap items-center gap-2">
                        <span className="font-mono text-xl font-bold tracking-[0.3em] text-[#0F172A]">
                            {pin ?? '—'}
                        </span>
                        {pin && (
                            <button
                                type="button"
                                onClick={copyPin}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-50"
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
                                    <rect
                                        x="9"
                                        y="9"
                                        width="13"
                                        height="13"
                                        rx="2"
                                    />
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" />
                                </svg>
                                <span>{copied ? 'Tersalin' : 'Salin Kode'}</span>
                            </button>
                        )}
                    </dd>
                </div>
            </dl>

            {statusNote && <div className="mt-4">{statusNote}</div>}

            {actionError && (
                <p
                    role="alert"
                    className="mt-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-[#B91C1C]"
                >
                    {actionError}
                </p>
            )}

            <div className="mt-5 flex flex-col gap-2.5 sm:flex-row">
                <button
                    type="button"
                    onClick={() => setShowFullscreen(true)}
                    className="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#0F172A] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800"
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
                        <path d="M8 3H5a2 2 0 0 0-2 2v3" />
                        <path d="M21 8V5a2 2 0 0 0-2-2h-3" />
                        <path d="M3 16v3a2 2 0 0 0 2 2h3" />
                        <path d="M16 21h3a2 2 0 0 0 2-2v-3" />
                    </svg>
                    <span>Tunjukkan Layar Penuh</span>
                </button>

                <button
                    type="button"
                    onClick={downloadPng}
                    className="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-[#E2E8F0] bg-white px-4 py-2.5 text-sm font-semibold text-[#0F172A] transition hover:bg-slate-50"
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
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="7 10 12 15 17 10" />
                        <line x1="12" y1="15" x2="12" y2="3" />
                    </svg>
                    <span>Simpan QR (PNG)</span>
                </button>
            </div>

            <Modal
                show={showFullscreen}
                maxWidth="2xl"
                onClose={() => setShowFullscreen(false)}
            >
                <div className="bg-white p-6 text-center text-[#0F172A] sm:p-8">
                    <div className="flex items-start justify-between gap-3 text-left">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-[#0F766E]">
                                QR Pass Kantin
                            </p>
                            <p className="mt-1 text-sm font-medium text-[#475569]">
                                {canteenName}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowFullscreen(false)}
                            aria-label="Tutup layar penuh"
                            className="rounded-lg p-1.5 text-[#64748B] transition hover:bg-slate-100 hover:text-[#0F172A]"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <line x1="18" y1="6" x2="6" y2="18" />
                                <line x1="6" y1="6" x2="18" y2="18" />
                            </svg>
                        </button>
                    </div>

                    <div className="mt-4 flex justify-center">{statusBadge}</div>

                    <div className="mt-5 flex justify-center">
                        <QRCodeSVG
                            value={payload}
                            size={300}
                            level="Q"
                            marginSize={4}
                            bgColor="#FFFFFF"
                            fgColor="#000000"
                            title={`QR Code reservasi ${formatCode(bookingCode)}`}
                            className="h-auto w-full max-w-[320px]"
                        />
                    </div>

                    <p className="mt-5 text-xs font-medium uppercase tracking-wide text-[#475569]">
                        Kode Meja
                    </p>
                    <p className="mt-1 text-5xl font-extrabold tracking-tight">
                        {tableCode ?? '—'}
                    </p>
                    {zone && (
                        <p className="mt-1 text-base font-medium text-[#334155]">
                            Zona {zone}
                        </p>
                    )}

                    <dl className="mx-auto mt-6 grid max-w-md grid-cols-1 gap-3 text-left min-[420px]:grid-cols-2">
                        <div>
                            <dt className="text-xs font-medium text-[#475569]">
                                Tanggal
                            </dt>
                            <dd className="mt-0.5 text-sm font-semibold">
                                {dateLabel}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs font-medium text-[#475569]">
                                Jam Slot (WIB)
                            </dt>
                            <dd className="mt-0.5 text-sm font-semibold">
                                {timeLabel}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs font-medium text-[#475569]">
                                Kode Reservasi
                            </dt>
                            <dd className="mt-0.5 font-mono text-sm font-semibold">
                                {formatCode(bookingCode)}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs font-medium text-[#475569]">
                                PIN 6 Digit
                            </dt>
                            <dd className="mt-0.5 font-mono text-base font-bold tracking-[0.3em]">
                                {pin ?? '—'}
                            </dd>
                        </div>
                    </dl>

                    <p className="mt-6 text-xs text-[#475569]">
                        Tunjukkan layar ini kepada penjaga kantin atau alat
                        scanner di kantin.
                    </p>
                </div>
            </Modal>
        </section>
    );
}
