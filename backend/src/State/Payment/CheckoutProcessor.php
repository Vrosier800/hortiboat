<?php

namespace App\State\Payment;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\Payment\CheckoutOutput;
use App\Entity\User;
use App\Repository\PaymentRepository;
use App\Service\Payment\Gateway\PaymentGatewayInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<mixed, CheckoutOutput>
 */
final class CheckoutProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly PaymentRepository $paymentRepository,
        private readonly PaymentGatewayInterface $paymentGateway,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): CheckoutOutput {
        $customer = $this->security->getUser();

        if (!$customer instanceof User) {
            throw new AccessDeniedHttpException(
                'Utilisateur non authentifié.'
            );
        }

        $paymentId = $uriVariables['id'] ?? null;

        if (!$paymentId) {
            throw new NotFoundHttpException(
                'Paiement non trouvé.'
            );
        }

        $payment = $this->paymentRepository->find($paymentId);

        if (!$payment) {
            throw new NotFoundHttpException(
                'Paiement non trouvé.'
            );
        }

        $reservation = $payment->getReservation();

        if ($reservation->getCustomer()->getId() !== $customer->getId()) {
            throw new AccessDeniedHttpException(
                'Vous ne pouvez pas accéder à ce paiement.'
            );
        }

        if ($payment->getMethod() !== 'ONLINE') {
            throw new ConflictHttpException(
                'Cette réservation doit être payée sur place.'
            );
        }

        if ($payment->getStatus() !== 'PENDING') {
            throw new ConflictHttpException(
                'Ce paiement ne peut plus être démarré.'
            );
        }

        if ($reservation->getStatus() === 'CANCELLED') {
            throw new ConflictHttpException(
                'Cette réservation est annulée.'
            );
        }

        $checkoutUrl = $this->paymentGateway->createCheckout($payment);

        $this->entityManager->flush();

        $output = new CheckoutOutput();
        $output->paymentId = $payment->getId();
        $output->checkoutUrl = $checkoutUrl;

        return $output;
    }
}