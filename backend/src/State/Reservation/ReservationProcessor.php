<?php

namespace App\State\Reservation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\Reservation\CreateReservationInput;
use App\Dto\Reservation\ReservationOutput;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\FormulaRepository;
use App\Service\Reservation\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Service\Reservation\ReservationLockService;
use App\Service\Payment\PaymentService;

/**
 * @implements ProcessorInterface<CreateReservationInput, ReservationOutput>
 */
final class ReservationProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly FormulaRepository $formulaRepository,
        private readonly ReservationService $reservationService,
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationLockService $reservationLockService,
        private readonly PaymentService $paymentService,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): ReservationOutput {
        if (!$data instanceof CreateReservationInput) {
            throw new \LogicException('CreateReservationInput attendu.');
        }

        $customer = $this->security->getUser();

        if (!$customer instanceof User) {
            throw new AccessDeniedHttpException(
                'Utilisateur non authentifié.'
            );
        }

        $formula = $this->formulaRepository->find($data->formulaId);

        if (!$formula) {
            throw new NotFoundHttpException('Formule non trouvée.');
        }

        $reservation = $this->reservationLockService->execute(
            function () use ($customer, $formula, $data): Reservation {
                $reservation = $this->reservationService->create(
                    customer: $customer,
                    formula: $formula,
                    startAt: $data->startAt,
                    participants: $data->participants,
                    paymentMethod: $data->paymentMethod,
                );

                $this->entityManager->persist($reservation);
                
                $payment = $this->paymentService->createForReservation($reservation);

                $this->entityManager->persist($payment);
                $this->entityManager->flush();

                return $reservation;
            }
        );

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