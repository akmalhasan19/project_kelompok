/**
 * Komponen tombol inti CampusSpace dengan varian primary/secondary/ghost/danger
 * serta state loading dan disabled.
 */
const VARIANT_CLASSES = {
    primary:
        'bg-[#1D4ED8] text-white border-transparent shadow-sm hover:bg-[#1E40AF] active:bg-[#1E3A8A]',
    secondary:
        'bg-white text-[#0F172A] border-[#E2E8F0] shadow-sm hover:bg-slate-50',
    ghost: 'bg-transparent text-[#475569] border-transparent hover:bg-slate-100 hover:text-[#0F172A]',
    danger: 'bg-[#B91C1C] text-white border-transparent shadow-sm hover:bg-red-800',
};

const SIZE_CLASSES = {
    sm: 'min-h-[36px] px-3 py-1.5 text-xs',
    md: 'min-h-[42px] px-4 py-2 text-sm',
    lg: 'min-h-[48px] px-5 py-2.5 text-base',
};

export default function Button({
    type = 'button',
    variant = 'primary',
    size = 'md',
    loading = false,
    disabled = false,
    className = '',
    children,
    ...props
}) {
    const isDisabled = disabled || loading;

    return (
        <button
            type={type}
            disabled={isDisabled}
            aria-busy={loading || undefined}
            className={`inline-flex items-center justify-center gap-2 rounded-[10px] border font-semibold transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1D4ED8] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 ${
                VARIANT_CLASSES[variant] ?? VARIANT_CLASSES.primary
            } ${SIZE_CLASSES[size] ?? SIZE_CLASSES.md} ${className}`}
            {...props}
        >
            {loading && (
                <svg
                    aria-hidden="true"
                    className="h-4 w-4 motion-safe:animate-spin"
                    viewBox="0 0 24 24"
                    fill="none"
                >
                    <circle
                        className="opacity-25"
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        strokeWidth="4"
                    />
                    <path
                        className="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                    />
                </svg>
            )}
            <span>{children}</span>
        </button>
    );
}
