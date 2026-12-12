import InputError from '@/Components/InputError';
import { useId, useRef, useState } from 'react';

const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

function formatFileSize(bytes) {
    const size = Number(bytes) || 0;

    if (size < 1024) {
        return `${size} B`;
    }

    const value = size < 1024 * 1024 ? size / 1024 : size / (1024 * 1024);
    const unit = size < 1024 * 1024 ? 'KB' : 'MB';
    const label = value.toFixed(1).replace(/\.0$/, '');

    return `${label} ${unit}`;
}

function fileExtension(name) {
    const parts = String(name || '').split('.');

    return parts.length > 1 ? parts.pop().toLowerCase() : '';
}

export default function AttachmentUploadField({
    file = null,
    existingAttachment = null,
    removeExisting = false,
    required = false,
    error = null,
    maxSizeMb = 5,
    onChangeFile,
    onToggleRemoveExisting,
    disabled = false,
}) {
    const inputId = useId();
    const fileInputRef = useRef(null);
    const [clientError, setClientError] = useState(null);
    const maxBytes = maxSizeMb * 1024 * 1024;
    const hasExisting = Boolean(existingAttachment);
    const showExistingCard = hasExisting && !removeExisting;

    const openPicker = () => {
        if (!disabled) {
            fileInputRef.current?.click();
        }
    };

    const handleFileChange = (event) => {
        const selected = event.target.files?.[0] ?? null;

        setClientError(null);

        if (!selected) {
            return;
        }

        if (!ALLOWED_EXTENSIONS.includes(fileExtension(selected.name))) {
            setClientError('Format berkas harus PDF, JPG, atau PNG.');
            event.target.value = '';
            return;
        }

        if (selected.size > maxBytes) {
            setClientError(`Ukuran berkas maksimal ${maxSizeMb} MB.`);
            event.target.value = '';
            return;
        }

        onChangeFile?.(selected);
    };

    const clearSelectedFile = () => {
        setClientError(null);
        onChangeFile?.(null);

        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    };

    return (
        <div>
            <span className="flex flex-wrap items-center gap-1.5 text-xs font-bold text-[#0F172A]">
                <svg
                    aria-hidden="true"
                    className="h-3.5 w-3.5 text-[#475569]"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
                    <rect x="8" y="2" width="8" height="4" rx="1" />
                </svg>
                <span>Dokumen Pendukung (Surat Pengantar/Proposal)</span>
                {required ? (
                    <span className="rounded-full bg-[#FEF3C7] px-2 py-0.5 text-[10px] font-bold text-[#B45309]">
                        Wajib
                    </span>
                ) : (
                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-[#475569]">
                        Opsional
                    </span>
                )}
            </span>
            <p className="mt-1 text-[11px] font-medium text-[#64748B]">
                PDF, JPG, PNG · Maks. {maxSizeMb} MB
            </p>

            <input
                ref={fileInputRef}
                id={inputId}
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                aria-label="Dokumen pendukung (surat pengantar/proposal)"
                onChange={handleFileChange}
                className="hidden"
            />

            {file ? (
                <div className="mt-2 flex items-center justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5">
                    <div className="min-w-0">
                        <p
                            className="truncate text-sm font-semibold text-[#0F172A]"
                            title={file.name}
                        >
                            {file.name}
                        </p>
                        <p className="mt-0.5 text-[11px] font-medium text-[#64748B]">
                            {formatFileSize(file.size)}
                            {showExistingCard
                                ? ' · Berkas lama akan digantikan'
                                : ''}
                        </p>
                    </div>
                    <div className="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            onClick={openPicker}
                            disabled={disabled}
                            className="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Ganti
                        </button>
                        <button
                            type="button"
                            onClick={clearSelectedFile}
                            disabled={disabled}
                            className="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#B91C1C] transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Hapus pilihan
                        </button>
                    </div>
                </div>
            ) : (
                <button
                    type="button"
                    onClick={openPicker}
                    disabled={disabled}
                    className="mt-2 inline-flex items-center gap-2 rounded-xl border border-dashed border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm font-semibold text-[#1D4ED8] transition hover:border-[#1D4ED8] hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50"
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
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="17 8 12 3 7 8" />
                        <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    Pilih berkas
                </button>
            )}

            {showExistingCard && (
                <div className="mt-2 flex items-center justify-between gap-3 rounded-xl border border-[#E2E8F0] bg-white px-3.5 py-2.5">
                    <div className="min-w-0">
                        <p
                            className="truncate text-sm font-semibold text-[#0F172A]"
                            title={existingAttachment.name}
                        >
                            {existingAttachment.name}
                        </p>
                        <p className="mt-0.5 text-[11px] font-medium text-[#64748B]">
                            Lampiran saat ini
                            {existingAttachment.size_label
                                ? ` · ${existingAttachment.size_label}`
                                : ''}
                        </p>
                    </div>
                    <div className="flex shrink-0 items-center gap-2">
                        {existingAttachment.preview_url && (
                            <a
                                href={existingAttachment.preview_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-50"
                            >
                                Lihat
                            </a>
                        )}
                        {!required && !file && onToggleRemoveExisting && (
                            <button
                                type="button"
                                onClick={() => onToggleRemoveExisting(true)}
                                disabled={disabled}
                                className="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#B91C1C] transition hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Hapus lampiran
                            </button>
                        )}
                    </div>
                </div>
            )}

            {hasExisting && removeExisting && (
                <div className="mt-2 flex items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50/60 px-3.5 py-2.5">
                    <div className="min-w-0">
                        <p
                            className="truncate text-sm font-semibold text-[#991B1B] line-through"
                            title={existingAttachment.name}
                        >
                            {existingAttachment.name}
                        </p>
                        <p className="mt-0.5 text-[11px] font-medium text-[#B91C1C]">
                            Lampiran akan dihapus
                        </p>
                    </div>
                    {onToggleRemoveExisting && (
                        <button
                            type="button"
                            onClick={() => onToggleRemoveExisting(false)}
                            disabled={disabled}
                            className="shrink-0 rounded-lg border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#1D4ED8] transition hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Urungkan hapus
                        </button>
                    )}
                </div>
            )}

            {required && !file && !showExistingCard && (
                <p className="mt-1.5 text-[11px] font-semibold text-[#B45309]">
                    Lampiran wajib diunggah untuk ruangan ini.
                </p>
            )}

            <InputError message={clientError ?? error} className="mt-1" />
        </div>
    );
}
