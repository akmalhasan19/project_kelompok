import { memo, useEffect, useState } from 'react';

const VARIANT_CONFIG = {
    success: {
        role: 'status',
        live: 'polite',
        classes: 'border-green-300 bg-green-50 text-[#15803D]',
        icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        autoDismissMs: 5000,
    },
    warning: {
        role: 'status',
        live: 'polite',
        classes: 'border-amber-300 bg-amber-50 text-[#92400E]',
        icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        autoDismissMs: 6000,
    },
    error: {
        role: 'alert',
        live: 'assertive',
        classes: 'border-red-300 bg-red-50 text-[#B91C1C]',
        icon: 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        autoDismissMs: 0, // Error penting tidak auto-dismiss
    },
    info: {
        role: 'status',
        live: 'polite',
        classes: 'border-blue-300 bg-blue-50 text-[#1D4ED8]',
        icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        autoDismissMs: 5000,
    },
};

/**
 * Notifikasi toast aksesibel dengan ikon + teks, auto-dismiss kecuali error penting.
 */
export default memo(function Toast({
    variant = 'info',
    message = '',
    onDismiss,
    autoDismiss = true,
    className = '',
}) {
    const [visible, setVisible] = useState(Boolean(message));
    const config = VARIANT_CONFIG[variant] ?? VARIANT_CONFIG.info;

    useEffect(() => {
        setVisible(Boolean(message));
    }, [message]);

    useEffect(() => {
        if (!visible || !autoDismiss || config.autoDismissMs <= 0) {
            return undefined;
        }

        const timer = window.setTimeout(() => {
            setVisible(false);
            if (typeof onDismiss === 'function') {
                onDismiss();
            }
        }, config.autoDismissMs);

        return () => window.clearTimeout(timer);
    }, [visible, autoDismiss, config.autoDismissMs, onDismiss]);

    if (!visible || !message) {
        return null;
    }

    const handleClose = () => {
        setVisible(false);
        if (typeof onDismiss === 'function') {
            onDismiss();
        }
    };

    return (
        <div
            role={config.role}
            aria-live={config.live}
            className={`flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm font-medium shadow-tokenSm ${config.classes} ${className}`}
        >
            <div className="flex items-start gap-2.5">
                <svg
                    aria-hidden="true"
                    className="mt-0.5 h-5 w-5 shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d={config.icon} />
                </svg>
                <span>{message}</span>
            </div>
            <button
                type="button"
                onClick={handleClose}
                aria-label="Tutup pemberitahuan"
                className="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md opacity-80 transition hover:bg-black/5 hover:opacity-100"
            >
                <svg
                    aria-hidden="true"
                    className="h-4 w-4"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        d="M6 18L18 6M6 6l12 12"
                    />
                </svg>
            </button>
        </div>
    );
});
