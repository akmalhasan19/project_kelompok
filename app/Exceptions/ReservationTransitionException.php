<?php

namespace App\Exceptions;

use App\Enums\ReservationStatus;
use RuntimeException;

/**
 * Transisi status reservasi yang tidak sah.
 */
class ReservationTransitionException extends RuntimeException
{
    public function __construct(
        public readonly ReservationStatus $from,
        public readonly ReservationStatus $to,
    ) {
        parent::__construct(sprintf(
            'Status reservasi tidak dapat berubah dari %s menjadi %s.',
            $from->value,
            $to->value,
        ));
    }
}
