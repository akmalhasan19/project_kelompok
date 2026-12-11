import { useEffect, useRef } from 'react';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

/**
 * Fokus otomatis ke field error pertama ketika objek `errors` berubah.
 */
export function useFocusFirstError(errors = {}, containerRef = null) {
    const previousKeyRef = useRef('');

    useEffect(() => {
        const errorKeys = Object.keys(errors ?? {}).filter(
            (key) => Boolean(errors[key]),
        );
        const signature = errorKeys.join('|');

        if (errorKeys.length === 0 || signature === previousKeyRef.current) {
            if (errorKeys.length === 0) {
                previousKeyRef.current = '';
            }
            return;
        }

        previousKeyRef.current = signature;
        const root = containerRef?.current ?? document;
        const firstKey = errorKeys[0];

        const target =
            root.querySelector('[aria-invalid="true"]') ??
            root.querySelector(`[name="${firstKey}"]`) ??
            root.querySelector(`#${firstKey}`);

        if (target && typeof target.focus === 'function') {
            target.focus({ preventScroll: false });
        }
    }, [errors, containerRef]);
}

/**
 * Focus trap untuk modal/drawer: mengunci Tab/Shift+Tab di dalam kontainer,
 * menutup dengan tombol ESC, mengunci scroll body, dan mengembalikan fokus ke
 * elemen pemicu saat ditutup.
 */
export function useFocusTrap(
    isOpen,
    containerRef,
    { onClose, lockScroll = true } = {},
) {
    const previouslyFocusedRef = useRef(null);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    }, [onClose]);

    useEffect(() => {
        if (!isOpen) {
            return undefined;
        }

        previouslyFocusedRef.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;

        const previousOverflow = document.body.style.overflow;
        if (lockScroll) {
            document.body.style.overflow = 'hidden';
        }

        const container = containerRef.current;
        if (container) {
            const focusables = container.querySelectorAll(FOCUSABLE_SELECTOR);
            if (focusables.length > 0) {
                focusables[0].focus();
            } else {
                container.focus();
            }
        }

        function handleKeyDown(event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                if (typeof onCloseRef.current === 'function') {
                    onCloseRef.current();
                }
                return;
            }

            if (event.key !== 'Tab' || !containerRef.current) {
                return;
            }

            const focusables = Array.from(
                containerRef.current.querySelectorAll(FOCUSABLE_SELECTOR),
            );

            if (focusables.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }

        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('keydown', handleKeyDown);
            if (lockScroll) {
                document.body.style.overflow = previousOverflow;
            }
            if (
                previouslyFocusedRef.current &&
                typeof previouslyFocusedRef.current.focus === 'function'
            ) {
                previouslyFocusedRef.current.focus();
            }
        };
    }, [isOpen, containerRef, lockScroll]);
}
