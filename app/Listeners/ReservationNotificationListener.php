<?php

namespace App\Listeners;

use App\Events\BlackoutImpactDetected;
use App\Events\ReservationApproved;
use App\Events\ReservationCancelled;
use App\Events\ReservationCheckedIn;
use App\Events\ReservationCreated;
use App\Events\ReservationRejected;
use App\Services\Notifications\NotificationService;
use Illuminate\Events\Dispatcher;

/**
 * Menghubungkan domain event reservasi ke NotificationService (in-app + email antrean).
 */
class ReservationNotificationListener
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function handleCreated(ReservationCreated $event): void
    {
        $this->notifications->notifyReservationCreated($event->reservation);
    }

    public function handleApproved(ReservationApproved $event): void
    {
        $this->notifications->notifyReservationApproved($event->reservation, $event->notes);
    }

    public function handleRejected(ReservationRejected $event): void
    {
        $this->notifications->notifyReservationRejected($event->reservation, $event->reason);
    }

    public function handleCancelled(ReservationCancelled $event): void
    {
        $this->notifications->notifyReservationCancelled($event->reservation, $event->reason);
    }

    public function handleCheckedIn(ReservationCheckedIn $event): void
    {
        $this->notifications->notifyReservationCheckedIn($event->reservation);
    }

    public function handleBlackoutImpact(BlackoutImpactDetected $event): void
    {
        $this->notifications->notifyBlackoutImpact($event->blackout, $event->affectedReservations);
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            ReservationCreated::class => 'handleCreated',
            ReservationApproved::class => 'handleApproved',
            ReservationRejected::class => 'handleRejected',
            ReservationCancelled::class => 'handleCancelled',
            ReservationCheckedIn::class => 'handleCheckedIn',
            BlackoutImpactDetected::class => 'handleBlackoutImpact',
        ];
    }
}
