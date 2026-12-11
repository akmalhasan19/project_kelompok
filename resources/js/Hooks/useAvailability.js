import { useCallback, useEffect, useRef, useState } from 'react';

const CACHE_TTL_MS = 60_000;
const MAX_CACHE_ENTRIES = 50;

const cache = new Map();
const inflightPrefetches = new Map();

function getCachedEntry(key) {
    const entry = cache.get(key);
    if (!entry) {
        return null;
    }

    if (Date.now() - entry.timestamp > CACHE_TTL_MS) {
        cache.delete(key);
        return null;
    }

    // Refresh LRU order
    cache.delete(key);
    cache.set(key, entry);
    return entry.data;
}

function setCachedEntry(key, data) {
    if (cache.has(key)) {
        cache.delete(key);
    } else if (cache.size >= MAX_CACHE_ENTRIES) {
        const oldestKey = cache.keys().next().value;
        if (oldestKey !== undefined) {
            cache.delete(oldestKey);
        }
    }

    cache.set(key, { data, timestamp: Date.now() });
}

function buildKey({
    resourceType,
    resourceId,
    date,
    participants,
    slotCount,
    ignoreReservationId,
}) {
    return [
        resourceType,
        resourceId,
        date,
        participants ?? 1,
        slotCount ?? 1,
        ignoreReservationId ?? null,
    ].join(':');
}

function buildQueryParams({
    resourceType,
    resourceId,
    date,
    participants = 1,
    slotCount = 1,
    ignoreReservationId = null,
}) {
    const params = new URLSearchParams({
        resource_type: resourceType,
        resource_id: String(resourceId),
        date,
        participants: String(participants),
        slot_count: String(slotCount ?? 1),
    });

    if (ignoreReservationId != null) {
        params.set('ignore_reservation_id', String(ignoreReservationId));
    }

    return params;
}

/**
 * Pre-fetch ketersediaan di latar belakang (mis. saat hover tanggal pada TimeGrid)
 * agar perpindahan tanggal terasa instan tanpa blocking main thread.
 */
export function prefetchAvailability({
    resourceType,
    resourceId,
    date,
    participants = 1,
    slotCount = 1,
    ignoreReservationId = null,
}) {
    if (!resourceType || !resourceId || !date) {
        return;
    }

    const key = buildKey({
        resourceType,
        resourceId,
        date,
        participants,
        slotCount,
        ignoreReservationId,
    });

    if (getCachedEntry(key) || inflightPrefetches.has(key)) {
        return;
    }

    const params = buildQueryParams({
        resourceType,
        resourceId,
        date,
        participants,
        slotCount,
        ignoreReservationId,
    });

    const promise = fetch(`/availability?${params.toString()}`, {
        headers: { Accept: 'application/json' },
    })
        .then((response) => (response.ok ? response.json() : null))
        .then((data) => {
            if (data) {
                setCachedEntry(key, data);
            }
        })
        .catch(() => {
            // Prefetch bersifat best-effort; abaikan kegagalan jaringan.
        })
        .finally(() => {
            inflightPrefetches.delete(key);
        });

    inflightPrefetches.set(key, promise);
}

function matchesInitial(
    initialData,
    { resourceType, resourceId, date, participants, slotCount },
) {
    if (!initialData) {
        return false;
    }

    return (
        initialData.resource_type === resourceType &&
        Number(initialData.resource_id) === Number(resourceId) &&
        initialData.service_date === date &&
        Number(initialData.participants ?? -1) === Number(participants ?? 1) &&
        Number(initialData.slot_count ?? -1) === Number(slotCount ?? 1)
    );
}

/**
 * Ambil ketersediaan untuk satu resource dan tanggal.
 *
 * Menyimpan cache berbatas (LRU + TTL 60 detik) per kombinasi resource/tanggal/peserta,
 * membatalkan request lama saat berubah atau unmount, mendukung `initialData` dari SSR,
 * serta menyediakan state loading, error, dan retry/refresh.
 */
export default function useAvailability({
    resourceType,
    resourceId,
    date,
    participants = 1,
    slotCount = 1,
    ignoreReservationId = null,
    initialData = null,
}) {
    const key = buildKey({
        resourceType,
        resourceId,
        date,
        participants,
        slotCount,
        ignoreReservationId,
    });
    const hasInitial = matchesInitial(initialData, {
        resourceType,
        resourceId,
        date,
        participants,
        slotCount,
    });

    const initialCached = getCachedEntry(key);
    if (hasInitial && !initialCached) {
        setCachedEntry(key, initialData);
    }

    const [state, setState] = useState(() => ({
        data: initialCached ?? (hasInitial ? initialData : null),
        loading: false,
        error: null,
    }));
    const [nonce, setNonce] = useState(0);
    const abortRef = useRef(null);

    useEffect(() => {
        if (!resourceType || !resourceId || !date) {
            return undefined;
        }

        const cached = getCachedEntry(key);

        if (cached) {
            setState({ data: cached, loading: false, error: null });

            return undefined;
        }

        if (abortRef.current) {
            abortRef.current.abort();
        }

        const controller = new AbortController();
        abortRef.current = controller;

        setState((previous) => ({
            data: previous.data,
            loading: true,
            error: null,
        }));

        const params = buildQueryParams({
            resourceType,
            resourceId,
            date,
            participants,
            slotCount,
            ignoreReservationId,
        });

        fetch(`/availability?${params.toString()}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
            .then(async (response) => {
                if (!response.ok) {
                    const payload = await response.json().catch(() => ({}));
                    throw new Error(
                        payload.message ?? 'Gagal memuat ketersediaan.',
                    );
                }

                return response.json();
            })
            .then((data) => {
                setCachedEntry(key, data);
                setState({ data, loading: false, error: null });
            })
            .catch((error) => {
                if (error.name === 'AbortError') {
                    return;
                }

                setState((previous) => ({
                    data: previous.data,
                    loading: false,
                    error: error.message,
                }));
            });

        return () => controller.abort();
    }, [
        key,
        nonce,
        resourceType,
        resourceId,
        date,
        participants,
        slotCount,
        ignoreReservationId,
    ]);

    const retry = useCallback(() => {
        cache.delete(key);
        setNonce((value) => value + 1);
    }, [key]);

    return { ...state, retry, refresh: retry };
}
