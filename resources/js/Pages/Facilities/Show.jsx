import UpcomingBlackoutsBanner from '@/Components/Blackout/UpcomingBlackoutsBanner';
import AttachmentUploadField from '@/Components/Booking/AttachmentUploadField';
import TimeGrid from '@/Components/Booking/TimeGrid';
import InputError from '@/Components/InputError';
import EditorialShell from '@/Components/Landing/EditorialShell';
import {
    BottomEditorialBackdrop,
    SpaceCategoryIcon,
} from '@/Components/Landing/LandingIllustrations';
import useAvailability, { prefetchAvailability } from '@/Hooks/useAvailability';
import useEditorialTheme from '@/Hooks/useEditorialTheme';
import { useFocusFirstError } from '@/Hooks/useFocus';
import { CATALOG_SWR } from '@/lib/navigationCache';
import {
    isSeededPlaceholderUrl,
    resolveCategoryVariant,
    resolveFacilityPhoto,
} from '@/lib/spaceMedia';
import { Link, useForm, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

const ID_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

function getTomorrowIsoWib() {
    const now = new Date();
    const tomorrow = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate() + 1,
    );
    const year = tomorrow.getFullYear();
    const month = String(tomorrow.getMonth() + 1).padStart(2, '0');
    const day = String(tomorrow.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function formatCompactMinutes(minutes) {
    const value = Number(minutes) || 0;

    if (value >= 60) {
        const hours = Math.floor(value / 60);
        const rest = value % 60;

        return rest === 0 ? `${hours} jam` : `${hours} jam ${rest} mnt`;
    }

    return `${value} mnt`;
}

function minParticipantsForCapacity(capacity) {
    return Math.max(1, Math.ceil((Number(capacity) || 0) * 0.2));
}

function formatDurationLabel(startsAt, endsAt) {
    if (!startsAt || !endsAt) {
        return '';
    }
    const [sh, sm] = startsAt.split(':').map(Number);
    const [eh, em] = endsAt.split(':').map(Number);
    if ([sh, sm, eh, em].some(Number.isNaN)) {
        return '';
    }
    let diff = eh * 60 + em - (sh * 60 + sm);
    if (diff <= 0) {
        diff += 24 * 60;
    }
    const hours = Math.floor(diff / 60);
    const mins = diff % 60;
    if (hours > 0 && mins > 0) {
        return `${hours} Jam ${mins} Mnt`;
    }
    if (hours > 0) {
        return `${hours} Jam`;
    }
    return `${mins} Menit`;
}

function formatIndonesianDate(isoDate) {
    if (!isoDate) {
        return 'Pilih tanggal';
    }
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return isoDate;
    }
    const [year, month, day] = parts;
    const date = new Date(year, month - 1, day);
    return ID_DATE_FORMATTER.format(date);
}

export default function FacilityShow({ facility }) {
    const { auth } = usePage().props;
    const user = auth?.user ?? null;
    const dateInputRef = useRef(null);
    const { isDark, toggleTheme } = useEditorialTheme();

    const categoryVariant = resolveCategoryVariant(facility);
    const fallbackPhoto = resolveFacilityPhoto(facility);

    const images = facility.images ?? [];
    const orderedImages = useMemo(() => {
        const realImages = images.filter(
            (img) => img?.url && !isSeededPlaceholderUrl(img.url),
        );
        if (realImages.length <= 1) {
            return realImages;
        }
        const coverIdx = realImages.findIndex((img) => img.is_cover);
        if (coverIdx <= 0) {
            return realImages;
        }
        const next = [...realImages];
        const [cover] = next.splice(coverIdx, 1);
        return [cover, ...next];
    }, [images]);

    const [lightboxIndex, setLightboxIndex] = useState(null);

    useEffect(() => {
        if (lightboxIndex === null) {
            return undefined;
        }
        const handleKeyDown = (event) => {
            if (event.key === 'Escape') {
                setLightboxIndex(null);
            } else if (event.key === 'ArrowRight') {
                setLightboxIndex((prev) =>
                    prev === null ? null : (prev + 1) % orderedImages.length,
                );
            } else if (event.key === 'ArrowLeft') {
                setLightboxIndex((prev) =>
                    prev === null
                        ? null
                        : (prev - 1 + orderedImages.length) %
                          orderedImages.length,
                );
            }
        };
        document.addEventListener('keydown', handleKeyDown);
        return () => document.removeEventListener('keydown', handleKeyDown);
    }, [lightboxIndex, orderedImages.length]);

    const rules = facility.rules ?? {};
    const maxCapacity = facility.capacity ?? 1;
    const minParticipants =
        rules.min_participants ?? minParticipantsForCapacity(maxCapacity);

    const { data, setData, post, processing, errors, clearErrors } = useForm({
        resource_type: 'interval',
        resource_id: facility.id,
        service_date: getTomorrowIsoWib(),
        starts_at: '',
        ends_at: '',
        participant_count: minParticipants,
        purpose: '',
        contact_name: user?.name ?? '',
        contact_phone: user?.phone ?? '',
        attachment: null,
    });

    useFocusFirstError(errors);

    const availability = useAvailability({
        resourceType: 'interval',
        resourceId: facility.id,
        date: data.service_date,
        participants: data.participant_count || 1,
    });

    const slots = availability.data?.slots ?? [];
    const isBelowMinimum = Number(data.participant_count) < minParticipants;
    const hasSelectedTime = Boolean(data.starts_at && data.ends_at);
    const conflictError = errors.booking;

    const formattedDate = useMemo(
        () => formatIndonesianDate(data.service_date),
        [data.service_date],
    );
    const durationLabel = useMemo(
        () => formatDurationLabel(data.starts_at, data.ends_at),
        [data.starts_at, data.ends_at],
    );

    const minDurationMinutes = rules.min_duration_minutes ?? 30;
    const selectedDurationMinutes = useMemo(() => {
        if (!data.starts_at || !data.ends_at) {
            return 0;
        }
        const [sh, sm] = data.starts_at.split(':').map(Number);
        const [eh, em] = data.ends_at.split(':').map(Number);
        if ([sh, sm, eh, em].some(Number.isNaN)) {
            return 0;
        }
        let diff = eh * 60 + em - (sh * 60 + sm);
        if (diff <= 0) {
            diff += 24 * 60;
        }
        return diff;
    }, [data.starts_at, data.ends_at]);
    const isBelowMinDuration =
        hasSelectedTime && selectedDurationMinutes < minDurationMinutes;

    const { leftHours, rightHours } = useMemo(() => {
        const order = [1, 2, 3, 4, 5, 6, 0];
        const byDay = new Map(
            (facility.hours ?? []).map((h) => [Number(h.day_of_week), h]),
        );
        const sorted = order.map((day) => byDay.get(day)).filter(Boolean);
        return {
            leftHours: sorted.slice(0, 4),
            rightHours: sorted.slice(4),
        };
    }, [facility.hours]);

    const handleSelectDate = useCallback(
        (nextDate) => {
            if (!nextDate) {
                return;
            }
            setData((prev) => ({
                ...prev,
                service_date: nextDate,
                starts_at: '',
                ends_at: '',
            }));
            clearErrors('booking', 'service_date', 'starts_at', 'ends_at');
        },
        [setData, clearErrors],
    );

    const handleSelectSlot = useCallback(
        (slot) => {
            setData((prev) => ({
                ...prev,
                starts_at: slot.local_start,
                ends_at: slot.local_end,
            }));
            clearErrors('booking', 'starts_at', 'ends_at');
        },
        [setData, clearErrors],
    );

    const handlePrefetchDate = useCallback(
        (targetDate) => {
            prefetchAvailability({
                resourceType: 'interval',
                resourceId: facility.id,
                date: targetDate,
                participants: data.participant_count || 1,
            });
        },
        [facility.id, data.participant_count],
    );

    const handleParticipantsChange = (nextCount) => {
        const clamped = Math.min(
            maxCapacity,
            Math.max(minParticipants, Number(nextCount) || minParticipants),
        );
        setData('participant_count', clamped);
        clearErrors('participant_count');
    };

    const handleSubmit = (event) => {
        event.preventDefault();

        if (
            !user ||
            processing ||
            isBelowMinimum ||
            !hasSelectedTime ||
            isBelowMinDuration
        ) {
            return;
        }

        post(route('bookings.store'), {
            preserveScroll: true,
            onError: (serverErrors) => {
                if (
                    serverErrors.booking ||
                    serverErrors.starts_at ||
                    serverErrors.ends_at
                ) {
                    availability.refresh();
                }
            },
        });
    };

    const extraPhotoCount = Math.max(0, orderedImages.length - 3);
    const fullBookingHref = route('bookings.create', {
        resource_type: 'interval',
        facility_id: facility.id,
        date: data.service_date,
    });

    const cardSurface = isDark
        ? 'border-slate-800 bg-slate-900 shadow-[0_10px_28px_rgba(0,0,0,0.35)]'
        : 'border-slate-100/90 bg-white shadow-[0_8px_28px_rgba(15,23,42,0.06)]';

    const heroContent = (
        <div>
            {/* Editorial Breadcrumb */}
            <nav
                aria-label="Breadcrumb"
                className={`mb-4 flex flex-wrap items-center gap-1.5 text-xs font-medium ${
                    isDark ? 'text-slate-300' : 'text-[#475569]'
                }`}
            >
                <Link
                    href="/"
                    prefetch="hover"
                    cacheFor={CATALOG_SWR}
                    aria-label="Beranda"
                    className="inline-flex items-center transition hover:text-[#2563EB]"
                >
                    <svg
                        aria-hidden="true"
                        className="h-3.5 w-3.5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                    >
                        <path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z" />
                    </svg>
                </Link>
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 opacity-60"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <Link
                    href={route('facilities.index')}
                    prefetch="hover"
                    cacheFor={CATALOG_SWR}
                    className="transition hover:text-[#2563EB]"
                >
                    Ruangan
                </Link>
                {facility.building?.name && (
                    <>
                        <svg
                            aria-hidden="true"
                            className="h-3.5 w-3.5 opacity-60"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                        >
                            <path d="M9 18l6-6-6-6" />
                        </svg>
                        <span>{facility.building.name}</span>
                    </>
                )}
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 opacity-60"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <span
                    className={`font-bold ${
                        isDark ? 'text-white' : 'text-[#0B1739]'
                    }`}
                >
                    {facility.name}
                </span>
            </nav>

            {/* Elevated Glassmorphic Facility Overview Card */}
            <div
                className={`rounded-[24px] border p-4 shadow-[0_20px_50px_rgba(15,23,42,0.11)] backdrop-blur-md sm:p-6 ${
                    isDark
                        ? 'border-slate-700/80 bg-slate-900/95'
                        : 'border-white/95 bg-white/95'
                }`}
            >
                <div className="grid gap-6 lg:grid-cols-[minmax(0,0.92fr)_minmax(0,1.08fr)] lg:items-center">
                    {/* Photo Mosaic Gallery */}
                    <div>
                        {orderedImages.length === 0 ? (
                            <div className="relative h-56 w-full overflow-hidden rounded-2xl bg-slate-100 sm:h-64">
                                <img
                                    src={fallbackPhoto}
                                    alt={`Foto ${facility.name}`}
                                    decoding="async"
                                    className="h-full w-full object-cover"
                                />
                                <span className="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-[#0F172A] shadow-md backdrop-blur-sm">
                                    {facility.code} ·{' '}
                                    {facility.type?.name ?? 'Fasilitas Kampus'}
                                </span>
                            </div>
                        ) : orderedImages.length === 1 ? (
                            <button
                                type="button"
                                onClick={() => setLightboxIndex(0)}
                                className="group relative block h-56 w-full overflow-hidden rounded-2xl sm:h-64"
                            >
                                <img
                                    src={orderedImages[0].url}
                                    alt={
                                        orderedImages[0].alt_text ??
                                        facility.name
                                    }
                                    decoding="async"
                                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                />
                            </button>
                        ) : orderedImages.length === 2 ? (
                            <div className="grid h-56 grid-cols-2 gap-2.5 sm:h-64">
                                {orderedImages.slice(0, 2).map((img, idx) => (
                                    <button
                                        key={img.id}
                                        type="button"
                                        onClick={() => setLightboxIndex(idx)}
                                        className="group relative h-full w-full overflow-hidden rounded-2xl"
                                    >
                                        <img
                                            src={img.url}
                                            alt={img.alt_text ?? facility.name}
                                            decoding="async"
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                        />
                                    </button>
                                ))}
                            </div>
                        ) : (
                            <div className="grid h-56 grid-cols-[1.6fr_1fr] gap-2.5 sm:h-64">
                                <button
                                    type="button"
                                    onClick={() => setLightboxIndex(0)}
                                    className="group relative h-full w-full overflow-hidden rounded-2xl"
                                >
                                    <img
                                        src={orderedImages[0].url}
                                        alt={
                                            orderedImages[0].alt_text ??
                                            facility.name
                                        }
                                        decoding="async"
                                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                    />
                                </button>
                                <div className="grid grid-rows-2 gap-2.5">
                                    <button
                                        type="button"
                                        onClick={() => setLightboxIndex(1)}
                                        className="group relative h-full w-full overflow-hidden rounded-2xl"
                                    >
                                        <img
                                            src={orderedImages[1].url}
                                            alt={
                                                orderedImages[1].alt_text ??
                                                facility.name
                                            }
                                            loading="lazy"
                                            decoding="async"
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setLightboxIndex(2)}
                                        className="group relative h-full w-full overflow-hidden rounded-2xl"
                                    >
                                        <img
                                            src={orderedImages[2].url}
                                            alt={
                                                orderedImages[2].alt_text ??
                                                facility.name
                                            }
                                            loading="lazy"
                                            decoding="async"
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                        />
                                        {extraPhotoCount > 0 && (
                                            <span className="absolute bottom-2 right-2 rounded-full bg-[#0F172A]/85 px-3 py-1 text-xs font-bold text-white backdrop-blur-sm">
                                                +{extraPhotoCount} Foto
                                            </span>
                                        )}
                                    </button>
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Right Info & 4 Spec Cards */}
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-[#2563EB] to-[#1D4ED8] px-3.5 py-1 text-xs font-bold text-white shadow-sm">
                            <SpaceCategoryIcon
                                variant={categoryVariant}
                                className="h-3.5 w-3.5"
                            />
                            <span>
                                {facility.type?.name ?? 'Fasilitas'} ·{' '}
                                {facility.code}
                            </span>
                        </span>

                        <h1
                            className={`mt-3 font-display text-2xl font-extrabold tracking-tight sm:text-[30px] sm:leading-tight ${
                                isDark ? 'text-white' : 'text-[#0B1739]'
                            }`}
                        >
                            {facility.name}
                        </h1>

                        <p
                            className={`mt-1.5 flex items-center gap-1.5 text-sm font-medium ${
                                isDark ? 'text-slate-300' : 'text-[#475569]'
                            }`}
                        >
                            <svg
                                aria-hidden="true"
                                className="h-4 w-4 shrink-0 text-[#2563EB]"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            <span>
                                {facility.building?.name ?? 'Gedung Kampus'}
                                {facility.building?.address
                                    ? `, ${facility.building.address}`
                                    : ''}
                            </span>
                        </p>

                        {facility.description && (
                            <p
                                className={`mt-2.5 line-clamp-2 text-xs leading-relaxed ${
                                    isDark
                                        ? 'text-slate-400'
                                        : 'text-[#64748B]'
                                }`}
                            >
                                {facility.description}
                            </p>
                        )}

                        {facility.amenities?.length > 0 && (
                            <div className="mt-3.5">
                                <p className="text-[10.5px] font-bold uppercase tracking-wider text-[#64748B]">
                                    Perlengkapan Ruangan
                                </p>
                                <div className="mt-1.5 flex flex-wrap gap-1.5">
                                    {facility.amenities.map((amenity) => (
                                        <span
                                            key={amenity.value}
                                            className={`inline-flex items-center rounded-full border px-3 py-1 text-xs font-medium ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800 text-slate-200'
                                                    : 'border-slate-200 bg-[#FAFBFD] text-[#334155]'
                                            }`}
                                        >
                                            {amenity.label}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* 4 Spec Cards */}
                        <div className="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                            {[
                                {
                                    label: 'Kapasitas',
                                    value: `${maxCapacity} Orang`,
                                    icon: (
                                        <>
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                        </>
                                    ),
                                },
                                {
                                    label: rules.requires_approval
                                        ? 'Perlu Approval'
                                        : 'Persetujuan',
                                    value: rules.requires_approval
                                        ? 'Manager'
                                        : 'Otomatis',
                                    icon: (
                                        <>
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                            <path d="m9 12 2 2 4-4" />
                                        </>
                                    ),
                                },
                                {
                                    label: 'Buffer',
                                    value: `${rules.buffer_minutes ?? 0} Menit`,
                                    icon: (
                                        <>
                                            <circle cx="12" cy="12" r="9" />
                                            <polyline points="12 7 12 12 15 15" />
                                        </>
                                    ),
                                },
                                {
                                    label: 'Durasi',
                                    value: `${formatCompactMinutes(
                                        rules.min_duration_minutes,
                                    )} – ${formatCompactMinutes(
                                        rules.max_duration_minutes,
                                    )}`,
                                    icon: (
                                        <>
                                            <rect
                                                x="3"
                                                y="4"
                                                width="18"
                                                height="18"
                                                rx="2"
                                            />
                                            <path d="M16 2v4" />
                                            <path d="M8 2v4" />
                                            <path d="M3 10h18" />
                                        </>
                                    ),
                                },
                            ].map((spec) => (
                                <div
                                    key={spec.label}
                                    className={`flex items-center gap-2.5 rounded-2xl border px-3 py-2.5 ${
                                        isDark
                                            ? 'border-slate-800 bg-slate-800/70'
                                            : 'border-slate-200/80 bg-[#FAFBFD]'
                                    }`}
                                >
                                    <span
                                        aria-hidden="true"
                                        className={`inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl shadow-sm ${
                                            isDark
                                                ? 'bg-slate-900 text-blue-400'
                                                : 'bg-[#F1F5FD] text-[#2563EB]'
                                        }`}
                                    >
                                        <svg
                                            className="h-4 w-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2"
                                        >
                                            {spec.icon}
                                        </svg>
                                    </span>
                                    <div className="min-w-0">
                                        <p className="text-[11px] font-medium text-[#64748B]">
                                            {spec.label}
                                        </p>
                                        <p
                                            className={`truncate text-xs font-bold ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            {spec.value}
                                        </p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );

    return (
        <EditorialShell
            title={facility.name}
            activeNav="facilities"
            accent="blue"
            heroImage={fallbackPhoto}
            compactHero={true}
            isDark={isDark}
            onToggleTheme={toggleTheme}
            heroContent={heroContent}
        >
            <section className="relative overflow-hidden pb-16 pt-2">
                <div className="relative z-10 mx-auto max-w-[1360px] px-4 sm:px-8 lg:px-12">
                    <UpcomingBlackoutsBanner
                        blackouts={facility.upcoming_blackouts}
                        resourceLabel="ruangan"
                    />

                    {/* Main 2-Column Workspace */}
                    <form
                        onSubmit={handleSubmit}
                        className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_380px] xl:grid-cols-[minmax(0,1fr)_405px]"
                    >
                        {/* Left Column: Schedule Grid + Operating Hours & Rules */}
                        <div className="space-y-6">
                            {/* Schedule Grid Card */}
                            <section
                                className={`rounded-[22px] border p-4 sm:p-6 ${cardSurface}`}
                            >
                                <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                                    <div className="flex items-center gap-2.5">
                                        <span
                                            aria-hidden="true"
                                            className={`inline-flex h-9 w-9 items-center justify-center rounded-xl ${
                                                isDark
                                                    ? 'bg-blue-500/15 text-blue-400'
                                                    : 'bg-[#EFF6FF] text-[#2563EB]'
                                            }`}
                                        >
                                            <svg
                                                className="h-5 w-5"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="2"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <rect
                                                    x="3"
                                                    y="4"
                                                    width="18"
                                                    height="18"
                                                    rx="2"
                                                />
                                                <path d="M16 2v4" />
                                                <path d="M8 2v4" />
                                                <path d="M3 10h18" />
                                                <path d="m9 16 2 2 4-4" />
                                            </svg>
                                        </span>
                                        <h2
                                            className={`font-display text-base font-extrabold tracking-tight ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0B1739]'
                                            }`}
                                        >
                                            Pilih Jadwal Tersedia · WIB
                                        </h2>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <div className="relative">
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    if (
                                                        dateInputRef.current
                                                            ?.showPicker
                                                    ) {
                                                        dateInputRef.current.showPicker();
                                                    } else {
                                                        dateInputRef.current?.focus();
                                                    }
                                                }}
                                                className={`inline-flex min-h-9 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-semibold transition ${
                                                    isDark
                                                        ? 'border-slate-700 bg-slate-800 text-slate-200 hover:border-blue-500'
                                                        : 'border-slate-200 bg-[#FAFBFD] text-[#334155] hover:border-[#93C5FD] hover:text-[#2563EB]'
                                                }`}
                                            >
                                                <svg
                                                    aria-hidden="true"
                                                    className="h-3.5 w-3.5"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    strokeWidth="2"
                                                >
                                                    <rect
                                                        x="3"
                                                        y="4"
                                                        width="18"
                                                        height="18"
                                                        rx="2"
                                                    />
                                                    <path d="M16 2v4" />
                                                    <path d="M8 2v4" />
                                                    <path d="M3 10h18" />
                                                </svg>
                                                <span>Pilih Tanggal</span>
                                            </button>
                                            <label
                                                htmlFor="facility_service_date"
                                                className="sr-only"
                                            >
                                                Tanggal layanan (WIB)
                                            </label>
                                            <input
                                                ref={dateInputRef}
                                                id="facility_service_date"
                                                type="date"
                                                value={data.service_date}
                                                onChange={(e) =>
                                                    handleSelectDate(
                                                        e.target.value,
                                                    )
                                                }
                                                className="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                            />
                                        </div>

                                        <button
                                            type="button"
                                            onClick={availability.refresh}
                                            className={`inline-flex min-h-9 items-center rounded-full border px-3.5 py-2 text-xs font-bold transition ${
                                                isDark
                                                    ? 'border-blue-500/40 bg-blue-500/15 text-blue-300 hover:bg-[#2563EB] hover:text-white'
                                                    : 'border-[#2563EB]/25 bg-[#EFF6FF] text-[#1D4ED8] hover:bg-[#2563EB] hover:text-white'
                                            }`}
                                        >
                                            Segarkan
                                        </button>
                                    </div>
                                </div>

                                <div
                                    className={
                                        isDark
                                            ? 'rounded-2xl bg-white p-3 text-[#0F172A]'
                                            : ''
                                    }
                                >
                                    <TimeGrid
                                        slots={slots}
                                        loading={availability.loading}
                                        error={availability.error}
                                        selectedStart={data.starts_at}
                                        selectedEnd={data.ends_at}
                                        onSelectSlot={handleSelectSlot}
                                        onRetry={availability.refresh}
                                        serviceDate={data.service_date}
                                        onSelectDate={handleSelectDate}
                                        onPrefetchDate={handlePrefetchDate}
                                        bufferMinutes={
                                            rules.buffer_minutes ?? 15
                                        }
                                        minDurationMinutes={minDurationMinutes}
                                        maxDurationMinutes={
                                            rules.max_duration_minutes ?? 240
                                        }
                                    />
                                </div>

                                <InputError
                                    message={errors.starts_at || errors.ends_at}
                                    className="mt-2"
                                />
                            </section>

                            {/* Operating Hours & Booking Rules Card */}
                            <section
                                className={`rounded-[22px] border p-4 sm:p-6 ${cardSurface}`}
                            >
                                <div className="mb-4 flex items-center gap-2.5">
                                    <span
                                        aria-hidden="true"
                                        className={`inline-flex h-9 w-9 items-center justify-center rounded-xl ${
                                            isDark
                                                ? 'bg-blue-500/15 text-blue-400'
                                                : 'bg-[#EFF6FF] text-[#2563EB]'
                                        }`}
                                    >
                                        <svg
                                            className="h-5 w-5"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2"
                                        >
                                            <circle cx="12" cy="12" r="9" />
                                            <polyline points="12 7 12 12 15 15" />
                                        </svg>
                                    </span>
                                    <h2
                                        className={`font-display text-base font-extrabold tracking-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0B1739]'
                                        }`}
                                    >
                                        Jam Operasional &amp; Aturan Booking
                                    </h2>
                                </div>

                                <div className="grid gap-5 md:grid-cols-[1.15fr_1fr] md:items-start">
                                    <div className="grid grid-cols-1 gap-x-4 gap-y-1.5 text-xs sm:grid-cols-2 sm:gap-y-2">
                                        {[leftHours, rightHours].map(
                                            (hours, columnIndex) => (
                                                <div
                                                    key={columnIndex}
                                                    className="space-y-1.5 sm:space-y-2"
                                                >
                                                    {hours.map((hour) => (
                                                        <div
                                                            key={
                                                                hour.day_of_week
                                                            }
                                                            className={`flex items-center justify-between gap-3 rounded-xl px-3 py-2 ${
                                                                isDark
                                                                    ? 'bg-slate-800/80'
                                                                    : 'bg-[#FAFBFD]'
                                                            }`}
                                                        >
                                                            <span
                                                                className={`font-medium ${
                                                                    isDark
                                                                        ? 'text-slate-300'
                                                                        : 'text-[#475569]'
                                                                }`}
                                                            >
                                                                {hour.day_label}
                                                            </span>
                                                            {hour.is_closed ? (
                                                                <span className="font-semibold text-[#D97706]">
                                                                    Tutup
                                                                </span>
                                                            ) : (
                                                                <span
                                                                    className={`whitespace-nowrap font-semibold tabular-nums ${
                                                                        isDark
                                                                            ? 'text-white'
                                                                            : 'text-[#0F172A]'
                                                                    }`}
                                                                >
                                                                    {
                                                                        hour.opens_at
                                                                    }{' '}
                                                                    –{' '}
                                                                    {
                                                                        hour.closes_at
                                                                    }
                                                                </span>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                            ),
                                        )}
                                    </div>

                                    <div
                                        className={`grid grid-cols-1 gap-3 border-t pt-4 sm:grid-cols-2 sm:gap-4 md:border-l md:border-t-0 md:pl-5 md:pt-0 ${
                                            isDark
                                                ? 'border-slate-800'
                                                : 'border-slate-200/80'
                                        }`}
                                    >
                                        {[
                                            {
                                                label: 'Minimal Notice',
                                                value: `${rules.min_notice_hours ?? 0} Jam`,
                                            },
                                            {
                                                label: 'Kuota Mingguan',
                                                value: `${rules.weekly_quota ?? 3} Reservasi Aktif`,
                                            },
                                            {
                                                label: 'Maks. Reservasi',
                                                value: `${rules.max_advance_days ?? 14} Hari ke Depan`,
                                            },
                                            {
                                                label: 'Zona Waktu',
                                                value:
                                                    facility.timezone ??
                                                    'Asia/Jakarta',
                                            },
                                        ].map((ruleItem) => (
                                            <div key={ruleItem.label}>
                                                <p className="text-[11px] font-medium text-[#64748B]">
                                                    {ruleItem.label}
                                                </p>
                                                <p
                                                    className={`mt-0.5 text-xs font-bold ${
                                                        isDark
                                                            ? 'text-white'
                                                            : 'text-[#0F172A]'
                                                    }`}
                                                >
                                                    {ruleItem.value}
                                                </p>
                                            </div>
                                        ))}

                                        {Boolean(rules.requires_attachment) && (
                                            <div className="sm:col-span-2">
                                                <p className="text-[11px] font-medium text-[#64748B]">
                                                    Lampiran
                                                </p>
                                                <p className="mt-0.5 text-xs font-bold text-[#D97706]">
                                                    Wajib lampiran surat
                                                    pengantar/proposal
                                                </p>
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </section>
                        </div>

                        {/* Right Column: Sticky Reservation Form Card */}
                        <aside className="lg:sticky lg:top-6">
                            <section
                                className={`rounded-[22px] border p-5 sm:p-6 ${cardSurface}`}
                            >
                                <div className="flex items-center gap-2.5">
                                    <span
                                        aria-hidden="true"
                                        className="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-[#2563EB] to-[#0F766E] text-white shadow-sm"
                                    >
                                        <svg
                                            className="h-4 w-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2.2"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                        >
                                            <rect
                                                x="3"
                                                y="4"
                                                width="18"
                                                height="18"
                                                rx="2"
                                            />
                                            <path d="M16 2v4" />
                                            <path d="M8 2v4" />
                                            <path d="M3 10h18" />
                                            <path d="m9 16 2 2 4-4" />
                                        </svg>
                                    </span>
                                    <h2
                                        className={`font-display text-lg font-extrabold tracking-tight ${
                                            isDark
                                                ? 'text-white'
                                                : 'text-[#0B1739]'
                                        }`}
                                    >
                                        Form Reservasi Ruangan
                                    </h2>
                                </div>

                                {conflictError && (
                                    <div
                                        role="alert"
                                        className="mt-4 rounded-2xl border border-red-200 bg-red-50 p-3.5 text-xs text-[#B91C1C]"
                                    >
                                        <p className="font-bold">
                                            Slot tidak dapat diproses (konflik
                                            ketersediaan)
                                        </p>
                                        <p className="mt-1 leading-relaxed">
                                            {conflictError}
                                        </p>
                                        <button
                                            type="button"
                                            onClick={availability.refresh}
                                            className="mt-2.5 rounded-full bg-[#B91C1C] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-red-800"
                                        >
                                            Segarkan ketersediaan
                                        </button>
                                    </div>
                                )}

                                {hasSelectedTime && isBelowMinDuration ? (
                                    <div className="mt-4 flex items-start gap-2.5 rounded-2xl border border-amber-200/90 bg-[#FFFBEB] p-3.5">
                                        <span
                                            aria-hidden="true"
                                            className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#D97706] text-xs font-bold text-white"
                                        >
                                            !
                                        </span>
                                        <div className="min-w-0 text-xs">
                                            <p className="font-bold leading-snug text-[#0F172A]">
                                                {formattedDate} ·{' '}
                                                {data.starts_at} –{' '}
                                                {data.ends_at} WIB
                                                {durationLabel
                                                    ? ` · ${durationLabel}`
                                                    : ''}
                                            </p>
                                            <p className="mt-1 font-semibold leading-relaxed text-[#B45309]">
                                                Durasi kurang dari minimal{' '}
                                                {minDurationMinutes} menit —
                                                klik blok biru lain untuk
                                                menambah durasi (tiap blok 30
                                                menit).
                                            </p>
                                        </div>
                                    </div>
                                ) : hasSelectedTime ? (
                                    <div className="mt-4 flex items-start gap-2.5 rounded-2xl border border-emerald-200/90 bg-[#ECFDF5] p-3.5">
                                        <span
                                            aria-hidden="true"
                                            className="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#10B981] text-white"
                                        >
                                            <svg
                                                className="h-3 w-3"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth="3"
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                            >
                                                <polyline points="20 6 9 17 4 12" />
                                            </svg>
                                        </span>
                                        <div className="min-w-0 text-xs">
                                            <p className="font-bold leading-snug text-[#0F172A]">
                                                {formattedDate} ·{' '}
                                                {data.starts_at} –{' '}
                                                {data.ends_at} WIB
                                                {durationLabel
                                                    ? ` · ${durationLabel}`
                                                    : ''}
                                            </p>
                                            <p className="mt-1 flex items-center gap-1.5 font-semibold text-[#15803D]">
                                                <span className="h-2 w-2 rounded-full bg-[#10B981]" />
                                                Slot tersedia, tidak bentrok
                                            </p>
                                        </div>
                                    </div>
                                ) : (
                                    <div
                                        className={`mt-4 rounded-2xl border border-dashed p-3.5 text-xs ${
                                            isDark
                                                ? 'border-slate-700 bg-slate-800/60 text-slate-300'
                                                : 'border-slate-300 bg-[#FAFBFD] text-[#475569]'
                                        }`}
                                    >
                                        <p
                                            className={`font-semibold ${
                                                isDark
                                                    ? 'text-white'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            Belum ada jadwal dipilih
                                        </p>
                                        <p className="mt-0.5 leading-relaxed">
                                            Klik blok 30 menit pada grid jadwal
                                            untuk memilih waktu reservasi —
                                            minimal booking {minDurationMinutes}{' '}
                                            menit.
                                        </p>
                                    </div>
                                )}

                                <div className="mt-5 space-y-4">
                                    {/* Jumlah Peserta */}
                                    <div>
                                        <label
                                            htmlFor="show_participant_count"
                                            className={`flex items-center gap-1.5 text-xs font-bold ${
                                                isDark
                                                    ? 'text-slate-100'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            <span>
                                                Jumlah Peserta{' '}
                                                <span className="text-[#DC2626]">
                                                    *
                                                </span>
                                            </span>
                                        </label>
                                        <div
                                            className={`mt-1.5 flex items-center justify-between rounded-xl border px-2.5 py-1.5 ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800'
                                                    : 'border-slate-200 bg-[#FAFBFD]'
                                            }`}
                                        >
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleParticipantsChange(
                                                        Number(
                                                            data.participant_count,
                                                        ) - 1,
                                                    )
                                                }
                                                disabled={
                                                    Number(
                                                        data.participant_count,
                                                    ) <= minParticipants
                                                }
                                                aria-label="Kurangi jumlah peserta"
                                                className={`inline-flex h-8 w-8 items-center justify-center rounded-full text-base font-bold transition disabled:cursor-not-allowed disabled:opacity-40 ${
                                                    isDark
                                                        ? 'bg-slate-700 text-white hover:bg-slate-600'
                                                        : 'bg-white text-[#334155] shadow-sm hover:bg-slate-100'
                                                }`}
                                            >
                                                −
                                            </button>
                                            <input
                                                id="show_participant_count"
                                                name="participant_count"
                                                type="number"
                                                min={minParticipants}
                                                max={maxCapacity}
                                                value={data.participant_count}
                                                onChange={(e) =>
                                                    handleParticipantsChange(
                                                        e.target.value,
                                                    )
                                                }
                                                className={`w-20 border-0 bg-transparent text-center text-sm font-bold focus:outline-none focus:ring-0 ${
                                                    isDark
                                                        ? 'text-white'
                                                        : 'text-[#0F172A]'
                                                }`}
                                            />
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    handleParticipantsChange(
                                                        Number(
                                                            data.participant_count,
                                                        ) + 1,
                                                    )
                                                }
                                                disabled={
                                                    Number(
                                                        data.participant_count,
                                                    ) >= maxCapacity
                                                }
                                                aria-label="Tambah jumlah peserta"
                                                className={`inline-flex h-8 w-8 items-center justify-center rounded-full text-base font-bold transition disabled:cursor-not-allowed disabled:opacity-40 ${
                                                    isDark
                                                        ? 'bg-slate-700 text-white hover:bg-slate-600'
                                                        : 'bg-white text-[#334155] shadow-sm hover:bg-slate-100'
                                                }`}
                                            >
                                                +
                                            </button>
                                        </div>
                                        <p className="mt-1 text-[11px] font-medium text-[#64748B]">
                                            Minimal {minParticipants} orang (20%
                                            dari kapasitas) · Maks.{' '}
                                            {maxCapacity} orang
                                        </p>
                                        {isBelowMinimum && (
                                            <p className="mt-1 text-[11px] font-semibold text-[#DC2626]">
                                                Jumlah peserta kurang dari
                                                minimal {minParticipants} orang.
                                            </p>
                                        )}
                                        <InputError
                                            message={errors.participant_count}
                                            className="mt-1"
                                        />
                                    </div>

                                    {/* Tujuan / Nama Kegiatan */}
                                    <div>
                                        <label
                                            htmlFor="show_purpose"
                                            className={`block text-xs font-bold ${
                                                isDark
                                                    ? 'text-slate-100'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            Tujuan / Nama Kegiatan{' '}
                                            <span className="text-[#DC2626]">
                                                *
                                            </span>
                                        </label>
                                        <input
                                            id="show_purpose"
                                            name="purpose"
                                            type="text"
                                            placeholder="Presentasi Proyek Pemrograman Web"
                                            value={data.purpose}
                                            onChange={(e) =>
                                                setData(
                                                    'purpose',
                                                    e.target.value,
                                                )
                                            }
                                            className={`mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm focus:border-[#2563EB] focus:ring-[#2563EB] ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800 text-white placeholder:text-slate-500'
                                                    : 'border-slate-200 bg-[#FAFBFD] text-[#0F172A] placeholder:text-[#94A3B8]'
                                            }`}
                                        />
                                        <InputError
                                            message={errors.purpose}
                                            className="mt-1"
                                        />
                                    </div>

                                    {/* Nomor Kontak */}
                                    <div>
                                        <label
                                            htmlFor="show_contact_phone"
                                            className={`block text-xs font-bold ${
                                                isDark
                                                    ? 'text-slate-100'
                                                    : 'text-[#0F172A]'
                                            }`}
                                        >
                                            Nomor Kontak (WhatsApp){' '}
                                            <span className="text-[#DC2626]">
                                                *
                                            </span>
                                        </label>
                                        <input
                                            id="show_contact_phone"
                                            name="contact_phone"
                                            type="tel"
                                            placeholder="0812 3456 7890"
                                            value={data.contact_phone}
                                            onChange={(e) =>
                                                setData(
                                                    'contact_phone',
                                                    e.target.value,
                                                )
                                            }
                                            className={`mt-1.5 block w-full rounded-xl px-3.5 py-2.5 text-sm focus:border-[#2563EB] focus:ring-[#2563EB] ${
                                                isDark
                                                    ? 'border-slate-700 bg-slate-800 text-white placeholder:text-slate-500'
                                                    : 'border-slate-200 bg-[#FAFBFD] text-[#0F172A] placeholder:text-[#94A3B8]'
                                            }`}
                                        />
                                        <InputError
                                            message={errors.contact_phone}
                                            className="mt-1"
                                        />
                                    </div>

                                    {/* Dokumen Pendukung */}
                                    <div
                                        className={
                                            isDark
                                                ? 'rounded-xl bg-white p-3 text-[#0F172A]'
                                                : ''
                                        }
                                    >
                                        <AttachmentUploadField
                                            file={data.attachment}
                                            required={Boolean(
                                                rules.requires_attachment,
                                            )}
                                            error={errors.attachment}
                                            disabled={processing}
                                            onChangeFile={(nextFile) => {
                                                setData('attachment', nextFile);
                                                clearErrors('attachment');
                                            }}
                                        />
                                    </div>
                                </div>

                                {/* Approval Notice Box */}
                                {rules.requires_approval ? (
                                    <div className="mt-5 flex items-start gap-2.5 rounded-2xl border border-amber-200/80 bg-[#FFFBEB] p-3.5 text-xs leading-relaxed text-[#78350F]">
                                        <span
                                            aria-hidden="true"
                                            className="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#D97706] text-[10px] font-bold text-white"
                                        >
                                            !
                                        </span>
                                        <p>
                                            Reservasi ruangan memerlukan
                                            persetujuan Manager. Slot ditahan
                                            sementara selama 24 jam.
                                        </p>
                                    </div>
                                ) : (
                                    <div className="mt-5 flex items-start gap-2.5 rounded-2xl border border-[#CCFBF1] bg-[#F0FDFA] p-3.5 text-xs leading-relaxed text-[#134E4A]">
                                        <span
                                            aria-hidden="true"
                                            className="mt-0.5 inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#0F766E] text-[10px] font-bold text-white"
                                        >
                                            i
                                        </span>
                                        <p>
                                            Reservasi ruangan ini disetujui
                                            otomatis tanpa perlu menunggu
                                            persetujuan Manager.
                                        </p>
                                    </div>
                                )}

                                {/* Primary CTA */}
                                {user ? (
                                    <button
                                        type="submit"
                                        disabled={
                                            processing ||
                                            !hasSelectedTime ||
                                            isBelowMinimum ||
                                            isBelowMinDuration
                                        }
                                        className="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-[#2563EB] to-[#1D4ED8] px-5 py-3 text-sm font-bold text-white shadow-[0_10px_24px_rgba(37,99,235,0.34)] transition hover:from-[#1D4ED8] hover:to-[#1E40AF] focus:outline-none focus:ring-2 focus:ring-[#2563EB] focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <svg
                                            aria-hidden="true"
                                            className="h-4 w-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2.2"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                        >
                                            <line
                                                x1="22"
                                                y1="2"
                                                x2="11"
                                                y2="13"
                                            />
                                            <polygon points="22 2 15 22 11 13 2 9 22 2" />
                                        </svg>
                                        <span>
                                            {processing
                                                ? 'Memproses reservasi…'
                                                : rules.requires_approval
                                                  ? 'Ajukan Reservasi Ruangan'
                                                  : 'Konfirmasi Reservasi Ruangan'}
                                        </span>
                                    </button>
                                ) : (
                                    <Link
                                        href={fullBookingHref}
                                        className="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-[#2563EB] to-[#1D4ED8] px-5 py-3 text-sm font-bold text-white shadow-[0_10px_24px_rgba(37,99,235,0.34)] transition hover:from-[#1D4ED8] hover:to-[#1E40AF]"
                                    >
                                        <svg
                                            aria-hidden="true"
                                            className="h-4 w-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="2.2"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                        >
                                            <line
                                                x1="22"
                                                y1="2"
                                                x2="11"
                                                y2="13"
                                            />
                                            <polygon points="22 2 15 22 11 13 2 9 22 2" />
                                        </svg>
                                        <span>Masuk untuk Ajukan Reservasi</span>
                                    </Link>
                                )}
                            </section>
                        </aside>
                    </form>
                </div>

                <BottomEditorialBackdrop isDark={isDark} accent="blue" />
            </section>

            {/* Lightbox Modal for Photo Gallery */}
            {lightboxIndex !== null && orderedImages[lightboxIndex] && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label="Galeri foto ruangan"
                    onClick={() => setLightboxIndex(null)}
                    className="animate-modal-backdrop fixed inset-0 z-50 flex items-center justify-center bg-[#0F172A]/90 p-4"
                >
                    <div
                        onClick={(e) => e.stopPropagation()}
                        className="animate-modal-panel relative max-h-[90vh] w-full max-w-4xl overflow-hidden rounded-2xl bg-[#0F172A] shadow-2xl"
                    >
                        <button
                            type="button"
                            onClick={() => setLightboxIndex(null)}
                            aria-label="Tutup galeri"
                            className="absolute right-3 top-3 z-10 inline-flex h-9 w-9 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75"
                        >
                            ✕
                        </button>

                        <img
                            src={orderedImages[lightboxIndex].url}
                            alt={
                                orderedImages[lightboxIndex].alt_text ??
                                facility.name
                            }
                            className="max-h-[75vh] w-full object-contain"
                        />

                        {orderedImages.length > 1 && (
                            <div className="flex items-center justify-between bg-[#0F172A] px-4 py-3 text-xs text-slate-300">
                                <button
                                    type="button"
                                    onClick={() =>
                                        setLightboxIndex(
                                            (lightboxIndex -
                                                1 +
                                                orderedImages.length) %
                                                orderedImages.length,
                                        )
                                    }
                                    className="rounded-full border border-slate-700 px-3.5 py-1.5 font-semibold text-white transition hover:bg-slate-800"
                                >
                                    ← Sebelumnya
                                </button>
                                <span>
                                    Foto {lightboxIndex + 1} dari{' '}
                                    {orderedImages.length}
                                </span>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setLightboxIndex(
                                            (lightboxIndex + 1) %
                                                orderedImages.length,
                                        )
                                    }
                                    className="rounded-full border border-slate-700 px-3.5 py-1.5 font-semibold text-white transition hover:bg-slate-800"
                                >
                                    Berikutnya →
                                </button>
                            </div>
                        )}
                    </div>
                </div>
            )}
        </EditorialShell>
    );
}
