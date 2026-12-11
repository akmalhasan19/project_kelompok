import { Link } from '@inertiajs/react';
import { memo } from 'react';
import Button from './Button';
import EmptyState from './EmptyState';

/**
 * Tabel data responsif dengan state loading skeleton, error + retry, empty state,
 * pagination server-side, dan transformasi otomatis ke card list pada mobile (< 768 px).
 */
export default memo(function DataTable({
    columns = [],
    rows = [],
    keyField = 'id',
    loading = false,
    error = null,
    onRetry = null,
    emptyTitle = 'Tidak ada data',
    emptyDescription = '',
    emptyActionLabel = null,
    emptyActionHref = null,
    paginationLinks = [],
    renderMobileCard = null,
    caption = '',
}) {
    if (loading) {
        return (
            <div
                aria-busy="true"
                aria-label="Memuat data tabel"
                className="space-y-3"
            >
                {Array.from({ length: 4 }).map((_, idx) => (
                    <div
                        key={idx}
                        className="h-14 rounded-xl border border-[#E2E8F0] bg-slate-100 motion-safe:animate-pulse"
                    />
                ))}
            </div>
        );
    }

    if (error) {
        return (
            <div
                role="alert"
                className="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-[#B91C1C]"
            >
                <p className="font-semibold">Gagal memuat data</p>
                <p className="mt-1 text-xs">{error}</p>
                {typeof onRetry === 'function' && (
                    <Button
                        variant="danger"
                        size="sm"
                        onClick={onRetry}
                        className="mt-3"
                    >
                        Coba lagi
                    </Button>
                )}
            </div>
        );
    }

    if (rows.length === 0) {
        return (
            <EmptyState
                title={emptyTitle}
                description={emptyDescription}
                actionLabel={emptyActionLabel}
                actionHref={emptyActionHref}
            />
        );
    }

    return (
        <div className="min-w-0">
            {/* Tampilan kartu untuk mobile (< 768 px) agar tidak ada horizontal scroll */}
            <div className="space-y-3 md:hidden">
                {rows.map((row, rowIndex) => {
                    const rowKey = row[keyField] ?? rowIndex;

                    if (typeof renderMobileCard === 'function') {
                        return (
                            <div key={rowKey}>
                                {renderMobileCard(row, rowIndex)}
                            </div>
                        );
                    }

                    return (
                        <article
                            key={rowKey}
                            className="cv-auto rounded-xl border border-[#E2E8F0] bg-white p-3.5 text-xs shadow-tokenSm"
                        >
                            <dl className="space-y-2">
                                {columns.map((column) => (
                                    <div
                                        key={column.key}
                                        className="flex items-start justify-between gap-3"
                                    >
                                        <dt className="shrink-0 font-semibold text-[#475569]">
                                            {column.label}
                                        </dt>
                                        <dd className="min-w-0 text-right text-[#0F172A]">
                                            {typeof column.render === 'function'
                                                ? column.render(row)
                                                : (row[column.key] ?? '—')}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </article>
                    );
                })}
            </div>

            {/* Tabel desktop (>= 768 px) */}
            <div className="hidden overflow-x-auto md:block">
                <table className="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    {caption && <caption className="sr-only">{caption}</caption>}
                    <thead className="bg-slate-50 text-xs uppercase text-[#475569]">
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    scope="col"
                                    className={`px-3 py-2.5 font-semibold ${
                                        column.headerClassName ?? ''
                                    }`}
                                >
                                    {column.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#E2E8F0] bg-white">
                        {rows.map((row, rowIndex) => (
                            <tr
                                key={row[keyField] ?? rowIndex}
                                className="cv-auto hover:bg-slate-50/70"
                            >
                                {columns.map((column) => (
                                    <td
                                        key={column.key}
                                        className={`px-3 py-3 ${
                                            column.cellClassName ?? ''
                                        }`}
                                    >
                                        {typeof column.render === 'function'
                                            ? column.render(row)
                                            : (row[column.key] ?? '—')}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            {paginationLinks && paginationLinks.length > 3 && (
                <nav
                    aria-label="Navigasi halaman tabel"
                    className="mt-4 flex flex-wrap items-center justify-end gap-1"
                >
                    {paginationLinks.map((link, idx) =>
                        link.url ? (
                            <Link
                                key={idx}
                                href={link.url}
                                prefetch
                                preserveScroll
                                aria-current={link.active ? 'page' : undefined}
                                className={`inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                                    link.active
                                        ? 'bg-[#1D4ED8] text-white'
                                        : 'border border-[#E2E8F0] bg-white text-[#475569] hover:bg-slate-50 hover:text-[#0F172A]'
                                }`}
                                dangerouslySetInnerHTML={{
                                    __html: link.label,
                                }}
                            />
                        ) : (
                            <span
                                key={idx}
                                aria-disabled="true"
                                className="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg px-3 py-1.5 text-xs text-[#475569] opacity-60"
                                dangerouslySetInnerHTML={{
                                    __html: link.label,
                                }}
                            />
                        ),
                    )}
                </nav>
            )}
        </div>
    );
});
