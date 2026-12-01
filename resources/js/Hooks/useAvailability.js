import { useCallback, useEffect, useRef, useState } from 'react';

const cache = new Map();

function buildKey({ resourceType, resourceId, date, participants }) {
    return [resourceType, resourceId, date, participants ?? 1].join(':');
}

function matchesInitial(initialData, { resourceType, resourceId, date }) {
    if (!initialData) {
        return false;
    }

    return (
        initialData.resource_type === resourceType &&
        Number(initialData.resource_id) === Number(resourceId) &&
        initialData.service_date === date
    );
}

/**
 * Ambil ketersediaan untuk satu resource dan tanggal.
 *
 * Menyimpan cache per kombinasi resource/tanggal/peserta, membatalkan request
 * lama, mendukung `initialData` dari SSR, serta menyediakan state loading,
 * error, dan retry/refresh.
 */
export default function useAvailability({
    resourceType,
    resourceId,
    date,
    participants = 1,
    initialData = null,
}) {
    const key = buildKey({ resourceType, resourceId, date, participants });
    const hasInitial = matchesInitial(initialData, {
        resourceType,
        resourceId,
        date,
    });

    if (hasInitial && !cache.has(key)) {
        cache.set(key, initialData);
    }

    const [state, setState] = useState(() => ({
        data: cache.get(key) ?? (hasInitial ? initialData : null),
        loading: false,
        error: null,
    }));
    const [nonce, setNonce] = useState(0);
    const abortRef = useRef(null);

    useEffect(() => {
        if (!resourceType || !resourceId || !date) {
            return undefined;
        }

        const cached = cache.get(key);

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

        const params = new URLSearchParams({
            resource_type: resourceType,
            resource_id: String(resourceId),
            date,
            participants: String(participants),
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
                cache.set(key, data);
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
    }, [key, nonce, resourceType, resourceId, date, participants]);

    const retry = useCallback(() => {
        cache.delete(key);
        setNonce((value) => value + 1);
    }, [key]);

    return { ...state, retry, refresh: retry };
}
