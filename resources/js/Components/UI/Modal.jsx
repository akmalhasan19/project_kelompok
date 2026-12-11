import { useFocusTrap } from '@/Hooks/useFocus';
import { useCallback, useId, useRef } from 'react';

const MAX_WIDTH_CLASSES = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-md',
    lg: 'sm:max-w-lg',
    xl: 'sm:max-w-xl',
    '2xl': 'sm:max-w-2xl',
};

/**
 * Dialog modal aksesibel dengan focus trap, tombol ESC, scroll lock,
 * pengembalian fokus ke pemicu, dan atribut `aria-modal`.
 */
export default function Modal({
    open = false,
    onClose,
    title = '',
    description = '',
    maxWidth = 'lg',
    closeable = true,
    footer = null,
    children,
}) {
    const dialogRef = useRef(null);
    const titleId = useId();
    const descId = useId();

    const handleClose = useCallback(() => {
        if (closeable && typeof onClose === 'function') {
            onClose();
        }
    }, [closeable, onClose]);

    useFocusTrap(open, dialogRef, {
        onClose: handleClose,
        lockScroll: true,
    });

    if (!open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4"
            role="presentation"
        >
            <div
                aria-hidden="true"
                onClick={handleClose}
                className="animate-modal-backdrop fixed inset-0 bg-slate-900/55"
            />

            <div
                ref={dialogRef}
                role="dialog"
                aria-modal="true"
                aria-labelledby={title ? titleId : undefined}
                aria-describedby={description ? descId : undefined}
                tabIndex={-1}
                className={`animate-modal-panel relative z-10 w-full rounded-2xl border border-[#E2E8F0] bg-white shadow-tokenMd focus:outline-none ${
                    MAX_WIDTH_CLASSES[maxWidth] ?? MAX_WIDTH_CLASSES.lg
                }`}
            >
                {(title || closeable) && (
                    <div className="flex items-start justify-between gap-3 border-b border-[#E2E8F0] px-5 py-4">
                        <div className="min-w-0">
                            {title && (
                                <h2
                                    id={titleId}
                                    className="text-base font-bold text-[#0F172A]"
                                >
                                    {title}
                                </h2>
                            )}
                            {description && (
                                <p
                                    id={descId}
                                    className="mt-1 text-xs text-[#475569]"
                                >
                                    {description}
                                </p>
                            )}
                        </div>
                        {closeable && (
                            <button
                                type="button"
                                onClick={handleClose}
                                aria-label="Tutup dialog"
                                className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#475569] transition hover:bg-slate-100 hover:text-[#0F172A]"
                            >
                                <svg
                                    aria-hidden="true"
                                    className="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.2"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        )}
                    </div>
                )}

                <div className="max-h-[75vh] overflow-y-auto px-5 py-4">
                    {children}
                </div>

                {footer && (
                    <div className="flex flex-wrap items-center justify-end gap-2 border-t border-[#E2E8F0] bg-slate-50/70 px-5 py-3 rounded-b-2xl">
                        {footer}
                    </div>
                )}
            </div>
        </div>
    );
}
