import { useState } from 'react';

/**
 * Grafik batang SVG ringan untuk tren reservasi harian dengan fallback tabel aksesibel.
 */
export default function TrendChart({
    data = [],
    title = 'Tren Reservasi Harian',
    periodLabel = '',
}) {
    const [showTable, setShowTable] = useState(false);

    const hasData = data.length > 0 && data.some((item) => (item.total ?? 0) > 0);
    const maxValue = Math.max(
        1,
        ...data.map((item) => Math.max(item.total ?? 0, item.confirmed ?? 0)),
    );

    const chartHeight = 180;
    const topPadding = 16;
    const bottomPadding = 32;
    const plotHeight = chartHeight - topPadding - bottomPadding;
    const barSlotWidth = data.length > 15 ? 24 : 40;
    const svgWidth = Math.max(320, data.length * barSlotWidth + 32);

    return (
        <section
            aria-label={title}
            className="min-w-0 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 className="text-base font-bold text-[#0F172A]">
                        {title}
                    </h2>
                    {periodLabel && (
                        <p className="mt-0.5 text-xs text-[#475569]">
                            Periode: {periodLabel} (WIB)
                        </p>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <div className="flex items-center gap-3 text-xs text-[#475569]">
                        <span className="inline-flex items-center gap-1.5">
                            <span
                                aria-hidden="true"
                                className="h-2.5 w-2.5 rounded-sm bg-[#1D4ED8]"
                            />
                            Total
                        </span>
                        <span className="inline-flex items-center gap-1.5">
                            <span
                                aria-hidden="true"
                                className="h-2.5 w-2.5 rounded-sm bg-[#0F766E]"
                            />
                            Terkonfirmasi
                        </span>
                    </div>

                    <button
                        type="button"
                        onClick={() => setShowTable((prev) => !prev)}
                        aria-expanded={showTable}
                        className="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1 text-xs font-semibold text-[#0F172A] transition hover:bg-slate-50"
                    >
                        {showTable ? 'Sembunyikan tabel' : 'Lihat tabel data'}
                    </button>
                </div>
            </div>

            {!hasData ? (
                <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-6 text-center">
                    <p className="text-sm font-semibold text-[#0F172A]">
                        Belum ada data reservasi pada periode ini
                    </p>
                    <p className="mt-1 text-xs text-[#475569]">
                        Grafik akan muncul otomatis setelah reservasi tercatat
                        dalam rentang tanggal terpilih.
                    </p>
                </div>
            ) : (
                <div className="mt-4 overflow-x-auto">
                    <svg
                        role="img"
                        aria-label={`${title} — ${periodLabel}`}
                        viewBox={`0 0 ${svgWidth} ${chartHeight}`}
                        className="h-48 w-full min-w-[300px]"
                    >
                        {[0, 0.5, 1].map((ratio) => {
                            const y = topPadding + plotHeight * (1 - ratio);
                            const tickVal = Math.round(maxValue * ratio);

                            return (
                                <g key={ratio}>
                                    <line
                                        x1="28"
                                        x2={svgWidth - 8}
                                        y1={y}
                                        y2={y}
                                        stroke="#E2E8F0"
                                        strokeDasharray={ratio === 0 ? '' : '3 3'}
                                    />
                                    <text
                                        x="22"
                                        y={y + 4}
                                        textAnchor="end"
                                        fontSize="10"
                                        fill="#475569"
                                    >
                                        {tickVal}
                                    </text>
                                </g>
                            );
                        })}

                        {data.map((item, idx) => {
                            const xBase = 32 + idx * barSlotWidth;
                            const totalHeight = Math.round(
                                ((item.total ?? 0) / maxValue) * plotHeight,
                            );
                            const confirmedHeight = Math.round(
                                ((item.confirmed ?? 0) / maxValue) * plotHeight,
                            );
                            const barWidth = Math.max(
                                6,
                                Math.floor((barSlotWidth - 10) / 2),
                            );
                            const showLabel =
                                data.length <= 14 ||
                                idx % Math.ceil(data.length / 10) === 0 ||
                                idx === data.length - 1;

                            return (
                                <g key={item.date}>
                                    <rect
                                        x={xBase}
                                        y={
                                            topPadding +
                                            plotHeight -
                                            totalHeight
                                        }
                                        width={barWidth}
                                        height={Math.max(0, totalHeight)}
                                        rx="2"
                                        fill="#1D4ED8"
                                    >
                                        <title>
                                            {`${item.label}: ${item.total} total reservasi`}
                                        </title>
                                    </rect>
                                    <rect
                                        x={xBase + barWidth + 2}
                                        y={
                                            topPadding +
                                            plotHeight -
                                            confirmedHeight
                                        }
                                        width={barWidth}
                                        height={Math.max(0, confirmedHeight)}
                                        rx="2"
                                        fill="#0F766E"
                                    >
                                        <title>
                                            {`${item.label}: ${item.confirmed} terkonfirmasi`}
                                        </title>
                                    </rect>
                                    {showLabel && (
                                        <text
                                            x={xBase + barWidth}
                                            y={chartHeight - 10}
                                            textAnchor="middle"
                                            fontSize="9"
                                            fill="#475569"
                                        >
                                            {item.label}
                                        </text>
                                    )}
                                </g>
                            );
                        })}
                    </svg>
                </div>
            )}

            {/* Tabel alternatif aksesibel untuk screen reader & pengguna yang memilih tampilan angka */}
            <div className={showTable ? 'mt-4 overflow-x-auto' : 'sr-only'}>
                <table className="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                    <caption className="sr-only">
                        Tabel data {title} ({periodLabel})
                    </caption>
                    <thead className="bg-slate-50 text-[#475569]">
                        <tr>
                            <th scope="col" className="px-3 py-2 font-semibold">
                                Tanggal
                            </th>
                            <th scope="col" className="px-3 py-2 font-semibold">
                                Total
                            </th>
                            <th scope="col" className="px-3 py-2 font-semibold">
                                Terkonfirmasi
                            </th>
                            <th scope="col" className="px-3 py-2 font-semibold">
                                Dibatalkan
                            </th>
                            <th scope="col" className="px-3 py-2 font-semibold">
                                No-show
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#E2E8F0]">
                        {data.map((item) => (
                            <tr key={item.date}>
                                <td className="px-3 py-1.5 font-medium text-[#0F172A]">
                                    {item.label} ({item.date})
                                </td>
                                <td className="px-3 py-1.5 text-[#0F172A]">
                                    {item.total}
                                </td>
                                <td className="px-3 py-1.5 text-[#0F766E]">
                                    {item.confirmed}
                                </td>
                                <td className="px-3 py-1.5 text-[#475569]">
                                    {item.cancelled}
                                </td>
                                <td className="px-3 py-1.5 text-[#B91C1C]">
                                    {item.no_show}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}
