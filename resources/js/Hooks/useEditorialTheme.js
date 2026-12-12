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
    const [isDark, setIsDark] = useState(readStoredTheme);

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
        setIsDark((prev) => !prev);
    }, []);

    return { isDark, setIsDark, toggleTheme };
}
