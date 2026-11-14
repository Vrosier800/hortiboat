<?php

namespace App\Dto\Availability;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\State\Availability\AvailabilityProvider;

#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/availability',
            provider: AvailabilityProvider::class,
        ),
    ],
)]
final class AvailabilityOutput
{
    public string $date;

    public int $formulaId;

    /**
     * @var string[]
     */
    public array $slots = [];
}