import { Link } from '@inertiajs/react';
import Button from './Button';

/**
 * Tampilan empty state dengan ilustrasi ringan, penjelasan penyebab, dan CTA berikutnya.
 */
export default function EmptyState({
    title = 'Belum ada data',
    description = '',
    actionLabel = null,
    actionHref = null,
    onAction = null,
    className = '',
}) {
    return (
        <div
            className={`flex flex-col items-center justify-center rounded-2xl border border-dashed border-[#E2E8F0] bg-slate-50/80 px-6 py-8 text-center ${className}`}
        >
            <span
                aria-hidden="true"
                className="inline-flex h-12 w-12 items-center justify-center rounded-full bg-white text-[#475569] shadow-tokenSm ring-1 ring-[#E2E8F0]"
            >
                <svg
                    className="h-6 w-6"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.8"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </span>

            <p className="mt-3 text-sm font-bold text-[#0F172A]">{title}</p>
            {description && (
                <p className="mt-1 max-w-md text-xs leading-5 text-[#475569]">
                    {description}
                </p>
            )}

            {actionLabel && actionHref && (
                <Link
                    href={actionHref}
                    className="mt-4 inline-flex min-h-[40px] items-center justify-center rounded-[10px] bg-[#1D4ED8] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#1E40AF]"
                >
                    {actionLabel}
                </Link>
            )}

            {actionLabel && !actionHref && typeof onAction === 'function' && (
                <Button
                    size="sm"
                    onClick={onAction}
                    className="mt-4"
                >
                    {actionLabel}
                </Button>
            )}
        </div>
    );
}
