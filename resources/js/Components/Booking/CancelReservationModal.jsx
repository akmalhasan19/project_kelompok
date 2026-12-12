import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import { useForm } from '@inertiajs/react';

export default function CancelReservationModal({
    reservation,
    show = false,
    isForceCancel = false,
    isDark = false,
    onClose,
}) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({
            reason: '',
        });

    const handleClose = () => {
        if (processing) {
            return;
        }

        clearErrors();
        reset();
        onClose();
    };

    const handleSubmit = (event) => {
        event.preventDefault();

        if (processing) {
            return;
        }

        post(route('bookings.cancel', reservation.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose();
            },
        });
    };

    return (
        <Modal show={show} maxWidth="md" isDark={isDark} onClose={handleClose}>
            <form onSubmit={handleSubmit} className="p-6">
                <div className="flex items-start justify-between gap-3">
                    <div className="flex items-center gap-2.5">
                        <svg
                            aria-hidden="true"
                            className={`h-5 w-5 shrink-0 ${
                                isDark ? 'text-red-400' : 'text-[#DC2626]'
                            }`}
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                            <line x1="12" y1="9" x2="12" y2="13" />
                            <line x1="12" y1="17" x2="12.01" y2="17" />
                        </svg>
                        <h2
                            className={`font-display text-lg font-extrabold ${
                                isDark ? 'text-white' : 'text-[#0F172A]'
                            }`}
                        >
                            {isForceCancel
                                ? 'Force-Cancel Reservasi (Admin)'
                                : 'Batalkan Reservasi'}
                        </h2>
                    </div>

                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={processing}
                        aria-label="Tutup modal"
                        className={`rounded-lg p-1 transition disabled:opacity-50 ${
                            isDark
                                ? 'text-slate-400 hover:bg-slate-800 hover:text-white'
                                : 'text-[#64748B] hover:bg-slate-100 hover:text-[#0F172A]'
                        }`}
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

                <p
                    className={`mt-3 text-sm leading-relaxed ${
                        isDark ? 'text-slate-300' : 'text-[#475569]'
                    }`}
                >
                    Apakah Anda yakin ingin membatalkan reservasi ini? Reservasi
                    yang dibatalkan tidak dapat dikembalikan.
                </p>

                {reservation?.code && (
                    <div
                        className={`mt-2.5 inline-flex items-center gap-2 rounded-lg px-2.5 py-1 text-xs font-medium ${
                            isDark
                                ? 'bg-slate-800 text-slate-300'
                                : 'bg-slate-100 text-[#334155]'
                        }`}
                    >
                        <span
                            className={`font-mono font-semibold ${
                                isDark ? 'text-white' : 'text-[#0F172A]'
                            }`}
                        >
                            {reservation.code.startsWith('#')
                                ? reservation.code
                                : `#${reservation.code}`}
                        </span>
                        {reservation.resource_name && (
                            <>
                                <span>·</span>
                                <span className="truncate">
                                    {reservation.resource_name}
                                </span>
                            </>
                        )}
                    </div>
                )}

                {errors.booking && (
                    <div
                        role="alert"
                        className={`mt-3 rounded-xl border px-3 py-2 text-xs font-medium ${
                            isDark
                                ? 'border-red-500/40 bg-red-950/50 text-red-300'
                                : 'border-red-200 bg-red-50 text-[#B91C1C]'
                        }`}
                    >
                        {errors.booking}
                    </div>
                )}

                <div className="mt-4">
                    <label
                        htmlFor="cancel_reason"
                        className={`block text-sm font-semibold ${
                            isDark ? 'text-slate-100' : 'text-[#0F172A]'
                        }`}
                    >
                        Alasan pembatalan{' '}
                        <span className="text-[#DC2626]">*</span>
                    </label>
                    <textarea
                        id="cancel_reason"
                        name="reason"
                        rows="3"
                        required
                        minLength={5}
                        maxLength={255}
                        placeholder="Contoh: Ada perubahan jadwal kegiatan..."
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                        className={`mt-1.5 block w-full rounded-xl text-sm focus:border-[#DC2626] focus:ring-[#DC2626] ${
                            isDark
                                ? 'border-slate-700 bg-slate-800/80 text-white placeholder:text-slate-500'
                                : 'border-[#E2E8F0] bg-white text-[#0F172A] placeholder:text-[#94A3B8]'
                        }`}
                    />
                    <div
                        className={`mt-1.5 flex items-center justify-between text-xs ${
                            isDark ? 'text-slate-400' : 'text-[#64748B]'
                        }`}
                    >
                        <span>Minimal 5 karakter</span>
                        <span>{data.reason.trim().length}/255</span>
                    </div>
                    <InputError message={errors.reason} className="mt-1" />
                </div>

                <div className="mt-6 grid grid-cols-2 gap-3">
                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={processing}
                        className={`rounded-xl border px-4 py-2.5 text-sm font-semibold transition disabled:opacity-60 ${
                            isDark
                                ? 'border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700'
                                : 'border-[#E2E8F0] bg-white text-[#0F172A] hover:bg-slate-50'
                        }`}
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        disabled={processing || data.reason.trim().length < 5}
                        className="rounded-xl bg-[#DC2626] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B91C1C] disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {processing
                            ? 'Membatalkan…'
                            : isForceCancel
                              ? 'Force-Cancel'
                              : 'Ya, Batalkan Reservasi'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
