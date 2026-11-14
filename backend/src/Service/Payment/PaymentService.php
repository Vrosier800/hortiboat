<?php

namespace App\Service\Payment;

use App\Entity\Payment;
use App\Entity\Reservation;
use App\Service\Payment\Gateway\PaymentGatewayInterface;

final class PaymentService
{

    public function __construct(
    private readonly PaymentGatewayInterface $paymentGateway,
    ) {
    }

    public function createForReservation(Reservation $reservation): Payment
    {
        $payment = new Payment();

        $payment->setReservation($reservation);
        $payment->setMethod($reservation->getPaymentMethod());
        $payment->setStatus('PENDING');
        $payment->setAmountCents($reservation->getTotalPriceCents());
        $payment->setCreatedAt(new \DateTimeImmutable());

        return $payment;
    }

    public function refund(Payment $payment): void
    {
        if ($payment->getStatus() !== 'PAID') {
            throw new \DomainException(
                'Ce paiement ne peut pas être remboursé.'
            );
        }

        $this->paymentGateway->refund($payment);

        $payment->setStatus('REFUNDED');
        $payment->setRefundedAt(new \DateTimeImmutable());
    }
}