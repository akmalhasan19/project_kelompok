export function HeadlineSwoosh({ className = '' }) {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 210 18"
            fill="none"
            preserveAspectRatio="none"
            className={className}
        >
            <path
                d="M4 13.5C46 6.2 128 3.5 206 7.5"
                stroke="#2563EB"
                strokeWidth="4.2"
                strokeLinecap="round"
            />
            <path
                d="M12 15.5C60 10.2 132 8.2 198 11.2"
                stroke="#60A5FA"
                strokeWidth="1.8"
                strokeLinecap="round"
                opacity="0.7"
            />
        </svg>
    );
}

export function HeroWaveMask({ isDark = false }) {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 1440 120"
            fill="none"
            preserveAspectRatio="none"
            className="pointer-events-none absolute -bottom-px left-0 right-0 z-10 h-[44px] w-full sm:h-[62px] lg:h-[78px]"
        >
            <path
                d="M0,48 C185,22 395,18 575,58 C735,94 845,108 1045,84 C1210,64 1345,58 1440,38 L1440,120 L0,120 Z"
                fill={isDark ? '#0B1220' : '#FAFBFD'}
            />
        </svg>
    );
}

export function BottomEditorialBackdrop({ isDark = false }) {
    const strokeColor = isDark ? '#334155' : '#C3D7FA';
    const softFill = isDark ? '#1E293B' : '#EBF2FF';

    return (
        <>
            {/* Bottom-left organic pastel wave blob */}
            <svg
                aria-hidden="true"
                viewBox="0 0 260 200"
                fill="none"
                className="pointer-events-none absolute bottom-0 left-0 h-32 w-44 select-none sm:h-44 sm:w-60"
            >
                <defs>
                    <linearGradient
                        id="csLeftBlob"
                        x1="0"
                        y1="0"
                        x2="240"
                        y2="200"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop
                            offset="0%"
                            stopColor={isDark ? '#1E3A8A' : '#B9D2FE'}
                            stopOpacity={isDark ? '0.45' : '0.85'}
                        />
                        <stop
                            offset="100%"
                            stopColor={isDark ? '#1D4ED8' : '#8FB6FC'}
                            stopOpacity={isDark ? '0.25' : '0.65'}
                        />
                    </linearGradient>
                </defs>
                <path
                    d="M-10,30 C35,28 56,64 76,102 C95,138 122,126 150,140 C176,153 166,184 148,205 L-10,205 Z"
                    fill="url(#csLeftBlob)"
                />
            </svg>

            {/* Bottom-right architectural campus skyline line art */}
            <svg
                aria-hidden="true"
                viewBox="0 0 740 165"
                fill="none"
                className="pointer-events-none absolute bottom-0 right-0 hidden h-32 w-[480px] select-none opacity-85 md:block lg:h-40 lg:w-[680px]"
            >
                <defs>
                    <linearGradient
                        id="csSkylineFade"
                        x1="0"
                        y1="0"
                        x2="740"
                        y2="0"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop offset="0%" stopColor="white" stopOpacity="0" />
                        <stop offset="22%" stopColor="white" stopOpacity="0.85" />
                        <stop offset="100%" stopColor="white" stopOpacity="1" />
                    </linearGradient>
                    <mask id="csSkylineMask">
                        <rect
                            x="0"
                            y="0"
                            width="740"
                            height="165"
                            fill="url(#csSkylineFade)"
                        />
                    </mask>
                    <linearGradient
                        id="csRightBlob"
                        x1="660"
                        y1="10"
                        x2="740"
                        y2="165"
                        gradientUnits="userSpaceOnUse"
                    >
                        <stop
                            offset="0%"
                            stopColor={isDark ? '#1E3A8A' : '#DBEAFE'}
                            stopOpacity={isDark ? '0.45' : '0.9'}
                        />
                        <stop
                            offset="100%"
                            stopColor={isDark ? '#1D4ED8' : '#BFDBFE'}
                            stopOpacity={isDark ? '0.3' : '0.75'}
                        />
                    </linearGradient>
                </defs>

                {/* Soft right-edge vertical wave cloud */}
                <path
                    d="M740,18 C710,24 686,52 690,82 C694,108 666,118 656,144 C650,158 652,165 652,165 L740,165 Z"
                    fill="url(#csRightBlob)"
                />

                <g mask="url(#csSkylineMask)">
                    {/* Soft horizon hills */}
                    <path
                        d="M35,165 C100,148 165,152 240,165 Z"
                        fill={softFill}
                        opacity="0.7"
                    />
                    <path
                        d="M420,165 C510,144 610,146 720,165 Z"
                        fill={softFill}
                        opacity="0.75"
                    />

                    {/* Soft silhouette trees left */}
                    <ellipse
                        cx="95"
                        cy="132"
                        rx="22"
                        ry="24"
                        fill={softFill}
                    />
                    <ellipse
                        cx="124"
                        cy="140"
                        rx="16"
                        ry="18"
                        fill={softFill}
                    />
                    <path
                        d="M158,158 L158,118 M158,136 L149,128 M158,130 L166,122"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                        strokeLinecap="round"
                    />
                    <circle
                        cx="158"
                        cy="112"
                        r="14"
                        fill={softFill}
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />

                    {/* Building 1: Classic Faculty Hall */}
                    <rect
                        x="185"
                        y="108"
                        width="82"
                        height="54"
                        rx="2"
                        fill={softFill}
                        fillOpacity="0.45"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                    />
                    <path
                        d="M181,108 L226,90 L271,108 Z"
                        fill={softFill}
                        fillOpacity="0.6"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                        strokeLinejoin="round"
                    />
                    {[195, 211, 232, 248].map((x) => (
                        <g key={`b1-${x}`}>
                            <rect
                                x={x}
                                y="117"
                                width="10"
                                height="12"
                                rx="1"
                                stroke={strokeColor}
                                strokeWidth="1.2"
                            />
                            <rect
                                x={x}
                                y="135"
                                width="10"
                                height="12"
                                rx="1"
                                stroke={strokeColor}
                                strokeWidth="1.2"
                            />
                        </g>
                    ))}
                    <rect
                        x="220"
                        y="144"
                        width="12"
                        height="18"
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />

                    {/* Trees middle-left */}
                    <ellipse
                        cx="296"
                        cy="116"
                        rx="16"
                        ry="24"
                        fill={softFill}
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />
                    <path
                        d="M296,140 L296,162"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                    />
                    <ellipse
                        cx="326"
                        cy="128"
                        rx="12"
                        ry="16"
                        fill={softFill}
                        stroke={strokeColor}
                        strokeWidth="1.1"
                    />
                    <path
                        d="M326,144 L326,162"
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />

                    {/* Building 2: Tall Library / Tower */}
                    <rect
                        x="358"
                        y="82"
                        width="58"
                        height="80"
                        rx="2"
                        fill={softFill}
                        fillOpacity="0.5"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                    />
                    <path
                        d="M353,82 L387,68 L421,82"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                        strokeLinejoin="round"
                    />
                    {[368, 383, 398].map((x) =>
                        [93, 111, 129, 146].map((y) => (
                            <rect
                                key={`b2-${x}-${y}`}
                                x={x}
                                y={y}
                                width="8"
                                height="10"
                                rx="1"
                                stroke={strokeColor}
                                strokeWidth="1.15"
                            />
                        )),
                    )}

                    {/* Building 3: Gabled Auditorium Pavilion */}
                    <path
                        d="M424,116 L458,86 L492,116 L492,162 L424,162 Z"
                        fill={softFill}
                        fillOpacity="0.45"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                        strokeLinejoin="round"
                    />
                    <circle
                        cx="458"
                        cy="108"
                        r="6"
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />
                    <path
                        d="M446,162 L446,136 C446,129 470,129 470,136 L470,162"
                        stroke={strokeColor}
                        strokeWidth="1.3"
                    />

                    {/* Building 4: Main Campus Rectorate Hall */}
                    <rect
                        x="508"
                        y="98"
                        width="124"
                        height="64"
                        rx="2"
                        fill={softFill}
                        fillOpacity="0.5"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                    />
                    {/* Central pediment */}
                    <rect
                        x="546"
                        y="78"
                        width="48"
                        height="84"
                        fill={softFill}
                        fillOpacity="0.65"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                    />
                    <path
                        d="M540,78 L570,56 L600,78 Z"
                        fill={softFill}
                        stroke={strokeColor}
                        strokeWidth="1.4"
                        strokeLinejoin="round"
                    />
                    {/* Pediment windows */}
                    {[554, 566, 578].map((x) =>
                        [88, 108, 128].map((y) => (
                            <rect
                                key={`b4c-${x}-${y}`}
                                x={x}
                                y={y}
                                width="7"
                                height="11"
                                rx="1"
                                stroke={strokeColor}
                                strokeWidth="1.15"
                            />
                        )),
                    )}
                    {/* Side wing windows */}
                    {[516, 530, 602, 616].map((x) =>
                        [109, 128].map((y) => (
                            <rect
                                key={`b4s-${x}-${y}`}
                                x={x}
                                y={y}
                                width="8"
                                height="11"
                                rx="1"
                                stroke={strokeColor}
                                strokeWidth="1.15"
                            />
                        )),
                    )}
                    <rect
                        x="562"
                        y="146"
                        width="16"
                        height="16"
                        stroke={strokeColor}
                        strokeWidth="1.3"
                    />

                    {/* Right foliage trees */}
                    <ellipse
                        cx="658"
                        cy="118"
                        rx="16"
                        ry="24"
                        fill={softFill}
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />
                    <path
                        d="M658,142 L658,162"
                        stroke={strokeColor}
                        strokeWidth="1.3"
                    />
                    <ellipse
                        cx="694"
                        cy="108"
                        rx="20"
                        ry="30"
                        fill={softFill}
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />
                    <path
                        d="M694,138 L694,162"
                        stroke={strokeColor}
                        strokeWidth="1.4"
                    />

                    {/* Ground baseline */}
                    <line
                        x1="60"
                        y1="162"
                        x2="730"
                        y2="162"
                        stroke={strokeColor}
                        strokeWidth="1.2"
                    />
                </g>
            </svg>
        </>
    );
}

