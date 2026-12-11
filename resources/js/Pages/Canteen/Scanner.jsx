import VerificationResultCard from '@/Components/Canteen/VerificationResultCard';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import {
    Suspense,
    lazy,
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';

const QrCameraScanner = lazy(
    () => import('@/Components/Canteen/QrCameraScanner'),
);

const STATUS_STYLES = {
    approved: 'border-amber-200 bg-amber-50 text-amber-700',
    pending: 'border-amber-200 bg-amber-50 text-amber-700',
    checked_in: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    completed: 'border-slate-200 bg-slate-100 text-slate-600',
    no_show: 'border-rose-200 bg-rose-50 text-rose-700',
    expired: 'border-slate-200 bg-slate-100 text-slate-600',
    cancelled: 'border-rose-200 bg-rose-50 text-rose-700',
    rejected: 'border-rose-200 bg-rose-50 text-rose-700',
};

const STATUS_FILTERS = [
    { value: 'all', label: 'Semua' },
    { value: 'waiting', label: 'Menunggu Check-in' },
    { value: 'active', label: 'Sedang Aktif' },
    { value: 'done', label: 'Selesai' },
];

const KIOSK_RESET_MS = 8000;

function filterCategory(status) {
    if (status === 'approved' || status === 'pending') {
        return 'waiting';
    }

    if (status === 'checked_in') {
        return 'active';
    }

    return 'done';
}

function getXsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : null;
}

async function postScannerJson(url, payload, signal = undefined) {
    const token = getXsrfToken();

    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify(payload),
        signal,
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const validationMessage = data.errors
            ? Object.values(data.errors).flat()[0]
            : null;

        const statusMessages = {
            401: 'Sesi Anda telah berakhir. Muat ulang halaman dan masuk kembali.',
            403: 'Anda tidak berhak memverifikasi atau check-in reservasi ini pada kantin terpilih.',
            404: 'Reservasi tidak ditemukan. Periksa kembali kode yang dipindai.',
            409: 'Reservasi ini sudah check-in. Pindai ulang QR untuk melihat bukti hak meja aktif.',
            422: validationMessage,
            429: 'Terlalu banyak percobaan verifikasi. Tunggu sebentar lalu coba lagi.',
        };

        const error = new Error(
            statusMessages[response.status] ??
                data.message ??
                `Permintaan gagal (HTTP ${response.status}). Coba lagi.`,
        );
        error.status = response.status;
        throw error;
    }

    return data;
}

