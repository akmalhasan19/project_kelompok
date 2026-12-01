<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadFacilityImageRequest;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Services\FacilityImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class FacilityImageController extends Controller
{
    /**
     * Unggah gambar fasilitas.
     */
    public function store(
        UploadFacilityImageRequest $request,
        Facility $facility,
        FacilityImageService $service,
    ): RedirectResponse {
        Gate::authorize('update', $facility);

        $file = $request->file('image');

        abort_unless($file instanceof UploadedFile, 422);

        $altText = $request->validated('alt_text');

        $service->store(
            $facility,
            $file,
            is_string($altText) ? $altText : null,
            $request->boolean('is_cover'),
        );

        return back()->with('success', 'Gambar berhasil diunggah.');
    }

    /**
     * Jadikan gambar sebagai cover.
     */
    public function cover(
        Facility $facility,
        FacilityImage $image,
        FacilityImageService $service,
    ): RedirectResponse {
        Gate::authorize('update', $facility);

        $this->ensureOwned($facility, $image);

        $service->setCover($facility, $image);

        return back()->with('success', 'Cover fasilitas diperbarui.');
    }

    /**
     * Perbarui alt text gambar.
     */
    public function update(
        Request $request,
        Facility $facility,
        FacilityImage $image,
        FacilityImageService $service,
    ): RedirectResponse {
        Gate::authorize('update', $facility);

        $this->ensureOwned($facility, $image);

        $data = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $service->updateAltText($image, isset($data['alt_text']) ? (string) $data['alt_text'] : null);

        return back()->with('success', 'Keterangan gambar diperbarui.');
    }

    /**
     * Atur urutan gambar.
     */
    public function order(
        Request $request,
        Facility $facility,
        FacilityImageService $service,
    ): RedirectResponse {
        Gate::authorize('update', $facility);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:facility_images,id'],
        ]);

        $service->reorder($facility, $data['ids']);

        return back()->with('success', 'Urutan gambar diperbarui.');
    }

    /**
     * Hapus gambar fasilitas.
     */
    public function destroy(
        Facility $facility,
        FacilityImage $image,
        FacilityImageService $service,
    ): RedirectResponse {
        Gate::authorize('update', $facility);

        $this->ensureOwned($facility, $image);

        $service->delete($facility, $image);

        return back()->with('success', 'Gambar dihapus.');
    }

    /**
     * Pastikan gambar memang milik fasilitas pada route.
     */
    private function ensureOwned(Facility $facility, FacilityImage $image): void
    {
        abort_unless($image->facility_id === $facility->id, 404);
    }
}
