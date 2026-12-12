const SHORT_DATE_FORMATTER = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

export function formatShortDate(isoDate, placeholder = 'Pilih tanggal') {
    if (!isoDate) {
        return placeholder;
    }

    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some(Number.isNaN)) {
        return isoDate;
    }

    const date = new Date(parts[0], parts[1] - 1, parts[2]);
    return SHORT_DATE_FORMATTER.format(date);
}

export function getInitials(name = '') {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return 'CS';
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

export function isSeededPlaceholderUrl(url) {
    return (
        typeof url === 'string' &&
        /\/storage\/facilities\/(untidar|demo)\//i.test(url)
    );
}

export function resolveFacilityPhoto(facility, fallbackVariant = null) {
    const url = facility?.cover_url;

    if (url && !isSeededPlaceholderUrl(url)) {
        return url;
    }

    const slug = (facility?.type?.slug ?? '').toLowerCase();
    const name = (facility?.name ?? '').toLowerCase();

    if (
        fallbackVariant === 'auditorium' ||
        slug.includes('aula') ||
        name.includes('auditorium') ||
        name.includes('aula')
    ) {
        return '/images/landing/space-auditorium.webp';
    }

    if (
        fallbackVariant === 'meeting' ||
        slug.includes('seminar') ||
        slug.includes('studio') ||
        slug.includes('rapat') ||
        name.includes('rapat') ||
        name.includes('senat') ||
        name.includes('seminar')
    ) {
        return '/images/landing/space-meeting.webp';
    }

    return '/images/landing/space-classroom.webp';
}

export function resolveCategoryVariant(facility) {
    const slug = (facility?.type?.slug ?? '').toLowerCase();
    const name = (facility?.name ?? '').toLowerCase();

    if (
        slug.includes('aula') ||
        name.includes('auditorium') ||
        name.includes('aula')
    ) {
        return 'auditorium';
    }

    if (
        slug.includes('seminar') ||
        slug.includes('rapat') ||
        name.includes('rapat') ||
        name.includes('senat') ||
        name.includes('seminar')
    ) {
        return 'meeting';
    }

    return 'classroom';
}

export function formatAmenitySummary(facility, maxAmenities = 2) {
    const parts = [];
    if (facility?.capacity) {
        parts.push(`Hingga ${facility.capacity} orang`);
    }

    const amenityLabels = (facility?.amenities ?? [])
        .map((item) => {
            const val = item?.value ?? '';
            if (val === 'ac') {
                return 'AC';
            }
            if (val === 'projector') {
                return 'Proyektor';
            }
            if (val === 'wifi') {
                return 'Wi-Fi';
            }
            if (val === 'sound_system') {
                return 'Audio';
            }
            if (val === 'computer') {
                return 'Komputer';
            }
            return item?.label ?? '';
        })
        .filter(Boolean);

    parts.push(...amenityLabels.slice(0, maxAmenities));

    return parts.join(' • ');
}
