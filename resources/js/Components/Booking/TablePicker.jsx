import { useMemo, useState } from 'react';

function isWindowZone(zone) {
    return typeof zone === 'string' && /jendela|window/i.test(zone);
}

function isOutdoorZone(zone) {
    return typeof zone === 'string' && /outdoor|teras|balkon|patio/i.test(zone);
}

function distributeVertical(count, top, bottom) {
    if (count <= 0) {
        return [];
    }
    if (count === 1) {
        return [(top + bottom) / 2];
    }
    const step = (bottom - top) / (count - 1);
    return Array.from({ length: count }, (_, idx) => top + idx * step);
}

function computeFloorLayout(tables) {
    const windowTables = [];
    const outdoorTables = [];
    const indoorTables = [];

    tables.forEach((table) => {
        if (isOutdoorZone(table.zone)) {
            outdoorTables.push(table);
        } else if (isWindowZone(table.zone)) {
            windowTables.push(table);
        } else {
            indoorTables.push(table);
        }
    });

    // If no explicit window zone exists but there are enough indoor tables,
    // place the first 2-3 along the left window side for a balanced layout.
    if (windowTables.length === 0 && indoorTables.length >= 4) {
        const moveCount = Math.min(3, Math.ceil(indoorTables.length / 3));
        windowTables.push(...indoorTables.splice(0, moveCount));
    }

    // If all tables are outdoor/teras, keep the first group indoors so both areas look balanced.
    if (
        windowTables.length === 0 &&
        indoorTables.length === 0 &&
        outdoorTables.length > 2
    ) {
        const moveToIndoor = Math.ceil(outdoorTables.length / 2);
        indoorTables.push(...outdoorTables.splice(0, moveToIndoor));
    }

    const positioned = [];

    // 1. Left column (Window area): x = 148
    const leftYs = distributeVertical(
        windowTables.length,
        windowTables.length === 2 ? 155 : 108,
        windowTables.length === 2 ? 345 : 390,
    );
    windowTables.forEach((table, index) => {
        positioned.push({
            ...table,
            x: 148,
            y: leftYs[index],
            area: 'window',
        });
    });

    // 2. Center indoor area: 2 columns (x = 305, x = 455), rows below counter
    const indoorCols = indoorTables.length <= 2 ? 1 : 2;
    const indoorRows = Math.ceil(indoorTables.length / indoorCols);
    const indoorYs = distributeVertical(
        indoorRows,
        indoorRows === 1 ? 285 : 210,
        indoorRows === 1 ? 285 : 385,
    );
    const indoorXs = indoorCols === 1 ? [378] : [302, 462];

    indoorTables.forEach((table, index) => {
        const row = Math.floor(index / indoorCols);
        const col = index % indoorCols;
        positioned.push({
            ...table,
            x: indoorXs[col],
            y: indoorYs[row],
            area: 'indoor',
        });
    });

    // 3. Right outdoor/teras deck: x = 678
    const outdoorYs = distributeVertical(
        outdoorTables.length,
        outdoorTables.length === 2 ? 175 : 135,
        outdoorTables.length === 2 ? 330 : 370,
    );
    outdoorTables.forEach((table, index) => {
        positioned.push({
            ...table,
            x: 678,
            y: outdoorYs[index],
            area: 'outdoor',
        });
    });

    const windowLabel =
        windowTables[0]?.zone && isWindowZone(windowTables[0].zone)
            ? `Zona ${windowTables[0].zone}`
            : 'Zona Dekat Jendela';

    const indoorZoneName = indoorTables.find((t) => t.zone)?.zone;
    const indoorLabel = indoorZoneName
        ? `Zona ${indoorZoneName}`
        : 'Zona Indoor AC';

    const outdoorZoneName = outdoorTables.find((t) => t.zone)?.zone;
    const outdoorLabel = outdoorZoneName
        ? `Zona ${outdoorZoneName}`
        : 'Zona Outdoor Teras';

    return {
        positioned,
        hasWindow: windowTables.length > 0,
        hasIndoor: indoorTables.length > 0,
        hasOutdoor: outdoorTables.length > 0,
        windowLabel,
        indoorLabel,
        outdoorLabel,
    };
}

