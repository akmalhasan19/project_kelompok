import InputError from '@/Components/InputError';
import { router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_SIZE = 2 * 1024 * 1024;

export default function FacilityImageManager({ facilityId, images }) {
    const fileInput = useRef(null);
    const [preview, setPreview] = useState(null);
    const [clientError, setClientError] = useState(null);

    useEffect(() => {
        return () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        };
    }, [preview]);

    const { data, setData, post, processing, errors, reset } = useForm({
        image: null,
        alt_text: '',
        is_cover: false,
    });

    const handleFile = (event) => {
        const file = event.target.files?.[0] ?? null;

        setClientError(null);

        if (!file) {
            setData('image', null);
            setPreview(null);
            return;
        }

        if (!ALLOWED_TYPES.includes(file.type)) {
            setClientError('Gunakan gambar JPEG, PNG, atau WebP.');
            setData('image', null);
            setPreview(null);
            return;
        }

        if (file.size > MAX_SIZE) {
            setClientError('Ukuran gambar maksimal 2 MB.');
            setData('image', null);
            setPreview(null);
            return;
        }

        setData('image', file);
        setPreview(URL.createObjectURL(file));
    };

    const submit = (event) => {
        event.preventDefault();

        post(route('admin.facilities.images.store', facilityId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setPreview(null);
                setClientError(null);

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
        });
    };

    const move = (index, direction) => {
        const target = index + direction;

        if (target < 0 || target >= images.length) {
            return;
        }

        const ids = images.map((image) => image.id);
        [ids[index], ids[target]] = [ids[target], ids[index]];

        router.patch(
            route('admin.facilities.images.order', facilityId),
            { ids },
            { preserveScroll: true },
        );
    };

    return (
        <section className="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm">
            <h2 className="text-base font-bold text-[#0F172A]">Gambar fasilitas</h2>
            <p className="mt-1 text-sm text-[#475569]">
                JPEG/PNG/WebP maksimal 2 MB, minimal 400x300 piksel. Gambar
                pertama otomatis menjadi cover.
            </p>

            <form onSubmit={submit} className="mt-4 space-y-3">
                <div>
                    <label
                        htmlFor="facility-image"
                        className="block text-sm font-medium text-[#0F172A]"
                    >
                        Berkas gambar
                    </label>
                    <input
                        id="facility-image"
                        ref={fileInput}
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        onChange={handleFile}
                        className="mt-1 block w-full text-sm text-[#475569] file:mr-3 file:rounded-lg file:border-0 file:bg-[#1D4ED8] file:px-3 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-[#1E40AF]"
                    />
                    <InputError message={clientError ?? errors.image} className="mt-1" />
                </div>

                {preview && (
                    <img
                        src={preview}
                        alt="Pratinjau gambar"
                        className="h-32 w-full rounded-lg object-cover"
                    />
                )}

                <div className="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label
                            htmlFor="image-alt"
                            className="block text-sm font-medium text-[#0F172A]"
                        >
                            Teks alternatif
                        </label>
                        <input
                            id="image-alt"
                            type="text"
                            value={data.alt_text}
                            onChange={(event) => setData('alt_text', event.target.value)}
                            maxLength={255}
                            className="mt-1 block w-full rounded-lg border border-[#E2E8F0] px-3 py-2 text-sm focus:border-[#1D4ED8] focus:outline-none"
                        />
                        <InputError message={errors.alt_text} className="mt-1" />
                    </div>

                    <label className="flex items-center gap-2 self-end text-sm text-[#0F172A]">
                        <input
                            type="checkbox"
                            checked={data.is_cover}
                            onChange={(event) => setData('is_cover', event.target.checked)}
                            className="rounded border-[#E2E8F0] text-[#1D4ED8]"
                        />
                        Jadikan cover
                    </label>
                </div>

                <button
                    type="submit"
                    disabled={processing || !data.image}
                    className="rounded-lg bg-[#1D4ED8] px-4 py-2 text-sm font-medium text-white transition hover:bg-[#1E40AF] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {processing ? 'Mengunggah…' : 'Unggah gambar'}
                </button>
            </form>

            {images.length === 0 ? (
                <p className="mt-4 rounded-lg border border-dashed border-[#E2E8F0] p-4 text-sm text-[#475569]">
                    Belum ada gambar untuk fasilitas ini.
                </p>
            ) : (
                <ul className="mt-5 grid gap-4 sm:grid-cols-2">
                    {images.map((image, index) => (
                        <ImageCard
                            key={image.id}
                            facilityId={facilityId}
                            image={image}
                            index={index}
                            total={images.length}
                            onMove={move}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}

function ImageCard({ facilityId, image, index, total, onMove }) {
    const [altText, setAltText] = useState(image.alt_text ?? '');
    const [savingAlt, setSavingAlt] = useState(false);

    const saveAlt = () => {
        setSavingAlt(true);
        router.patch(
            route('admin.facilities.images.update', {
                facility: facilityId,
                image: image.id,
            }),
            { alt_text: altText },
            { preserveScroll: true, onFinish: () => setSavingAlt(false) },
        );
    };

    const remove = () => {
        if (!window.confirm('Hapus gambar ini?')) {
            return;
        }

        router.delete(
            route('admin.facilities.images.destroy', {
                facility: facilityId,
                image: image.id,
            }),
            { preserveScroll: true },
        );
    };

    const makeCover = () => {
        router.patch(
            route('admin.facilities.images.cover', {
                facility: facilityId,
                image: image.id,
            }),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <li className="overflow-hidden rounded-xl border border-[#E2E8F0]">
            <div className="relative">
                <img
                    src={image.url}
                    alt={image.alt_text ?? 'Gambar fasilitas'}
                    loading="lazy"
                    decoding="async"
                    className="h-36 w-full object-cover"
                />
                {image.is_cover && (
                    <span className="absolute left-2 top-2 rounded-full bg-[#1D4ED8] px-2 py-0.5 text-xs font-semibold text-white">
                        Cover
                    </span>
                )}
            </div>

            <div className="space-y-2 p-3">
                <input
                    type="text"
                    value={altText}
                    onChange={(event) => setAltText(event.target.value)}
                    maxLength={255}
                    aria-label={`Teks alternatif gambar ${index + 1}`}
                    className="block w-full rounded-lg border border-[#E2E8F0] px-2.5 py-1.5 text-sm focus:border-[#1D4ED8] focus:outline-none"
                />

                <div className="flex flex-wrap items-center gap-2 text-xs">
                    <button
                        type="button"
                        onClick={saveAlt}
                        disabled={savingAlt}
                        className="rounded-md border border-[#E2E8F0] px-2 py-1 font-medium text-[#0F172A] hover:bg-slate-50 disabled:opacity-60"
                    >
                        Simpan teks
                    </button>
                    {!image.is_cover && (
                        <button
                            type="button"
                            onClick={makeCover}
                            className="rounded-md border border-[#1D4ED8] px-2 py-1 font-medium text-[#1D4ED8] hover:bg-blue-50"
                        >
                            Jadikan cover
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => onMove(index, -1)}
                        disabled={index === 0}
                        aria-label="Naikkan urutan gambar"
                        className="rounded-md border border-[#E2E8F0] px-2 py-1 font-medium text-[#475569] hover:bg-slate-50 disabled:opacity-40"
                    >
                        ↑
                    </button>
                    <button
                        type="button"
                        onClick={() => onMove(index, 1)}
                        disabled={index === total - 1}
                        aria-label="Turunkan urutan gambar"
                        className="rounded-md border border-[#E2E8F0] px-2 py-1 font-medium text-[#475569] hover:bg-slate-50 disabled:opacity-40"
                    >
                        ↓
                    </button>
                    <button
                        type="button"
                        onClick={remove}
                        className="ml-auto rounded-md border border-red-200 px-2 py-1 font-medium text-[#B91C1C] hover:bg-red-50"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        </li>
    );
}
