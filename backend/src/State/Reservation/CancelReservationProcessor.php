<?php

namespace App\State\Reservation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\Reservation\ReservationOutput;
use App\Repository\PaymentRepository;
use App\Service\Payment\PaymentService;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<mixed, ReservationOutput>
 */
final class CancelReservationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly ReservationRepository $reservationRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly PaymentRepository $paymentRepository,
        private readonly PaymentService $paymentService,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): ReservationOutput {
        $customer = $this->security->getUser();

        if (!$customer instanceof User) {
            throw new AccessDeniedHttpException(
                'Utilisateur non authentifié.'
            );
        }

        $reservationId = $uriVariables['id'] ?? null;

        if (!$reservationId) {
            throw new NotFoundHttpException(
                'Réservation non trouvée.'
            );
        }

        $reservation = $this->reservationRepository->find($reservationId);

        if (!$reservation) {
            throw new NotFoundHttpException(
                'Réservation non trouvée.'
            );
        }

        if (
            $reservation->getCustomer()->getId() !== $customer->getId()
            && !$this->security->isGranted('ROLE_ADMIN')
        ) {
            throw new AccessDeniedHttpException(
                'Vous ne pouvez pas annuler cette réservation.'
            );
        }

        if ($reservation->getStatus() === 'CANCELLED') {
            throw new ConflictHttpException(
                'Cette réservation est déjà annulée.'
            );
        }

        $payment = $this->paymentRepository->findPaidForReservation($reservation);

        if ($payment) {
            $this->paymentService->refund($payment);
        }

        $now = new \DateTimeImmutable();

        $reservation->setStatus('CANCELLED');
        $reservation->setCancelledAt($now);
        $reservation->setUpdatedAt($now);

        $this->entityManager->flush();

        return $this->toOutput($reservation);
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