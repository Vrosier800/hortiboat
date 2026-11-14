<?php

namespace App\State\Reservation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Dto\Reservation\ReservationOutput;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\ReservationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @implements ProviderInterface<ReservationOutput[]>
 */
final class MyReservationsProvider implements ProviderInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): array {
        $customer = $this->security->getUser();

        if (!$customer instanceof User) {
            throw new AccessDeniedHttpException(
                'Utilisateur non authentifié.'
            );
        }

        $reservations = $this->reservationRepository->findBy(
            ['customer' => $customer],
            ['startAt' => 'DESC']
        );

        return array_map(
            fn (Reservation $reservation) => $this->toOutput($reservation),
            $reservations
        );
    }

    private function toOutput(Reservation $reservation): ReservationOutput
    {
        $output = new ReservationOutput();

        $output->id = $reservation->getId();
        $output->customerId = $reservation->getCustomer()->getId();
        $output->customerFirstName = $reservation->getCustomer()->getFirstName();
        $output->customerLastName = $reservation->getCustomer()->getLastName();

        $output->formulaId = $reservation->getFormula()->getId();
        $output->formulaName = $reservation->getFormula()->getName();
        $output->activityName = $reservation->getFormula()->getActivity()->getName();

        $output->startAt = $reservation->getStartAt();
        $output->endAt = $reservation->getEndAt();
        $output->participants = $reservation->getParticipants();
        $output->status = $reservation->getStatus();
        $output->paymentMethod = $reservation->getPaymentMethod();
        $output->totalPriceCents = $reservation->getTotalPriceCents();
        $output->createdAt = $reservation->getCreatedAt();
        $output->updatedAt = $reservation->getUpdatedAt();
        $output->cancelledAt = $reservation->getCancelledAt();

        return $output;
    }
}