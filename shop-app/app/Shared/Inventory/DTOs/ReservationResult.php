<?php

declare(strict_types=1);

namespace App\Shared\Inventory\DTOs;

final class ReservationResult
{
    public function __construct(
        public readonly string $reservationId,
        public readonly string $status,
        public readonly int $expiresAtEpoch,
    ) {
    }
}
