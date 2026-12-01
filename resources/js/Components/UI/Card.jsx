/**
 * Kontainer kartu standar design system CampusSpace.
 */
export default function Card({
    as: Component = 'section',
    title = null,
    subtitle = null,
    action = null,
    footer = null,
    padded = true,
    className = '',
    children,
    ...props
}) {
    return (
        <Component
            className={`min-w-0 rounded-2xl border border-[#E2E8F0] bg-white shadow-tokenSm ${
                padded ? 'p-5' : ''
            } ${className}`}
            {...props}
        >
            {(title || subtitle || action) && (
                <div
                    className={`flex flex-wrap items-start justify-between gap-3 ${
                        padded ? 'mb-4' : 'border-b border-[#E2E8F0] p-5'
                    }`}
                >
                    <div className="min-w-0">
                        {title && (
                            <h2 className="text-base font-bold text-[#0F172A]">
                                {title}
                            </h2>
                        )}
                        {subtitle && (
                            <p className="mt-0.5 text-xs text-[#475569]">
                                {subtitle}
                            </p>
                        )}
                    </div>
                    {action && <div className="shrink-0">{action}</div>}
                </div>
            )}

            {children}

            {footer && (
                <div
                    className={
                        padded
                            ? 'mt-4 border-t border-[#E2E8F0] pt-4'
                            : 'border-t border-[#E2E8F0] px-5 py-4'
                    }
                >
                    {footer}
                </div>
            )}
        </Component>
    );
}
