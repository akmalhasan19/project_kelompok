import { cloneElement, isValidElement } from 'react';

/**
 * Pembungkus input form aksesibel dengan label eksplisit, helper text,
 * error message, serta koneksi `aria-describedby` dan `aria-invalid`.
 */
export default function FormField({
    id,
    label,
    required = false,
    helperText = null,
    error = null,
    className = '',
    children,
}) {
    const helperId = helperText ? `${id}-helper` : null;
    const errorId = error ? `${id}-error` : null;
    const describedBy = [helperId, errorId].filter(Boolean).join(' ') || undefined;

    const enhancedChild = isValidElement(children)
        ? cloneElement(children, {
              id: children.props.id ?? id,
              'aria-invalid': error ? 'true' : undefined,
              'aria-describedby': describedBy ?? children.props['aria-describedby'],
              required: children.props.required ?? required,
          })
        : children;

    return (
        <div className={`min-w-0 ${className}`}>
            {label && (
                <label
                    htmlFor={id}
                    className="block text-sm font-semibold text-[#0F172A]"
                >
                    <span>{label}</span>
                    {required && (
                        <span
                            aria-hidden="true"
                            className="ml-0.5 text-[#B91C1C]"
                        >
                            *
                        </span>
                    )}
                </label>
            )}

            <div className="mt-1.5">{enhancedChild}</div>

            {helperText && (
                <p id={helperId} className="mt-1 text-xs text-[#475569]">
                    {helperText}
                </p>
            )}

            {error && (
                <p
                    id={errorId}
                    role="alert"
                    className="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-[#B91C1C]"
                >
                    <svg
                        aria-hidden="true"
                        className="mt-0.5 h-3.5 w-3.5 shrink-0"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.2"
                    >
                        <circle cx="12" cy="12" r="10" />
                        <path strokeLinecap="round" d="M12 8v4m0 4h.01" />
                    </svg>
                    <span>{error}</span>
                </p>
            )}
        </div>
    );
}