export default function CanteenScanner({
    canteens = [],
    selectedCanteenId = null,
    today,
    reservations = [],
    initialVerification = null,
}) {
    const [activeTab, setActiveTab] = useState('camera');
    const [manualCode, setManualCode] = useState('');
    const [verification, setVerification] = useState(initialVerification);
    const [confirmation, setConfirmation] = useState(null);
    const [lastMethod, setLastMethod] = useState('qr_scan');
    const [verifying, setVerifying] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const [completingId, setCompletingId] = useState(null);
    const [requestError, setRequestError] = useState(null);
    const [kioskMode, setKioskMode] = useState(false);
    const [autoCheckIn, setAutoCheckIn] = useState(false);
    const [statusFilter, setStatusFilter] = useState('all');
    const [todayReservations, setTodayReservations] = useState(reservations);

    const manualInputRef = useRef(null);
    const resultPanelRef = useRef(null);
    const verifyingRef = useRef(false);
    const confirmingRef = useRef(false);
    const autoCheckInAttemptRef = useRef(null);
    const verifyAbortRef = useRef(null);
    const mountedRef = useRef(true);

    useEffect(() => {
        mountedRef.current = true;
        return () => {
            mountedRef.current = false;
            verifyAbortRef.current?.abort();
        };
    }, []);

    useEffect(() => {
        setTodayReservations(reservations);
    }, [reservations]);

    const selectedCanteen = useMemo(
        () =>
            canteens.find((canteen) => canteen.id === selectedCanteenId) ??
            null,
        [canteens, selectedCanteenId],
    );

    const resetResult = useCallback(() => {
        setVerification(null);
        setConfirmation(null);
        setRequestError(null);
        setManualCode('');
        autoCheckInAttemptRef.current = null;
        manualInputRef.current?.focus({ preventScroll: true });
    }, []);

    useEffect(() => {
        if (activeTab === 'manual') {
            manualInputRef.current?.focus({ preventScroll: true });
        }
    }, [activeTab]);

    const verifyInput = useCallback(
        async (rawValue, source) => {
            const text = String(rawValue ?? '').trim();

            if (text === '' || verifyingRef.current) {
                return null;
            }

            verifyingRef.current = true;
            setVerifying(true);
            setRequestError(null);
            setConfirmation(null);
            setVerification(null);
            autoCheckInAttemptRef.current = null;

            const isQr = source === 'qr';
            const canteenPayload = selectedCanteenId
                ? { canteen_id: selectedCanteenId }
                : {};

            verifyAbortRef.current?.abort();
            const controller = new AbortController();
            verifyAbortRef.current = controller;

            try {
                const result = await postScannerJson(
                    route('canteen.scanner.verify'),
                    isQr
                        ? { qr_payload: text, ...canteenPayload }
                        : { manual_code: text, ...canteenPayload },
                    controller.signal,
                );

                if (!mountedRef.current) {
                    return null;
                }

                setVerification(result);
                setLastMethod(isQr ? 'qr_scan' : 'manual_code');

                return result;
            } catch (error) {
                if (error.name === 'AbortError' || !mountedRef.current) {
                    return null;
                }
                setRequestError(error.message);
                return null;
            } finally {
                verifyingRef.current = false;
                if (mountedRef.current) {
                    setVerifying(false);
                }
            }
        },
        [selectedCanteenId],
    );

    const handleCameraScan = useCallback(
        (text) => {
            verifyInput(text, 'qr');
        },
        [verifyInput],
    );

    const handleManualSubmit = (event) => {
        event.preventDefault();
        verifyInput(manualCode, 'manual');
    };

    const confirmCheckIn = useCallback(async () => {
        const reservationId =
            verification?.reservation_id ??
            verification?.reservation_summary?.id;

        if (!reservationId || confirmingRef.current) {
            return;
        }

        confirmingRef.current = true;
        setConfirming(true);
        setRequestError(null);

        try {
            const result = await postScannerJson(
                route('canteen.scanner.check-in'),
                {
                    reservation_id: reservationId,
                    method: lastMethod,
                    ...(selectedCanteenId
                        ? { canteen_id: selectedCanteenId }
                        : {}),
                },
            );

            setConfirmation(result);
            setTodayReservations((previous) =>
                previous.map((reservation) =>
                    reservation.id === result.reservation?.id
                        ? {
                              ...reservation,
                              status: result.reservation.status,
                              status_label:
                                  result.reservation.status_label ??
                                  reservation.status_label,
                              checked_in_at_local:
                                  result.reservation.checked_in_at_local ??
                                  reservation.checked_in_at_local,
                              checked_in_by_name:
                                  result.reservation.checked_in_by_name ??
                                  reservation.checked_in_by_name,
                              check_in_method:
                                  result.reservation.check_in_method ??
                                  reservation.check_in_method,
                              can_confirm_check_in: false,
                          }
                        : reservation,
                ),
            );
        } catch (error) {
            setRequestError(error.message);

            if (error.status === 409) {
                setVerification(null);
                router.reload({
                    only: ['reservations'],
                    preserveScroll: true,
                });
            }
        } finally {
            confirmingRef.current = false;
            setConfirming(false);
        }
    }, [lastMethod, selectedCanteenId, verification]);

    useEffect(() => {
        if (
            !kioskMode ||
            !autoCheckIn ||
            !verification?.can_confirm_check_in ||
            confirmation ||
            confirming
        ) {
            return;
        }

        const reservationId =
            verification.reservation_id ??
            verification.reservation_summary?.id;

        if (!reservationId) {
            return;
        }

        const attemptKey = `${reservationId}:${lastMethod}`;

        if (autoCheckInAttemptRef.current === attemptKey) {
            return;
        }

        autoCheckInAttemptRef.current = attemptKey;
        confirmCheckIn();
    }, [
        autoCheckIn,
        confirmation,
        confirmCheckIn,
        confirming,
        kioskMode,
        lastMethod,
        verification,
    ]);

    useEffect(() => {
        if (!kioskMode || (!verification && !confirmation)) {
            return undefined;
        }

        const timer = window.setTimeout(() => {
            resetResult();
        }, KIOSK_RESET_MS);

        return () => window.clearTimeout(timer);
    }, [confirmation, kioskMode, resetResult, verification]);

    useEffect(() => {
        if (kioskMode) {
            const request = document.documentElement.requestFullscreen?.();
            request?.catch?.(() => {});
            return undefined;
        }

        if (document.fullscreenElement) {
            const exit = document.exitFullscreen?.();
            exit?.catch?.(() => {});
        }

        return undefined;
    }, [kioskMode]);

    useEffect(
        () => () => {
            if (document.fullscreenElement) {
                document.exitFullscreen?.().catch?.(() => {});
            }
        },
        [],
    );

    const changeCanteen = (event) => {
        resetResult();
        setStatusFilter('all');
        router.get(
            route('canteen.scanner.index'),
            { canteen_id: event.target.value },
            { preserveState: true, replace: true, preserveScroll: true },
        );
    };

    const refreshTodayList = () => {
        router.reload({ only: ['reservations'], preserveScroll: true });
    };

    const completeReservation = async (reservation) => {
        if (completingId !== null) {
            return;
        }

        if (
            !window.confirm(
                `Selesaikan reservasi ${reservation.code}? Meja akan langsung bisa dibooking lagi.`,
            )
        ) {
            return;
        }

        setCompletingId(reservation.id);
        setRequestError(null);

        try {
            await postScannerJson(
                route('bookings.complete', reservation.id),
                {},
            );
            refreshTodayList();
        } catch (error) {
            setRequestError(error.message);

            if (error.status === 409) {
                refreshTodayList();
            }
        } finally {
            setCompletingId(null);
        }
    };

    const quickVerify = async (reservation) => {
        if (!reservation.code) {
            return;
        }

        setActiveTab('manual');
        setManualCode(reservation.code);
        const result = await verifyInput(reservation.code, 'manual');

        if (result) {
            resultPanelRef.current?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    };

    const filterCounts = useMemo(() => {
        const counts = { all: todayReservations.length, waiting: 0, active: 0, done: 0 };

        todayReservations.forEach((reservation) => {
            counts[filterCategory(reservation.status)] += 1;
        });

        return counts;
    }, [todayReservations]);

    const filteredReservations = useMemo(
        () =>
            todayReservations.filter(
                (reservation) =>
                    statusFilter === 'all' ||
                    filterCategory(reservation.status) === statusFilter,
            ),
        [statusFilter, todayReservations],
    );

    const content = (
        <>
            <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold text-[#0F172A]">
                        Scanner Kantin
                    </h1>
                    <p className="text-sm text-[#475569]">
                        Verifikasi QR Pass dan pantau booking meja hari ini
                        {today ? ` · ${today}` : ''}.
                    </p>
                </div>

                <div className="flex flex-wrap items-end gap-3">
                    {canteens.length > 1 ? (
                        <div>
                            <label
                                htmlFor="scanner-canteen"
                                className="block text-xs font-semibold uppercase tracking-wide text-[#475569]"
                            >
                                Kantin bertugas
                            </label>
                            <select
                                id="scanner-canteen"
                                value={selectedCanteenId ?? ''}
                                onChange={changeCanteen}
                                className="mt-1 rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm font-medium text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none"
                            >
                                {canteens.map((canteen) => (
                                    <option key={canteen.id} value={canteen.id}>
                                        {canteen.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                    ) : (
                        selectedCanteen && (
                            <p className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-sm font-semibold text-[#0F172A]">
                                {selectedCanteen.name}
                            </p>
                        )
                    )}

                    {selectedCanteen && (
                        <button
                            type="button"
                            onClick={() => setKioskMode((value) => !value)}
                            aria-pressed={kioskMode}
                            className={`rounded-lg px-3.5 py-2 text-sm font-semibold shadow-sm transition ${
                                kioskMode
                                    ? 'bg-[#B91C1C] text-white hover:bg-red-700'
                                    : 'bg-[#0F172A] text-white hover:bg-slate-800'
                            }`}
                        >
                            {kioskMode
                                ? 'Keluar Mode Kiosk'
                                : 'Mode Kiosk (Layar Penuh)'}
                        </button>
                    )}
                </div>
            </div>

            {kioskMode && (
                <p
                    role="status"
                    className="mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs font-medium text-sky-900"
                >
                    Mode kiosk aktif: navigasi utama disembunyikan dan layar
                    hasil otomatis direset setelah 8 detik.
                </p>
            )}

            {selectedCanteen === null ? (
                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-6 text-sm text-[#475569]">
                    Anda belum ditugaskan pada kantin aktif mana pun. Hubungi
                    admin untuk penugasan penjaga kantin.
                </div>
            ) : (
                <>
                    <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
                        <section
                            aria-label="Pemindai kantin"
                            className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm"
                        >
                            <div
                                role="tablist"
                                aria-label="Metode verifikasi"
                                className="mb-4 grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1"
                            >
                                {[
                                    { value: 'camera', label: 'Scan Kamera' },
                                    { value: 'manual', label: 'Input Manual / USB' },
                                ].map((tab) => (
                                    <button
                                        key={tab.value}
                                        type="button"
                                        role="tab"
                                        aria-selected={activeTab === tab.value}
                                        onClick={() => setActiveTab(tab.value)}
                                        className={`rounded-lg px-3 py-2 text-sm font-semibold transition ${
                                            activeTab === tab.value
                                                ? 'bg-white text-[#1D4ED8] shadow-sm'
                                                : 'text-[#475569] hover:text-[#0F172A]'
                                        }`}
                                    >
                                        {tab.label}
                                    </button>
                                ))}
                            </div>

                            {activeTab === 'camera' ? (
                                <Suspense
                                    fallback={
                                        <div
                                            aria-busy="true"
                                            className="flex min-h-[280px] flex-col items-center justify-center rounded-xl bg-slate-900/95 text-sm font-medium text-slate-300 motion-safe:animate-pulse"
                                        >
                                            Memuat pemindai kamera…
                                        </div>
                                    }
                                >
                                    <QrCameraScanner
                                        active
                                        onScan={handleCameraScan}
                                        onSwitchToManual={() =>
                                            setActiveTab('manual')
                                        }
                                    />
                                </Suspense>
                            ) : (
                                <form onSubmit={handleManualSubmit}>
                                    <label
                                        htmlFor="scanner-manual-code"
                                        className="block text-sm font-semibold text-[#0F172A]"
                                    >
                                        Kode Reservasi, PIN 6 Digit, atau
                                        Payload QR
                                    </label>
                                    <input
                                        ref={manualInputRef}
                                        id="scanner-manual-code"
                                        type="text"
                                        value={manualCode}
                                        onChange={(event) =>
                                            setManualCode(event.target.value)
                                        }
                                        onFocus={(event) =>
                                            event.target.select()
                                        }
                                        placeholder="RSV-… / PIN / CSQR1.…"
                                        autoComplete="off"
                                        autoCapitalize="characters"
                                        autoCorrect="off"
                                        spellCheck={false}
                                        className="mt-2 w-full rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2.5 font-mono text-base font-semibold text-[#0F172A] focus:border-[#1D4ED8] focus:outline-none focus:ring-2 focus:ring-blue-100"
                                    />
                                    <p className="mt-2 text-xs leading-relaxed text-[#64748B]">
                                        Untuk alat scanner USB (keyboard-wedge):
                                        fokus tetap di kolom ini, pindai kode,
                                        lalu tekan Enter untuk mengirim.
                                    </p>
                                    <button
                                        type="submit"
                                        disabled={
                                            verifying || manualCode.trim() === ''
                                        }
                                        className="mt-4 w-full rounded-xl bg-[#1D4ED8] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1E40AF] disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {verifying
                                            ? 'Memverifikasi…'
                                            : 'Verifikasi Kode'}
                                    </button>
                                </form>
                            )}

                            {kioskMode && (
                                <label className="mt-4 flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#E2E8F0] bg-slate-50 p-3.5 text-sm text-[#334155]">
                                    <input
                                        type="checkbox"
                                        checked={autoCheckIn}
                                        onChange={(event) =>
                                            setAutoCheckIn(
                                                event.target.checked,
                                            )
                                        }
                                        className="mt-0.5 rounded border-[#CBD5E1] text-[#1D4ED8] focus:ring-[#1D4ED8]"
                                    />
                                    <span>
                                        <span className="font-semibold text-[#0F172A]">
                                            Auto check-in di mode kiosk
                                        </span>
                                        <span className="mt-0.5 block text-xs leading-relaxed text-[#64748B]">
                                            QR/kode yang valid dan siap check-in
                                            langsung dikonfirmasi tanpa tombol
                                            tambahan. Pastikan perangkat ini
                                            memang berada di kantin.
                                        </span>
                                    </span>
                                </label>
                            )}
                        </section>

                        <div ref={resultPanelRef} className="scroll-mt-4">
                            {requestError && (
                                <p
                                    role="alert"
                                    className="mb-4 rounded-2xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900"
                                >
                                    {requestError}
                                </p>
                            )}

                            {verification || confirmation ? (
                                <VerificationResultCard
                                    verification={verification}
                                    confirmation={confirmation}
                                    onConfirmCheckIn={confirmCheckIn}
                                    confirming={confirming}
                                    onReset={resetResult}
                                />
                            ) : (
                                <div className="rounded-2xl border border-dashed border-[#E2E8F0] bg-white p-6 text-sm text-[#475569]">
                                    <p className="font-semibold text-[#0F172A]">
                                        Belum ada hasil verifikasi
                                    </p>
                                    <p className="mt-1 leading-relaxed">
                                        Pindai QR Pass mahasiswa dengan kamera,
                                        masukkan kode reservasi/PIN, atau
                                        arahkan scanner USB ke kolom input
                                        manual.
                                    </p>
                                    {verifying && (
                                        <p className="mt-3 font-medium text-[#1D4ED8]">
                                            Memverifikasi kode…
                                        </p>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>

                    <section className="mt-5 rounded-2xl border border-[#E2E8F0] bg-white shadow-sm">
                        <div className="flex flex-wrap items-start justify-between gap-3 border-b border-[#E2E8F0] px-5 py-4">
                            <div>
                                <h2 className="text-base font-bold text-[#0F172A]">
                                    Booking meja hari ini ·{' '}
                                    {selectedCanteen.name}
                                </h2>
                                <p className="text-sm text-[#475569]">
                                    {todayReservations.length} reservasi
                                    tercatat untuk tanggal ini.
                                </p>
                            </div>

                            <button
                                type="button"
                                onClick={refreshTodayList}
                                className="rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50"
                            >
                                Muat Ulang Daftar
                            </button>
                        </div>

                        <div
                            className="flex flex-wrap gap-2 px-5 pt-4"
                            aria-label="Filter status booking hari ini"
                        >
                            {STATUS_FILTERS.map((filter) => (
                                <button
                                    key={filter.value}
                                    type="button"
                                    aria-pressed={
                                        statusFilter === filter.value
                                    }
                                    onClick={() =>
                                        setStatusFilter(filter.value)
                                    }
                                    className={`rounded-full px-3 py-1.5 text-xs font-semibold transition ${
                                        statusFilter === filter.value
                                            ? 'bg-[#0F172A] text-white'
                                            : 'border border-[#E2E8F0] bg-white text-[#475569] hover:text-[#0F172A]'
                                    }`}
                                >
                                    {filter.label} · {filterCounts[filter.value]}
                                </button>
                            ))}
                        </div>

                        {filteredReservations.length === 0 ? (
                            <p className="px-5 py-6 text-sm text-[#475569]">
                                Tidak ada booking dengan filter ini untuk
                                kantin ini hari ini.
                            </p>
                        ) : (
                            <div className="overflow-x-auto p-2 sm:p-3">
                                <table className="min-w-full divide-y divide-[#E2E8F0] text-sm">
                                    <thead className="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-[#475569]">
                                        <tr>
                                            <th className="px-4 py-3">Jam</th>
                                            <th className="px-4 py-3">Meja</th>
                                            <th className="px-4 py-3">
                                                Mahasiswa
                                            </th>
                                            <th className="px-4 py-3">
                                                Status
                                            </th>
                                            <th className="px-4 py-3">
                                                Check-in
                                            </th>
                                            <th className="px-4 py-3">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-[#E2E8F0]">
                                        {filteredReservations.map(
                                            (reservation) => (
                                                <tr
                                                    key={reservation.id}
                                                    className="cv-auto"
                                                >
                                                    <td className="whitespace-nowrap px-4 py-3 font-medium text-[#0F172A]">
                                                        {
                                                            reservation.time_range_label
                                                        }
                                                    </td>
                                                    <td className="whitespace-nowrap px-4 py-3">
                                                        <span className="font-semibold text-[#0F172A]">
                                                            {
                                                                reservation.table_code
                                                            }
                                                        </span>
                                                        <span className="ml-1 text-xs text-[#475569]">
                                                            {reservation.zone}
                                                        </span>
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <span className="block font-medium text-[#0F172A]">
                                                            {
                                                                reservation.student_name
                                                            }
                                                        </span>
                                                        <span className="block text-xs text-[#475569]">
                                                            {
                                                                reservation.student_nim
                                                            }{' '}
                                                            ·{' '}
                                                            {
                                                                reservation.participant_count
                                                            }{' '}
                                                            orang
                                                        </span>
                                                    </td>
                                                    <td className="whitespace-nowrap px-4 py-3">
                                                        <span
                                                            className={`inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold ${
                                                                STATUS_STYLES[
                                                                    reservation
                                                                        .status
                                                                ] ??
                                                                'border-slate-200 bg-slate-100 text-slate-600'
                                                            }`}
                                                        >
                                                            {
                                                                reservation.status_label
                                                            }
                                                        </span>
                                                    </td>
                                                    <td className="whitespace-nowrap px-4 py-3 text-xs text-[#475569]">
                                                        {reservation.checked_in_at_local
                                                            ? `${reservation.checked_in_at_local} · ${reservation.checked_in_by_name ?? 'petugas'}`
                                                            : '—'}
                                                    </td>
                                                    <td className="whitespace-nowrap px-4 py-3">
                                                        {reservation.code ? (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    quickVerify(
                                                                        reservation,
                                                                    )
                                                                }
                                                                disabled={
                                                                    verifying
                                                                }
                                                                className="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-60"
                                                            >
                                                                Cek
                                                                Verifikasi
                                                            </button>
                                                        ) : (
                                                            '—'
                                                        )}
                                                        {reservation.can_complete && (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    completeReservation(
                                                                        reservation,
                                                                    )
                                                                }
                                                                disabled={
                                                                    completingId ===
                                                                    reservation.id
                                                                }
                                                                className="ml-2 rounded-lg border border-[#0F766E]/30 bg-teal-50/70 px-2.5 py-1.5 text-xs font-semibold text-[#0F766E] transition hover:bg-teal-100/70 disabled:cursor-not-allowed disabled:opacity-60"
                                                            >
                                                                {completingId ===
                                                                reservation.id
                                                                    ? 'Proses…'
                                                                    : 'Selesai'}
                                                            </button>
                                                        )}
                                                    </td>
                                                </tr>
                                            ),
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </>
            )}
        </>
    );

    if (kioskMode) {
        return (
            <div className="min-h-screen bg-[#F8FAFC] text-[#0F172A]">
                <Head title="Scanner Kantin — Mode Kiosk" />
                <div className="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6">
                    {content}
                </div>
            </div>
        );
    }

    return (
        <AppLayout title="Scanner Kantin">
            <Head title="Scanner Kantin" />
            {content}
        </AppLayout>
    );
}
