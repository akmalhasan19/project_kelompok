import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';

const STORAGE_KEY = 'campusspace_editorial_theme';

function readStoredTheme() {
    if (typeof window === 'undefined') {
        return false;
    }

    try {
        return window.localStorage.getItem(STORAGE_KEY) === 'dark';
    } catch {
        return false;
    }
}

export default function useEditorialTheme() {
    const { auth, preferences } = usePage().props;
    const hasAccount = Boolean(auth?.user);

    // Pengguna login: server menang. Tamu: fallback ke localStorage.
    const [isDark, setIsDark] = useState(() => {
        if (hasAccount) {
            return preferences?.theme === 'dark';
        }

        return readStoredTheme();
    });

    useEffect(() => {
        try {
            window.localStorage.setItem(
                STORAGE_KEY,
                isDark ? 'dark' : 'light',
            );
        } catch {
            // Abaikan bila localStorage tidak tersedia (mode privat)
        }
    }, [isDark]);

    const toggleTheme = useCallback(() => {
        const next = !isDark;
        setIsDark(next);

        if (hasAccount) {
            router.post(
                route('preferences.theme'),
                { theme: next ? 'dark' : 'light' },
                { preserveState: true, preserveScroll: true, only: [] },
            );
        }
    }, [hasAccount, isDark]);

    return { isDark, setIsDark, toggleTheme };
}
