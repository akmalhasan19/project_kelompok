import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import { useForm } from '@inertiajs/react';

export default function CancelReservationModal({
    reservation,
    show = false,
    isForceCancel = false,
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
        <Modal show={show} maxWidth="md" onClose={handleClose}>
            <form onSubmit={handleSubmit} className="p-6">
                <h2 className="text-lg font-bold text-[#0F172A]">
                    {isForceCancel
                        ? 'Force-Cancel Reservasi (Admin)'
                        : 'Batalkan Reservasi'}
                </h2>

                <p className="mt-2 text-sm text-[#475569]">
                    Anda akan membatalkan reservasi{' '}
                    <strong className="text-[#0F172A]">
                        {reservation.code}
                    </strong>{' '}
                    ({reservation.resource_name}).
                </p>

                <div className="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-[#B45309]">
                    <p className="font-semibold">Konsekuensi pembatalan:</p>
                    <ul className="mt-1 list-disc space-y-1 pl-4">
                        <li>
                            Status reservasi akan berubah menjadi{' '}
                            <strong>Dibatalkan</strong> dan tidak dapat
                            dikembalikan.
                        </li>
                        <li>
                            Slot ruangan atau klaim meja kantin akan langsung
                            dilepas agar dapat dipakai pengguna lain.
                        </li>
                        <li>
                            Alasan pembatalan dicatat pada riwayat status dan
                            audit log.
                        </li>
                    </ul>
                </div>

                {errors.booking && (
                    <div
                        role="alert"
                        className="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-[#B91C1C]"
                    >
                        {errors.booking}
                    </div>
                )}

                <div className="mt-4">
                    <label
                        htmlFor="cancel_reason"
                        className="block text-sm font-medium text-[#0F172A]"
                    >
                        Alasan pembatalan{' '}
                        <span className="text-[#B91C1C]">*</span>
                    </label>
                    <textarea
                        id="cancel_reason"
                        name="reason"
                        rows="3"
                        required
                        minLength={5}
                        maxLength={255}
                        placeholder="Jelaskan alasan pembatalan (minimal 5 karakter)…"
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                        className="mt-1 block w-full rounded-lg border-[#E2E8F0] text-sm focus:border-[#B91C1C] focus:ring-[#B91C1C]"
                    />
                    <div className="mt-1 flex items-center justify-between text-xs text-[#475569]">
                        <span>Minimal 5 karakter</span>
                        <span>{data.reason.trim().length}/255</span>
                    </div>
                    <InputError message={errors.reason} className="mt-1" />
                </div>

                <div className="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={processing}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-4 py-2 text-sm font-medium text-[#0F172A] hover:bg-slate-50 disabled:opacity-60"
                    >
                        Tutup
                    </button>
                    <button
                        type="submit"
                        disabled={processing || data.reason.trim().length < 5}
                        className="rounded-lg bg-[#B91C1C] px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-800 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {processing
                            ? 'Membatalkan…'
                            : isForceCancel
                              ? 'Konfirmasi Force-Cancel'
                              : 'Ya, Batalkan Reservasi'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