function PlantCluster({ x, y, scale = 1 }) {
    return (
        <g transform={`translate(${x}, ${y}) scale(${scale})`} aria-hidden="true">
            <circle cx="0" cy="0" r="11" fill="#4D7C0F" opacity="0.22" />
            <ellipse cx="-6" cy="-4" rx="7" ry="4" transform="rotate(-35 -6 -4)" fill="#65A30D" />
            <ellipse cx="6" cy="-4" rx="7" ry="4" transform="rotate(35 6 -4)" fill="#4D7C0F" />
            <ellipse cx="-5" cy="5" rx="7" ry="4" transform="rotate(30 -5 5)" fill="#84CC16" />
            <ellipse cx="6" cy="5" rx="7" ry="4" transform="rotate(-30 6 5)" fill="#65A30D" />
            <circle cx="0" cy="0" r="4.5" fill="#A3E635" />
        </g>
    );
}

function FloorTableNode({
    table,
    isSelected,
    participants,
    interactive = true,
    onSelect,
}) {
    const sufficientSeats = table.sufficient_seats !== false;
    const isAvailable = Boolean(table.available) && sufficientSeats;
    const isInsufficient = !sufficientSeats;
    const isBooked = sufficientSeats && !table.available;
    const disabled = !interactive || !isAvailable;
    const isRound = Number(table.seat_count) >= 6;
    const isCompact = Number(table.seat_count) <= 2;

    const chairFill = isSelected
        ? '#5EEAD4'
        : isBooked
          ? '#CBD5E1'
          : '#94A3B8';
    const chairStroke = isSelected
        ? '#0F766E'
        : isBooked
          ? '#94A3B8'
          : '#64748B';

    const tabletopFill = isSelected
        ? '#0F766E'
        : isInsufficient
          ? '#FEE2E2'
          : isBooked
            ? '#E2E8F0'
            : '#FFFFFF';

    const tabletopStroke = isSelected
        ? '#99F6E4'
        : isInsufficient
          ? '#DC2626'
          : '#CBD5E1';

    const textColor = isSelected
        ? '#FFFFFF'
        : isAvailable
          ? '#0F172A'
          : isInsufficient
            ? '#991B1B'
            : '#475569';

    const handleActivate = () => {
        if (!disabled && onSelect) {
            onSelect(table);
        }
    };

    const handleKeyDown = (event) => {
        if ((event.key === 'Enter' || event.key === ' ') && !disabled) {
            event.preventDefault();
            handleActivate();
        }
    };

    const renderChairs = () => {
        if (isInsufficient) {
            return null;
        }

        if (isRound) {
            const chairCount = Math.min(Math.max(Number(table.seat_count) || 6, 6), 8);
            return Array.from({ length: chairCount }, (_, idx) => {
                const angleDeg = (360 / chairCount) * idx - 90;
                return (
                    <g key={idx} transform={`rotate(${angleDeg}) translate(0, -49)`}>
                        <rect
                            x="-10"
                            y="-7"
                            width="20"
                            height="11"
                            rx="5"
                            fill={chairFill}
                            stroke={chairStroke}
                            strokeWidth="1"
                        />
                    </g>
                );
            });
        }

        const width = isCompact ? 88 : 106;
        const height = isCompact ? 54 : 60;

        if (isCompact) {
            return (
                <>
                    <rect x="-12" y={-height / 2 - 12} width="24" height="10" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
                    <rect x="-12" y={height / 2 + 2} width="24" height="10" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
                </>
            );
        }

        return (
            <>
                {/* Top chairs */}
                <rect x="-32" y={-height / 2 - 12} width="22" height="10" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
                <rect x="10" y={-height / 2 - 12} width="22" height="10" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
                {/* Bottom chairs */}
                <rect x="-32" y={height / 2 + 2} width="22" height="10" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
                <rect x="10" y={height / 2 + 2} width="22" height="10" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
                {/* Side chairs */}
                <rect x={-width / 2 - 11} y="-11" width="9" height="22" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
                <rect x={width / 2 + 2} y="-11" width="9" height="22" rx="4" fill={chairFill} stroke={chairStroke} strokeWidth="1" />
            </>
        );
    };

    const rectW = isCompact ? 88 : 106;
    const rectH = isCompact ? 54 : 60;

    return (
        <g
            transform={`translate(${table.x}, ${table.y})`}
            role={interactive ? 'option' : undefined}
            tabIndex={disabled ? -1 : 0}
            aria-selected={interactive ? isSelected : undefined}
            aria-disabled={disabled}
            aria-label={`Meja ${table.code}, ${table.seat_count} kursi, ${
                table.zone ? `Zona ${table.zone}, ` : ''
            }${
                isSelected
                    ? 'dipilih'
                    : isAvailable
                      ? `tersedia untuk ${participants} orang`
                      : isInsufficient
                        ? `kapasitas kurang, maksimal ${table.seat_count} kursi`
                        : (table.reason ?? 'sudah dipesan')
            }`}
            onClick={handleActivate}
            onKeyDown={handleKeyDown}
            className={`group outline-none transition-transform duration-150 ${
                disabled
                    ? 'cursor-not-allowed'
                    : 'cursor-pointer hover:opacity-95'
            }`}
        >
            <title>
                {`Meja ${table.code} (${table.seat_count} kursi)${
                    table.zone ? ` · ${table.zone}` : ''
                } — ${
                    isSelected
                        ? 'Dipilih'
                        : isAvailable
                          ? 'Tersedia'
                          : isInsufficient
                            ? `Maks ${table.seat_count} kursi`
                            : (table.reason ?? 'Sudah dipesan')
                }`}
            </title>

            {/* Glow halo for selected table */}
            {isSelected &&
                (isRound ? (
                    <circle
                        cx="0"
                        cy="0"
                        r="56"
                        fill="#2DD4BF"
                        opacity="0.22"
                    />
                ) : (
                    <rect
                        x={-rectW / 2 - 14}
                        y={-rectH / 2 - 14}
                        width={rectW + 28}
                        height={rectH + 28}
                        rx="18"
                        fill="#2DD4BF"
                        opacity="0.22"
                    />
                ))}

            {renderChairs()}

            {/* Tabletop */}
            {isRound ? (
                <circle
                    cx="0"
                    cy="0"
                    r="42"
                    fill={tabletopFill}
                    fillOpacity={isInsufficient ? 0.72 : 1}
                    stroke={tabletopStroke}
                    strokeWidth={isSelected ? '2.5' : '1.8'}
                    strokeDasharray={isInsufficient ? '6 4' : undefined}
                    filter={isInsufficient ? undefined : 'url(#tableShadow)'}
                    className={
                        !disabled && !isSelected
                            ? 'transition-colors group-hover:stroke-[#0F766E]'
                            : ''
                    }
                />
            ) : (
                <rect
                    x={-rectW / 2}
                    y={-rectH / 2}
                    width={rectW}
                    height={rectH}
                    rx="10"
                    fill={tabletopFill}
                    fillOpacity={isInsufficient ? 0.72 : 1}
                    stroke={tabletopStroke}
                    strokeWidth={isSelected ? '2.5' : '1.8'}
                    strokeDasharray={isInsufficient ? '6 4' : undefined}
                    filter={isInsufficient ? undefined : 'url(#tableShadow)'}
                    className={
                        !disabled && !isSelected
                            ? 'transition-colors group-hover:stroke-[#0F766E]'
                            : ''
                    }
                />
            )}

            {/* Inner crisp border for selected */}
            {isSelected && !isRound && (
                <rect
                    x={-rectW / 2 + 4}
                    y={-rectH / 2 + 4}
                    width={rectW - 8}
                    height={rectH - 8}
                    rx="7"
                    fill="none"
                    stroke="#5EEAD4"
                    strokeOpacity="0.45"
                    strokeWidth="1"
                />
            )}

            {/* Table Code & Seat Count */}
            <text
                x="0"
                y="-4"
                textAnchor="middle"
                fill={textColor}
                fontSize="14"
                fontWeight="700"
                style={{ pointerEvents: 'none', userSelect: 'none' }}
            >
                {table.code}
            </text>
            <text
                x="0"
                y="14"
                textAnchor="middle"
                fill={
                    isSelected
                        ? '#CCFBF1'
                        : isInsufficient
                          ? '#B91C1C'
                          : '#334155'
                }
                fontSize="12.5"
                fontWeight="600"
                style={{ pointerEvents: 'none', userSelect: 'none' }}
            >
                ({table.seat_count})
            </text>

            {/* Selected Checkmark Badge */}
            {isSelected && (
                <g transform={`translate(0, ${isRound ? -44 : -rectH / 2 - 2})`}>
                    <circle
                        cx="0"
                        cy="0"
                        r="12"
                        fill="#0F766E"
                        stroke="#FFFFFF"
                        strokeWidth="2.2"
                    />
                    <path
                        d="M-4.5 0.5 L-1.5 3.5 L5 -3"
                        fill="none"
                        stroke="#FFFFFF"
                        strokeWidth="2.2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    />
                </g>
            )}

            {/* Booked subtle badge */}
            {isBooked && (
                <g transform={`translate(0, ${isRound ? 42 : rectH / 2 + 8})`}>
                    <rect
                        x="-36"
                        y="-10"
                        width="72"
                        height="20"
                        rx="6"
                        fill="#475569"
                    />
                    <text
                        x="0"
                        y="3.5"
                        textAnchor="middle"
                        fill="#FFFFFF"
                        fontSize="10"
                        fontWeight="600"
                    >
                        Dipesan
                    </text>
                </g>
            )}

            {/* Insufficient capacity dark pill badge like M-03 -> "Maks 2 kursi" */}
            {isInsufficient && (
                <g transform={`translate(18, ${isRound ? 44 : rectH / 2 + 12})`}>
                    <rect
                        x="-42"
                        y="-11"
                        width="84"
                        height="22"
                        rx="6"
                        fill="#DC2626"
                    />
                    <text
                        x="0"
                        y="3.5"
                        textAnchor="middle"
                        fill="#FFFFFF"
                        fontSize="10.5"
                        fontWeight="600"
                    >
                        Maks {table.seat_count} kursi
                    </text>
                </g>
            )}
        </g>
    );
}

