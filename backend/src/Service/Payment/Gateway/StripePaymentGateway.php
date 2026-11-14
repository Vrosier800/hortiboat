<?php

namespace App\Service\Payment\Gateway;

use App\Entity\Payment;
use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class StripePaymentGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly StripeClient $stripe,
        #[Autowire('%env(FRONTEND_URL)%')]
        private readonly string $frontendUrl,
    ) {
    }

    public function createCheckout(Payment $payment): string
    {
        $reservation = $payment->getReservation();
        $customer = $reservation->getCustomer();
        $formula = $reservation->getFormula();

        $session = $this->stripe->checkout->sessions->create([
            'mode' => 'payment',

            'customer_email' => $customer->getEmail(),

            'client_reference_id' => (string) $reservation->getId(),

            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => $payment->getAmountCents(),
                        'product_data' => [
                            'name' => sprintf(
                                "Horti'boat - %s",
                                $formula->getName()
                            ),
                        ],
                    ],
                    'quantity' => 1,
                ],
            ],

            'metadata' => [
                'paymentId' => (string) $payment->getId(),
                'reservationId' => (string) $reservation->getId(),
            ],

            'payment_intent_data' => [
                'metadata' => [
                    'paymentId' => (string) $payment->getId(),
                    'reservationId' => (string) $reservation->getId(),
                ],
            ],

            'success_url' => sprintf(
                '%s/payment/success?session_id={CHECKOUT_SESSION_ID}',
                rtrim($this->frontendUrl, '/')
            ),

            'cancel_url' => sprintf(
                '%s/payment/cancel?reservationId=%d',
                rtrim($this->frontendUrl, '/'),
                $reservation->getId()
            ),

            'locale' => 'fr',
        ]);

        $payment->setProvider('STRIPE');

        if (!$session->url) {
            throw new \RuntimeException(
                'Stripe n’a pas retourné d’URL de paiement.'
            );
        }

        return $session->url;
    }

    public function refund(Payment $payment): void
    {
        $providerPaymentId = $payment->getProviderPaymentId();

        if (!$providerPaymentId) {
            throw new \RuntimeException(
                'Aucun identifiant de paiement Stripe disponible.'
            );
        }

        $this->stripe->refunds->create([
            'payment_intent' => $providerPaymentId,
        ]);
    }
}