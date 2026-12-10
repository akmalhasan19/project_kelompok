import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';
import { useCallback, useEffect, useId, useRef, useState } from 'react';

function describeCameraError(error) {
    const name = String(error?.name ?? '');
    const message = String(error?.message ?? error ?? '');

    if (
        name === 'NotAllowedError' ||
        /permission denied|not allowed/i.test(message)
    ) {
        return 'Izin kamera ditolak oleh browser. Izinkan akses kamera pada pengaturan situs, atau lanjutkan dengan input manual / alat scanner USB.';
    }

    if (
        name === 'NotFoundError' ||
        name === 'OverconstrainedError' ||
        /no camera|not found|overconstrained/i.test(message)
    ) {
        return 'Tidak ada kamera yang ditemukan pada perangkat ini. Silakan pakai input manual atau hubungkan kamera/alat scanner USB terlebih dahulu.';
    }

    if (
        name === 'NotReadableError' ||
        /device in use|currently used|could not start/i.test(message)
    ) {
        return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi, atau pakai input manual.';
    }

    return 'Kamera tidak dapat dimulai. Periksa izin kamera browser perangkat ini, lalu coba lagi atau pakai input manual.';
}

/**
 * Pembungkus `html5-qrcode` untuk pemindaian QR Pass mahasiswa.
 *
 * Default kamera belakang (`facingMode: "environment"`) untuk HP/tablet
 * penjaga kantin; pada laptop/kiosk browser akan memakai webcam default
 * bila kamera belakang tidak tersedia. Setelah satu QR diterima, scanner
 * dijeda sesaat (cooldown) agar QR yang sama tidak memicu request berulang.
 */
