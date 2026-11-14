<?php

namespace App\Service\Reservation;

use App\Entity\Formula;
use App\Entity\Reservation;
use App\Entity\User;
use App\Service\Availability\AvailabilityService;
use App\Exception\SlotUnavailableException;

final class ReservationService
{
    
    public function __construct(
        private readonly AvailabilityService $availabilityService,
    ) {
    }

    public function create(
        User $customer,
        Formula $formula,
        \DateTimeImmutable $startAt,
        int $participants,
        string $paymentMethod,
    ): Reservation {
        if (!$formula->isActive()) {
            throw new \DomainException('Cette formule est inactive.');
        }

        if (!$formula->getActivity()?->isActive()) {
            throw new \DomainException('Cette activité est inactive.');
        }

        if ($participants < 1 || $participants > 5) {
            throw new \DomainException(
                'Le nombre de participants doit être compris entre 1 et 5.'
            );
        }

        if (!in_array($paymentMethod, ['ONLINE', 'ONSITE'], true)) {
            throw new \DomainException(
                'Mode de paiement invalide.'
            );
        }

        if (
        (int) $startAt->format('i') % 30 !== 0
        || (int) $startAt->format('s') !== 0
    ) {
        throw new SlotUnavailableException(
            'Le départ doit correspondre à un créneau de 30 minutes.'
        );
    }

        $durationMinutes = $formula->getDurationMinutes();

        $endAt = $startAt->modify(
            sprintf('+%d minutes', $durationMinutes)
        );

        if (!$this->availabilityService->isAvailable($startAt, $endAt)) {
            throw new SlotUnavailableException(
                'Ce créneau n’est pas disponible.'
            );
        }

        $reservation = new Reservation();

        $reservation->setCustomer($customer);
        $reservation->setFormula($formula);
        $reservation->setStartAt($startAt);
        $reservation->setEndAt($endAt);
        $reservation->setParticipants($participants);
        $reservation->setPaymentMethod($paymentMethod);
        $reservation->setTotalPriceCents($formula->getPriceCents());
        $reservation->setStatus('PENDING');
        $reservation->setCreatedAt(new \DateTimeImmutable());

        return $reservation;
    }
}