export function SpaceCategoryIcon({ variant = 'classroom', className = 'h-5 w-5' }) {
    if (variant === 'auditorium') {
        return (
            <svg
                aria-hidden="true"
                className={className}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <rect x="4" y="4" width="16" height="9" rx="2" />
                <path d="M8 13v4M16 13v4" />
                <path d="M3 20h18" />
                <circle cx="8" cy="18" r="1" fill="currentColor" stroke="none" />
                <circle cx="12" cy="18" r="1" fill="currentColor" stroke="none" />
                <circle cx="16" cy="18" r="1" fill="currentColor" stroke="none" />
            </svg>
        );
    }

    if (variant === 'meeting') {
        return (
            <svg
                aria-hidden="true"
                className={className}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <rect x="3" y="4" width="18" height="14" rx="2" />
                <path d="M8 2v4M16 2v4M3 9h18" />
                <path d="M8 14h4M14 14h2" />
            </svg>
        );
    }

    if (variant === 'canteen') {
        return (
            <svg
                aria-hidden="true"
                className={className}
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.8"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                <circle cx="9" cy="7" r="3.5" />
                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                <path d="M16 3.13a3.5 3.5 0 0 1 0 7.75" />
            </svg>
        );
    }

    return (
        <svg
            aria-hidden="true"
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <rect x="3" y="4" width="18" height="12" rx="2" />
            <path d="M7 20h10M12 16v4" />
        </svg>
    );
}