export default function QrCameraScanner({
    active = true,
    onScan,
    onSwitchToManual,
    cooldownMs = 2500,
}) {
    const elementId = `canteen-camera-${useId().replace(/[^a-zA-Z0-9-]/g, '')}`;
    const scannerRef = useRef(null);
    const generationRef = useRef(0);
    const lastAcceptedAtRef = useRef(0);
    const resumeTimerRef = useRef(null);
    const onScanRef = useRef(onScan);
    const selectedCameraRef = useRef('');

    const [cameras, setCameras] = useState([]);
    const [selectedCameraId, setSelectedCameraId] = useState('');
    const [status, setStatus] = useState('idle');
    const [errorMessage, setErrorMessage] = useState(null);
    const [retryNonce, setRetryNonce] = useState(0);

    useEffect(() => {
        onScanRef.current = onScan;
    }, [onScan]);

    useEffect(() => {
        selectedCameraRef.current = selectedCameraId;
    }, [selectedCameraId]);

    const stopScanner = useCallback(async () => {
        if (resumeTimerRef.current) {
            window.clearTimeout(resumeTimerRef.current);
            resumeTimerRef.current = null;
        }

        const scanner = scannerRef.current;
        scannerRef.current = null;

        if (!scanner) {
            return;
        }

        try {
            if (scanner.isScanning) {
                await scanner.stop();
            }
        } catch {
            // Scanner mungkin sudah berhenti dari sisi library.
        }

        try {
            scanner.clear();
        } catch {
            // Elemen sudah dibersihkan oleh library.
        }
    }, []);

    const startScanner = useCallback(
        async (cameraSelection) => {
            const generation = ++generationRef.current;

            await stopScanner();

            if (generation !== generationRef.current) {
                return;
            }

            if (!window.isSecureContext) {
                setStatus('error');
                setErrorMessage(
                    'Akses kamera hanya tersedia pada halaman HTTPS atau localhost. Buka halaman ini melalui HTTPS, atau pakai input manual.',
                );
                return;
            }

            if (!document.getElementById(elementId)) {
                return;
            }

            setStatus('starting');
            setErrorMessage(null);

            const scanner = new Html5Qrcode(elementId, {
                verbose: false,
                formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
                useBarCodeDetectorIfSupported: true,
            });
            scannerRef.current = scanner;

            const cameraConfig = cameraSelection
                ? cameraSelection
                : { facingMode: { ideal: 'environment' } };

            try {
                await scanner.start(
                    cameraConfig,
                    {
                        fps: 10,
                        qrbox: (viewfinderWidth, viewfinderHeight) => {
                            const size = Math.floor(
                                Math.min(viewfinderWidth, viewfinderHeight) *
                                    0.75,
                            );

                            return {
                                width: Math.max(180, size),
                                height: Math.max(180, size),
                            };
                        },
                    },
                    (decodedText) => {
                        const now = Date.now();

                        if (now - lastAcceptedAtRef.current < cooldownMs) {
                            return;
                        }

                        lastAcceptedAtRef.current = now;

                        try {
                            scanner.pause(true);
                        } catch {
                            // Scanner sudah berhenti; cooldown tetap berlaku.
                        }

                        if (resumeTimerRef.current) {
                            window.clearTimeout(resumeTimerRef.current);
                        }

                        resumeTimerRef.current = window.setTimeout(() => {
                            resumeTimerRef.current = null;

                            try {
                                if (
                                    scannerRef.current === scanner &&
                                    scanner.isScanning
                                ) {
                                    scanner.resume();
                                }
                            } catch {
                                // Scanner sudah berhenti.
                            }
                        }, cooldownMs);

                        const text = String(decodedText ?? '').trim();

                        if (text !== '') {
                            onScanRef.current?.(text);
                        }
                    },
                    () => {
                        // Callback error library terpicu pada setiap frame
                        // tanpa QR; abaikan agar tidak membanjiri UI.
                    },
                );

                if (generation !== generationRef.current) {
                    await stopScanner();
                    return;
                }

                setStatus('scanning');

                try {
                    const devices = await Html5Qrcode.getCameras();

                    if (generation === generationRef.current) {
                        setCameras(devices ?? []);
                    }
                } catch {
                    // Daftar perangkat bersifat opsional; kamera tetap jalan.
                }
            } catch (error) {
                if (generation !== generationRef.current) {
                    return;
                }

                scannerRef.current = null;

                try {
                    scanner.clear();
                } catch {
                    // Elemen sudah dibersihkan oleh library.
                }

                setStatus('error');
                setErrorMessage(describeCameraError(error));
            }
        },
        [cooldownMs, elementId, stopScanner],
    );

    useEffect(() => {
        if (!active) {
            generationRef.current += 1;
            stopScanner();
            setStatus('idle');
            return undefined;
        }

        startScanner(selectedCameraId || null);

        const handleVisibilityChange = () => {
            if (document.hidden) {
                generationRef.current += 1;
                stopScanner();
                setStatus('idle');
                return;
            }

            startScanner(selectedCameraRef.current || null);
        };

        document.addEventListener('visibilitychange', handleVisibilityChange);

        return () => {
            document.removeEventListener(
                'visibilitychange',
                handleVisibilityChange,
            );
            generationRef.current += 1;
            stopScanner();
        };
    }, [active, retryNonce, selectedCameraId, startScanner, stopScanner]);

    const statusText =
        status === 'starting'
            ? 'Memulai kamera…'
            : status === 'scanning'
              ? 'Arahkan kamera ke QR Pass mahasiswa.'
              : status === 'error'
                ? 'Kamera belum siap.'
                : 'Kamera tidak aktif.';

    return (
        <div>
            <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <p
                    className="text-sm font-medium text-[#475569]"
                    role="status"
                    aria-live="polite"
                >
                    {statusText}
                </p>

                {cameras.length > 1 && (
                    <div>
                        <label
                            htmlFor={`${elementId}-camera-select`}
                            className="block text-xs font-semibold uppercase tracking-wide text-[#475569]"
                        >
                            Kamera
                        </label>
                        <select
                            id={`${elementId}-camera-select`}
                            value={selectedCameraId}
                            onChange={(event) =>
                                setSelectedCameraId(event.target.value)
                            }
                            className="mt-1 rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm font-medium text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none"
                        >
                            <option value="">
                                Otomatis (prioritas kamera belakang)
                            </option>
                            {cameras.map((camera) => (
                                <option
                                    key={camera.id}
                                    value={camera.id}
                                >
                                    {camera.label || 'Kamera perangkat'}
                                </option>
                            ))}
                        </select>
                    </div>
                )}
            </div>

            <div
                id={elementId}
                className="min-h-[280px] overflow-hidden rounded-xl bg-slate-900 [&_video]:h-auto [&_video]:w-full"
            />

            {status === 'error' && errorMessage && (
                <div
                    role="alert"
                    className="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950"
                >
                    <p className="font-semibold">
                        Kamera tidak dapat digunakan
                    </p>
                    <p className="mt-1 text-xs leading-relaxed text-amber-800">
                        {errorMessage}
                    </p>
                    <div className="mt-3 flex flex-wrap gap-2">
                        <button
                            type="button"
                            onClick={() => setRetryNonce((value) => value + 1)}
                            className="rounded-lg bg-[#0F172A] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                        >
                            Coba Lagi
                        </button>
                        {onSwitchToManual && (
                            <button
                                type="button"
                                onClick={onSwitchToManual}
                                className="rounded-lg border border-amber-300 bg-white px-3.5 py-2 text-xs font-semibold text-amber-900 transition hover:bg-amber-100"
                            >
                                Pakai Input Manual
                            </button>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
