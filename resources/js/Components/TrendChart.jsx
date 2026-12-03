import { useState } from 'react';

function buildSmoothPath(points) {
    if (points.length === 0) {
        return '';
    }
    if (points.length === 1) {
        return `M ${points[0].x} ${points[0].y}`;
    }

    let d = `M ${points[0].x} ${points[0].y}`;
    for (let i = 0; i < points.length - 1; i++) {
        const p0 = points[i];
        const p1 = points[i + 1];
        const cx = (p0.x + p1.x) / 2;
        d += ` C ${cx} ${p0.y}, ${cx} ${p1.y}, ${p1.x} ${p1.y}`;
    }
    return d;
}

/**
 * Grafik tren reservasi harian: mendukung mode dual-line (`Ruangan` vs `Kantin`)
 * dengan tooltip interaktif serta mode batang (`bar`) dan tabel data aksesibel.
 */
export default function TrendChart({
    data = [],
    title = 'Tren Reservasi Harian',
    periodLabel = '',
    mode = 'bar',
}) {
    const [showTable, setShowTable] = useState(false);
    const [hoveredIndex, setHoveredIndex] = useState(null);

    const isDualLine = mode === 'dual-line';

    const hasData =
        data.length > 0 &&
        data.some(
            (item) =>
                (item.total ?? 0) > 0 ||
                (item.room_count ?? 0) > 0 ||
                (item.canteen_count ?? 0) > 0,
        );

    const maxValue = Math.max(
        1,
        ...data.map((item) =>
            isDualLine
                ? Math.max(item.room_count ?? 0, item.canteen_count ?? 0)
                : Math.max(item.total ?? 0, item.confirmed ?? 0),
        ),
    );

    // Nice rounded Y-axis ceiling (multiple of 4 for clean 4-step ticks)
    const yMax = Math.max(4, Math.ceil(maxValue / 4) * 4);

    if (isDualLine) {
        const svgWidth = 640;
        const svgHeight = 220;
        const leftPad = 40;
        const rightPad = 18;
        const topPad = 18;
        const bottomPad = 30;
        const plotW = svgWidth - leftPad - rightPad;
        const plotH = svgHeight - topPad - bottomPad;

        const stepX = data.length > 1 ? plotW / (data.length - 1) : 0;

        const roomPoints = data.map((item, idx) => ({
            x:
                data.length === 1
                    ? leftPad + plotW / 2
                    : leftPad + idx * stepX,
            y: topPad + plotH * (1 - (item.room_count ?? 0) / yMax),
            val: item.room_count ?? 0,
        }));

        const canteenPoints = data.map((item, idx) => ({
            x:
                data.length === 1
                    ? leftPad + plotW / 2
                    : leftPad + idx * stepX,
            y: topPad + plotH * (1 - (item.canteen_count ?? 0) / yMax),
            val: item.canteen_count ?? 0,
        }));

        const roomLine = buildSmoothPath(roomPoints);
        const canteenLine = buildSmoothPath(canteenPoints);

        const roomArea =
            roomPoints.length > 0
                ? `${roomLine} L ${roomPoints[roomPoints.length - 1].x} ${topPad + plotH} L ${roomPoints[0].x} ${topPad + plotH} Z`
                : '';
        const canteenArea =
            canteenPoints.length > 0
                ? `${canteenLine} L ${canteenPoints[canteenPoints.length - 1].x} ${topPad + plotH} L ${canteenPoints[0].x} ${topPad + plotH} Z`
                : '';

        const activeIndex =
            hoveredIndex !== null && data[hoveredIndex] ? hoveredIndex : null;
        const activePoint = activeIndex !== null ? data[activeIndex] : null;
        const activeX = activeIndex !== null ? roomPoints[activeIndex].x : 0;

        // Show ~6 X-axis labels cleanly
        const labelStep = Math.max(1, Math.ceil(data.length / 6));

        return (
            <section
                aria-label={title}
                className="min-w-0 rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm"
            >
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 text-[#1D4ED8]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
                        </svg>
                        <h2 className="text-base font-bold text-[#0F172A]">
                            {title}
                        </h2>
                    </div>

                    <div className="flex flex-wrap items-center gap-4">
                        <div className="flex items-center gap-3 text-xs font-medium text-[#475569]">
                            <span className="inline-flex items-center gap-1.5">
                                <span
                                    aria-hidden="true"
                                    className="h-2.5 w-2.5 rounded-full bg-[#1D4ED8]"
                                />
                                Ruangan
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <span
                                    aria-hidden="true"
                                    className="h-2.5 w-2.5 rounded-full bg-[#059669]"
                                />
                                Kantin
                            </span>
                        </div>

                        <button
                            type="button"
                            onClick={() => setShowTable((prev) => !prev)}
                            aria-expanded={showTable}
                            className="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1 text-xs font-semibold text-[#475569] transition hover:bg-slate-50 hover:text-[#0F172A]"
                        >
                            {showTable ? 'Sembunyikan tabel' : 'Tabel'}
                        </button>
                    </div>
                </div>

                {!hasData ? (
                    <div className="mt-4 rounded-xl border border-dashed border-[#E2E8F0] bg-slate-50 p-8 text-center">
                        <p className="text-sm font-semibold text-[#0F172A]">
                            Belum ada data reservasi pada periode ini
                        </p>
                        <p className="mt-1 text-xs text-[#64748B]">
                            Grafik akan muncul otomatis setelah reservasi
                            tercatat dalam rentang tanggal terpilih.
                        </p>
                    </div>
                ) : (
                    <div className="relative mt-4">
                        {/* Floating Tooltip */}
                        {activePoint && (
                            <div
                                className="pointer-events-none absolute top-2 z-10 w-44 -translate-x-1/2 rounded-xl border border-[#E2E8F0] bg-white p-3 text-xs shadow-lg"
                                style={{
                                    left: `${Math.min(82, Math.max(18, (activeX / svgWidth) * 100))}%`,
                                }}
                            >
                                <p className="font-bold text-[#0F172A]">
                                    {activePoint.date}
                                </p>
                                <div className="mt-1.5 space-y-1">
                                    <div className="flex items-center justify-between">
                                        <span className="inline-flex items-center gap-1.5 text-[#475569]">
                                            <span className="h-2 w-2 rounded-full bg-[#1D4ED8]" />
                                            Ruangan
                                        </span>
                                        <span className="font-bold text-[#0F172A]">
                                            {activePoint.room_count ?? 0}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span className="inline-flex items-center gap-1.5 text-[#475569]">
                                            <span className="h-2 w-2 rounded-full bg-[#059669]" />
                                            Kantin
                                        </span>
                                        <span className="font-bold text-[#0F172A]">
                                            {activePoint.canteen_count ?? 0}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        )}

                        <svg
                            role="img"
                            aria-label={`${title}${periodLabel ? ` — ${periodLabel}` : ''}`}
                            viewBox={`0 0 ${svgWidth} ${svgHeight}`}
                            className="h-56 w-full"
                            onMouseLeave={() => setHoveredIndex(null)}
                        >
                            <defs>
                                <linearGradient
                                    id="roomAreaGrad"
                                    x1="0"
                                    y1="0"
                                    x2="0"
                                    y2="1"
                                >
                                    <stop
                                        offset="0%"
                                        stopColor="#1D4ED8"
                                        stopOpacity="0.16"
                                    />
                                    <stop
                                        offset="100%"
                                        stopColor="#1D4ED8"
                                        stopOpacity="0.0"
                                    />
                                </linearGradient>
                                <linearGradient
                                    id="canteenAreaGrad"
                                    x1="0"
                                    y1="0"
                                    x2="0"
                                    y2="1"
                                >
                                    <stop
                                        offset="0%"
                                        stopColor="#059669"
                                        stopOpacity="0.14"
                                    />
                                    <stop
                                        offset="100%"
                                        stopColor="#059669"
                                        stopOpacity="0.0"
                                    />
                                </linearGradient>
                            </defs>

                            {[0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                                const y = topPad + plotH * (1 - ratio);
                                const tickVal = Math.round(yMax * ratio);

                                return (
                                    <g key={ratio}>
                                        <line
                                            x1={leftPad}
                                            x2={svgWidth - rightPad}
                                            y1={y}
                                            y2={y}
                                            stroke="#E2E8F0"
                                            strokeDasharray={
                                                ratio === 0 ? '' : '3 3'
                                            }
                                        />
                                        <text
                                            x={leftPad - 8}
                                            y={y + 4}
                                            textAnchor="end"
                                            fontSize="10"
                                            fill="#64748B"
                                        >
                                            {tickVal}
                                        </text>
                                    </g>
                                );
                            })}

                            {roomArea && (
                                <path
                                    d={roomArea}
                                    fill="url(#roomAreaGrad)"
                                />
                            )}
                            {canteenArea && (
                                <path
                                    d={canteenArea}
                                    fill="url(#canteenAreaGrad)"
                                />
                            )}

                            {roomLine && (
                                <path
                                    d={roomLine}
                                    fill="none"
                                    stroke="#1D4ED8"
                                    strokeWidth="2.5"
                                    strokeLinecap="round"
                                />
                            )}
                            {canteenLine && (
                                <path
                                    d={canteenLine}
                                    fill="none"
                                    stroke="#059669"
                                    strokeWidth="2.5"
                                    strokeLinecap="round"
                                />
                            )}

                            {activeIndex !== null && (
                                <line
                                    x1={activeX}
                                    x2={activeX}
                                    y1={topPad}
                                    y2={topPad + plotH}
                                    stroke="#94A3B8"
                                    strokeDasharray="3 3"
                                />
                            )}

                            {data.map((item, idx) => {
                                const rp = roomPoints[idx];
                                const cp = canteenPoints[idx];
                                const isActive = activeIndex === idx;
                                const showLabel =
                                    idx === 0 ||
                                    idx === data.length - 1 ||
                                    idx % labelStep === 0;

                                return (
                                    <g key={item.date}>
                                        <circle
                                            cx={rp.x}
                                            cy={rp.y}
                                            r={isActive ? 5 : 3}
                                            fill="#1D4ED8"
                                            stroke="#FFFFFF"
                                            strokeWidth="1.5"
                                        />
                                        <circle
                                            cx={cp.x}
                                            cy={cp.y}
                                            r={isActive ? 5 : 3}
                                            fill="#059669"
                                            stroke="#FFFFFF"
                                            strokeWidth="1.5"
                                        />

                                        {showLabel && (
                                            <text
                                                x={rp.x}
                                                y={svgHeight - 8}
                                                textAnchor="middle"
                                                fontSize="10"
                                                fill="#64748B"
                                            >
                                                {item.label}
                                            </text>
                                        )}

                                        <rect
                                            x={
                                                rp.x -
                                                Math.max(12, stepX / 2)
                                            }
                                            y={topPad}
                                            width={Math.max(24, stepX)}
                                            height={plotH}
                                            fill="transparent"
                                            className="cursor-pointer"
                                            onMouseEnter={() =>
                                                setHoveredIndex(idx)
                                            }
                                        />
                                    </g>
                                );
                            })}
                        </svg>
                    </div>
                )}

                {showTable && hasData && (
                    <div className="mt-4 overflow-x-auto rounded-xl border border-[#E2E8F0]">
                        <table className="min-w-full divide-y divide-[#E2E8F0] text-xs">
                            <thead className="bg-slate-50 text-left font-semibold text-[#475569]">
                                <tr>
                                    <th className="px-3 py-2">Tanggal</th>
                                    <th className="px-3 py-2 text-right">
                                        Ruangan
                                    </th>
                                    <th className="px-3 py-2 text-right">
                                        Kantin
                                    </th>
                                    <th className="px-3 py-2 text-right">
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E2E8F0] bg-white">
                                {data.map((item) => (
                                    <tr key={item.date}>
                                        <td className="px-3 py-1.5 font-medium text-[#0F172A]">
                                            {item.label} ({item.date})
                                        </td>
                                        <td className="px-3 py-1.5 text-right font-semibold text-[#1D4ED8]">
                                            {item.room_count ?? 0}
                                        </td>
                                        <td className="px-3 py-1.5 text-right font-semibold text-[#059669]">
                                            {item.canteen_count ?? 0}
                                        </td>
                                        <td className="px-3 py-1.5 text-right text-[#475569]">
                                            {item.total}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        );
    }

    // Default bar chart mode (used in Admin/Reports.jsx)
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
                                Math.floor((barSlotWidth - 8) / 2),
                            );
                            const showTick =
                                data.length <= 12 || idx % 3 === 0;

                            return (
                                <g key={item.date}>
                                    <title>
                                        {`${item.label}: Total ${item.total}, Terkonfirmasi ${item.confirmed}`}
                                    </title>
                                    <rect
                                        x={xBase}
                                        y={
                                            topPadding +
                                            plotHeight -
                                            totalHeight
                                        }
                                        width={barWidth}
                                        height={Math.max(1, totalHeight)}
                                        rx="2"
                                        fill="#1D4ED8"
                                    />
                                    <rect
                                        x={xBase + barWidth + 2}
                                        y={
                                            topPadding +
                                            plotHeight -
                                            confirmedHeight
                                        }
                                        width={barWidth}
                                        height={Math.max(1, confirmedHeight)}
                                        rx="2"
                                        fill="#0F766E"
                                    />
                                    {showTick && (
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

            {showTable && hasData && (
                <div className="mt-4 overflow-x-auto rounded-xl border border-[#E2E8F0]">
                    <table className="min-w-full divide-y divide-[#E2E8F0] text-xs">
                        <thead className="bg-slate-50 text-left font-semibold text-[#475569]">
                            <tr>
                                <th className="px-3 py-2">Tanggal</th>
                                <th className="px-3 py-2 text-right">Total</th>
                                <th className="px-3 py-2 text-right">
                                    Terkonfirmasi
                                </th>
                                <th className="px-3 py-2 text-right">Batal</th>
                                <th className="px-3 py-2 text-right">
                                    No-show
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-[#E2E8F0] bg-white">
                            {data.map((item) => (
                                <tr key={item.date}>
                                    <td className="px-3 py-1.5 font-medium text-[#0F172A]">
                                        {item.label} ({item.date})
                                    </td>
                                    <td className="px-3 py-1.5 text-right font-semibold text-[#0F172A]">
                                        {item.total}
                                    </td>
                                    <td className="px-3 py-1.5 text-right text-[#0F766E]">
                                        {item.confirmed}
                                    </td>
                                    <td className="px-3 py-1.5 text-right text-[#475569]">
                                        {item.cancelled}
                                    </td>
                                    <td className="px-3 py-1.5 text-right text-[#B91C1C]">
                                        {item.no_show}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </section>
    );
}
