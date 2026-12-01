<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCanteenTableRequest;
use App\Http\Requests\UpdateCanteenTableRequest;
use App\Models\Canteen;
use App\Models\CanteenTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CanteenTableController extends Controller
{
    /**
     * Tambahkan meja baru pada kantin.
     */
    public function store(StoreCanteenTableRequest $request, Canteen $canteen): RedirectResponse
    {
        Gate::authorize('manage-system');

        DB::transaction(function () use ($request, $canteen): void {
            $canteen->tables()->create([
                ...$request->validated(),
                'is_active' => $request->boolean('is_active', true),
            ]);
        });

        return back()->with('success', 'Meja berhasil ditambahkan.');
    }

    /**
     * Perbarui meja kantin.
     */
    public function update(
        UpdateCanteenTableRequest $request,
        Canteen $canteen,
        CanteenTable $table,
    ): RedirectResponse {
        Gate::authorize('manage-system');

        $this->ensureOwned($canteen, $table);

        DB::transaction(function () use ($request, $table): void {
            $table->fill($request->validated());
            $table->save();
        });

        return back()->with('success', 'Meja berhasil diperbarui.');
    }

    /**
     * Arsipkan meja agar tidak dapat dipesan lagi.
     */
    public function archive(Canteen $canteen, CanteenTable $table): RedirectResponse
    {
        Gate::authorize('manage-system');

        $this->ensureOwned($canteen, $table);

        $table->forceFill(['is_active' => false])->save();

        return back()->with('success', 'Meja diarsipkan dan tidak dapat dipesan lagi.');
    }

    /**
     * Hapus meja. Meja aktif atau yang masih dipakai reservasi harus diarsipkan.
     */
    public function destroy(Canteen $canteen, CanteenTable $table): RedirectResponse
    {
        Gate::authorize('manage-system');

        $this->ensureOwned($canteen, $table);

        if ($table->is_active) {
            return back()->with('error', 'Meja aktif tidak dapat dihapus. Arsipkan meja terlebih dahulu.');
        }

        if ($table->hasActiveReservations()) {
            return back()->with('error', 'Meja masih dipakai reservasi aktif dan tidak dapat dihapus.');
        }

        $table->delete();

        return back()->with('success', 'Meja dihapus.');
    }

    /**
     * Pastikan meja memang milik kantin pada route.
     */
    private function ensureOwned(Canteen $canteen, CanteenTable $table): void
    {
        abort_unless($table->canteen_id === $canteen->id, 404);
    }
}