export default function TablePicker({
    tables = [],
    participants = 1,
    selectedTableId = null,
    onSelectTable,
    interactive = true,
    showHeader = true,
    emptyTitle = 'Pilih slot waktu terlebih dahulu',
    emptyDescription = 'Denah meja kantin beserta status kapasitas akan muncul setelah slot waktu dipilih.',
}) {
    const [zoom, setZoom] = useState(1);
    const [showInfo, setShowInfo] = useState(false);

    const layout = useMemo(() => computeFloorLayout(tables), [tables]);

    const handleZoomIn = () => setZoom((z) => Math.min(1.35, Number((z + 0.15).toFixed(2))));
    const handleZoomOut = () => setZoom((z) => Math.max(0.8, Number((z - 0.15).toFixed(2))));
    const handleZoomReset = () => setZoom(1);

    return (
        <div className="rounded-2xl border border-[#E2E8F0] bg-white p-4 shadow-[0_1px_3px_rgba(15,23,42,0.04)] sm:p-5">
            {showHeader && (
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-2">
                        <svg
                            aria-hidden="true"
                            className="h-5 w-5 text-[#0F172A]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21" />
                            <line x1="9" y1="3" x2="9" y2="18" />
                            <line x1="15" y1="6" x2="15" y2="21" />
                        </svg>
                        <h2 className="text-base font-bold text-[#0F172A]">
                            Denah Kantin
                        </h2>
                    </div>

                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs font-medium text-[#334155]">
                        <span className="inline-flex items-center gap-1.5">
                            <span className="h-3.5 w-3.5 rounded-[4px] border-2 border-[#0F766E] bg-white" />
                            <span>Tersedia</span>
                        </span>
                        <span className="inline-flex items-center gap-1.5">
                            <span className="h-3.5 w-3.5 rounded-[4px] bg-[#0F766E]" />
                            <span>Dipilih</span>
                        </span>
                        <span className="inline-flex items-center gap-1.5">
                            <span className="h-3.5 w-3.5 rounded-[4px] border border-[#CBD5E1] bg-[#E2E8F0]" />
                            <span>Sudah Dipesan</span>
                        </span>
                        <span className="inline-flex items-center gap-1.5">
                            <span className="h-3.5 w-3.5 rounded-[4px] border border-dashed border-[#DC2626] bg-[#FEE2E2]" />
                            <span>Kapasitas Kurang</span>
                        </span>
                        <button
                            type="button"
                            onClick={() => setShowInfo((v) => !v)}
                            aria-label="Informasi denah kantin"
                            aria-expanded={showInfo}
                            className="inline-flex h-5 w-5 items-center justify-center rounded-full border border-[#CBD5E1] text-[11px] font-bold text-[#475569] transition hover:border-[#0F766E] hover:text-[#0F766E]"
                        >
                            i
                        </button>
                    </div>
                </div>
            )}

            {showInfo && (
                <div className="mb-3 rounded-xl border border-teal-100 bg-teal-50/70 px-3.5 py-2.5 text-xs text-[#334155]">
                    Klik meja berwarna putih pada denah untuk memilih tempat duduk.
                    Meja berwarna merah memiliki kapasitas kursi lebih kecil dari
                    jumlah orang ({participants} orang) dan tidak bisa dipilih.
                    Gunakan tombol + / − di pojok kanan bawah untuk memperbesar denah.
                </div>
            )}

            {tables.length === 0 ? (
                <div className="flex min-h-[340px] flex-col items-center justify-center rounded-xl border border-dashed border-[#CBD5E1] bg-[#F8FAFC] p-6 text-center">
                    <div className="inline-flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-[#0F766E]">
                        <svg
                            aria-hidden="true"
                            className="h-6 w-6"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21" />
                            <line x1="9" y1="3" x2="9" y2="18" />
                            <line x1="15" y1="6" x2="15" y2="21" />
                        </svg>
                    </div>
                    <p className="mt-3 text-sm font-bold text-[#0F172A]">
                        {emptyTitle}
                    </p>
                    <p className="mt-1 max-w-sm text-xs text-[#64748B]">
                        {emptyDescription}
                    </p>
                </div>
            ) : (
                <div className="relative overflow-hidden rounded-xl border border-[#CBD5E1] bg-[#EFECE6]">
                    <div className="overflow-auto">
                        <div
                            style={{
                                transform: `scale(${zoom})`,
                                transformOrigin: 'center center',
                                transition: 'transform 180ms ease-out',
                            }}
                            className="min-w-[600px] sm:min-w-0"
                        >
                            <svg
                                viewBox="0 0 800 475"
                                role={interactive ? 'listbox' : 'img'}
                                aria-label="Denah meja kantin interaktif"
                                className="block h-auto w-full select-none"
                            >
                                <defs>
                                    <pattern
                                        id="tileGrid"
                                        width="34"
                                        height="34"
                                        patternUnits="userSpaceOnUse"
                                    >
                                        <path
                                            d="M 34 0 L 0 0 0 34"
                                            fill="none"
                                            stroke="#E4DFD4"
                                            strokeWidth="1"
                                        />
                                    </pattern>
                                    <pattern
                                        id="woodPlanks"
                                        width="120"
                                        height="18"
                                        patternUnits="userSpaceOnUse"
                                    >
                                        <rect
                                            width="120"
                                            height="18"
                                            fill="#EAD6BD"
                                        />
                                        <line
                                            x1="0"
                                            y1="18"
                                            x2="120"
                                            y2="18"
                                            stroke="#D8BE9E"
                                            strokeWidth="1"
                                        />
                                        <line
                                            x1="60"
                                            y1="0"
                                            x2="60"
                                            y2="18"
                                            stroke="#DFC7A9"
                                            strokeWidth="0.7"
                                            opacity="0.6"
                                        />
                                    </pattern>
                                    <filter
                                        id="tableShadow"
                                        x="-20%"
                                        y="-20%"
                                        width="140%"
                                        height="140%"
                                    >
                                        <feDropShadow
                                            dx="0"
                                            dy="3"
                                            stdDeviation="4"
                                            floodColor="#0F172A"
                                            floodOpacity="0.12"
                                        />
                                    </filter>
                                </defs>

                                {/* Indoor Ceramic Floor */}
                                <rect
                                    x="10"
                                    y="10"
                                    width="560"
                                    height="455"
                                    fill="#F5F2EB"
                                />
                                <rect
                                    x="10"
                                    y="10"
                                    width="560"
                                    height="455"
                                    fill="url(#tileGrid)"
                                />

                                {/* Outdoor Wooden Deck */}
                                <rect
                                    x="570"
                                    y="10"
                                    width="220"
                                    height="455"
                                    fill="url(#woodPlanks)"
                                />

                                {/* Outer Architectural Walls */}
                                <rect
                                    x="10"
                                    y="10"
                                    width="780"
                                    height="455"
                                    fill="none"
                                    stroke="#475569"
                                    strokeWidth="12"
                                />

                                {/* Left Window Trim */}
                                <rect
                                    x="5"
                                    y="75"
                                    width="10"
                                    height="120"
                                    fill="#93C5FD"
                                    stroke="#334155"
                                    strokeWidth="1.5"
                                />
                                <rect
                                    x="5"
                                    y="245"
                                    width="10"
                                    height="120"
                                    fill="#93C5FD"
                                    stroke="#334155"
                                    strokeWidth="1.5"
                                />

                                {/* Partition Wall between Indoor & Outdoor */}
                                <line
                                    x1="570"
                                    y1="10"
                                    x2="570"
                                    y2="465"
                                    stroke="#64748B"
                                    strokeWidth="6"
                                    strokeDasharray="10 0"
                                />
                                <line
                                    x1="570"
                                    y1="150"
                                    x2="570"
                                    y2="340"
                                    stroke="#CBD5E1"
                                    strokeWidth="4"
                                />

                                {/* Top Counter: Area Tenant / Kasir */}
                                <g transform="translate(225, 16)">
                                    <rect
                                        x="0"
                                        y="0"
                                        width="255"
                                        height="70"
                                        rx="4"
                                        fill="#E2E8F0"
                                        stroke="#94A3B8"
                                        strokeWidth="2"
                                    />
                                    <rect
                                        x="14"
                                        y="58"
                                        width="227"
                                        height="12"
                                        fill="#CBD5E1"
                                    />
                                    {/* Storefront icon + label */}
                                    <g transform="translate(56, 23)">
                                        <rect
                                            x="0"
                                            y="6"
                                            width="16"
                                            height="12"
                                            rx="1.5"
                                            fill="none"
                                            stroke="#1E293B"
                                            strokeWidth="1.6"
                                        />
                                        <path
                                            d="M-1 6 L2 1 H14 L17 6"
                                            fill="none"
                                            stroke="#1E293B"
                                            strokeWidth="1.6"
                                        />
                                        <text
                                            x="24"
                                            y="15"
                                            fill="#0F172A"
                                            fontSize="13.5"
                                            fontWeight="700"
                                        >
                                            Area Tenant / Kasir
                                        </text>
                                    </g>
                                </g>

                                {/* Pintu Masuk & Door Swing */}
                                <g transform="translate(565, 10)">
                                    <rect
                                        x="-34"
                                        y="-4"
                                        width="72"
                                        height="56"
                                        rx="4"
                                        fill="#F8FAFC"
                                        opacity="0.92"
                                    />
                                    <text
                                        x="2"
                                        y="17"
                                        textAnchor="middle"
                                        fill="#0F172A"
                                        fontSize="12"
                                        fontWeight="700"
                                    >
                                        Pintu
                                    </text>
                                    <text
                                        x="2"
                                        y="32"
                                        textAnchor="middle"
                                        fill="#0F172A"
                                        fontSize="12"
                                        fontWeight="700"
                                    >
                                        Masuk
                                    </text>
                                    <path
                                        d="M2 37 V47 M-3 43 L2 48 L7 43"
                                        fill="none"
                                        stroke="#0F172A"
                                        strokeWidth="1.8"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    />
                                    {/* Architectural Door Arc */}
                                    <path
                                        d="M5 55 L5 108 A53 53 0 0 0 58 55"
                                        fill="none"
                                        stroke="#64748B"
                                        strokeWidth="1.4"
                                        strokeDasharray="3 2"
                                    />
                                    <line
                                        x1="5"
                                        y1="55"
                                        x2="5"
                                        y2="108"
                                        stroke="#475569"
                                        strokeWidth="2.5"
                                    />
                                </g>

                                {/* Decorative Plants */}
                                <PlantCluster x="36" y="48" scale={0.95} />
                                <PlantCluster x="36" y="300" scale={0.95} />
                                <PlantCluster x="36" y="425" scale={0.95} />
                                <PlantCluster x="665" y="44" scale={1.1} />
                                <PlantCluster x="715" y="42" scale={1.0} />
                                <PlantCluster x="758" y="48" scale={1.1} />
                                <PlantCluster x="395" y="438" scale={0.9} />
                                <PlantCluster x="426" y="440" scale={0.85} />
                                <PlantCluster x="598" y="438" scale={1.05} />
                                <PlantCluster x="642" y="442" scale={0.95} />
                                <PlantCluster x="720" y="442" scale={1.0} />
                                <PlantCluster x="758" y="435" scale={1.1} />

                                {/* Zone Labels */}
                                {layout.hasWindow && (
                                    <g transform="translate(52, 200)">
                                        <rect
                                            x="-28"
                                            y="-28"
                                            width="56"
                                            height="56"
                                            rx="8"
                                            fill="#DBEAFE"
                                            fillOpacity="0.92"
                                        />
                                        <text
                                            x="0"
                                            y="-9"
                                            textAnchor="middle"
                                            fill="#1E3A8A"
                                            fontSize="10.5"
                                            fontWeight="700"
                                        >
                                            Zona
                                        </text>
                                        <text
                                            x="0"
                                            y="5"
                                            textAnchor="middle"
                                            fill="#1E3A8A"
                                            fontSize="10.5"
                                            fontWeight="700"
                                        >
                                            Dekat
                                        </text>
                                        <text
                                            x="0"
                                            y="19"
                                            textAnchor="middle"
                                            fill="#1E3A8A"
                                            fontSize="10.5"
                                            fontWeight="700"
                                        >
                                            Jendela
                                        </text>
                                    </g>
                                )}

                                {layout.hasIndoor && (
                                    <g transform="translate(382, 294)">
                                        <rect
                                            x="-54"
                                            y="-13"
                                            width="108"
                                            height="26"
                                            rx="8"
                                            fill="#DBEAFE"
                                            fillOpacity="0.92"
                                        />
                                        <text
                                            x="0"
                                            y="4"
                                            textAnchor="middle"
                                            fill="#1E3A8A"
                                            fontSize="11"
                                            fontWeight="700"
                                        >
                                            {layout.indoorLabel}
                                        </text>
                                    </g>
                                )}

                                {layout.hasOutdoor && (
                                    <g transform="translate(678, 405)">
                                        <rect
                                            x="-56"
                                            y="-18"
                                            width="112"
                                            height="36"
                                            rx="8"
                                            fill="#FFFFFF"
                                            fillOpacity="0.82"
                                        />
                                        <text
                                            x="0"
                                            y="-2"
                                            textAnchor="middle"
                                            fill="#334155"
                                            fontSize="11"
                                            fontWeight="700"
                                        >
                                            {layout.outdoorLabel}
                                        </text>
                                        <text
                                            x="0"
                                            y="12"
                                            textAnchor="middle"
                                            fill="#64748B"
                                            fontSize="10"
                                            fontWeight="600"
                                        >
                                            Area Terbuka
                                        </text>
                                    </g>
                                )}

                                {/* Interactive Real Tables */}
                                {layout.positioned.map((table) => (
                                    <FloorTableNode
                                        key={table.id}
                                        table={table}
                                        isSelected={
                                            Number(selectedTableId) ===
                                            Number(table.id)
                                        }
                                        participants={participants}
                                        interactive={interactive}
                                        onSelect={onSelectTable}
                                    />
                                ))}
                            </svg>
                        </div>
                    </div>

                    {/* Floating Zoom Controls (bottom right) */}
                    <div className="absolute bottom-3 right-3 flex items-center gap-1.5">
                        <button
                            type="button"
                            onClick={handleZoomIn}
                            aria-label="Perbesar denah"
                            className="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-base font-bold text-[#0F172A] shadow-md transition hover:bg-slate-50"
                        >
                            +
                        </button>
                        <button
                            type="button"
                            onClick={handleZoomOut}
                            aria-label="Perkecil denah"
                            className="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-base font-bold text-[#0F172A] shadow-md transition hover:bg-slate-50"
                        >
                            −
                        </button>
                        <button
                            type="button"
                            onClick={handleZoomReset}
                            aria-label="Reset ukuran denah"
                            title="Reset zoom"
                            className="inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#E2E8F0] bg-white text-[#0F172A] shadow-md transition hover:bg-slate-50"
                        >
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <circle cx="12" cy="12" r="6" />
                                <circle cx="12" cy="12" r="2" fill="currentColor" />
                                <line x1="12" y1="2" x2="12" y2="5" />
                                <line x1="12" y1="19" x2="12" y2="22" />
                                <line x1="2" y1="12" x2="5" y2="12" />
                                <line x1="19" y1="12" x2="22" y2="12" />
                            </svg>
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
