<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;

class FacilityPolicy
{
    /**
     * Katalog fasilitas dapat dilihat siapa saja.
     */
    public function viewAny(?User $user = null): bool
    {
        return true;
    }

    /**
     * Detail fasilitas dapat dilihat siapa saja.
     */
    public function view(?User $user = null, mixed $facility = null): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('facility.manage');
    }

    public function update(User $user, mixed $facility = null): bool
    {
        return $user->can('facility.manage');
    }

    public function delete(User $user, mixed $facility = null): bool
    {
        return $user->can('facility.manage');
    }

    /**
     * Manager hanya boleh mengelola kalender fasilitas yang ditugaskan
     * kepadanya (pivot `facility_user`, F07). Admin boleh semuanya.
     */
    public function manageCalendar(User $user, mixed $facility = null): bool
    {
        return $facility instanceof Facility
            ? $facility->isManageableBy($user)
            : $user->hasRole('Admin');
    }
}
