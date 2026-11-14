<?php

namespace App\Dto\Reservation;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\Reservation\ReservationProcessor;
use ApiPlatform\Metadata\GetCollection;
use App\State\Reservation\MyReservationsProvider;
use App\State\Reservation\CancelReservationProcessor;

#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/reservations',
            input: CreateReservationInput::class,
            processor: ReservationProcessor::class,
        ),
        new Post(
            uriTemplate: '/reservations/{id}/cancel',
            input: false,
            read: false,
            status: 200,
            processor: CancelReservationProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/me/reservations',
            provider: MyReservationsProvider::class,
        ),
    ]
)]
final class ReservationOutput {

    public int $id;

    public int $customerId;

    public string $customerFirstName;

    public string $customerLastName;

    public int $formulaId;

    public string $formulaName;

    public string $activityName;

    public \DateTimeImmutable $startAt;

    public \DateTimeImmutable $endAt;

    public int $participants;

    public string $status;

    public string $paymentMethod;

    public int $totalPriceCents;

    public \DateTimeImmutable $createdAt;

    public ?\DateTimeImmutable $updatedAt = null;

    public ?\DateTimeImmutable $cancelledAt = null;
}