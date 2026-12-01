<?php

namespace App\Policies;

use App\Models\User;

/**
 * Policy otorisasi untuk akses dashboard metrik global, laporan, dan export CSV.
 */
class ReportPolicy
{
    /**
     * Hanya Admin dengan izin `report.view` yang dapat mengakses laporan global.
     */
    public function viewGlobal(User $user): bool
    {
        return $user->hasRole('Admin') && $user->can('report.view');
    }

    /**
     * Admin atau Manager dengan izin `report.view` dapat mengakses laporan fasilitas.
     */
    public function viewFacility(User $user): bool
    {
        return $user->can('report.view') && ($user->hasRole('Admin') || $user->hasRole('Manager'));
    }
}
