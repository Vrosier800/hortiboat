<?php

namespace App\Controller;

use App\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class StripeWebhookController
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $entityManager,
        #[Autowire('%env(STRIPE_WEBHOOK_SECRET)%')]
        private readonly string $webhookSecret,
    ) {
    }

    #[Route(
        '/api/stripe/webhook',
        name: 'stripe_webhook',
        methods: ['POST']
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->headers->get('Stripe-Signature');

        if (!$signature) {
            return new JsonResponse(
                ['error' => 'Signature Stripe manquante.'],
                400
            );
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $this->webhookSecret
            );
        } catch (\UnexpectedValueException|SignatureVerificationException) {
            return new JsonResponse(
                ['error' => 'Webhook Stripe invalide.'],
                400
            );
        }

        if (
            $event->type === 'checkout.session.completed'
            || $event->type === 'checkout.session.async_payment_succeeded'
        ) {
            /** @var Session $session */
            $session = $event->data->object;

            /*
             * Pour checkout.session.completed, certains moyens de paiement
             * peuvent encore être en attente.
             */
            if ($session->payment_status !== 'paid') {
                return new JsonResponse(['received' => true]);
            }

            $paymentId = $session->metadata->paymentId ?? null;

            if (!$paymentId) {
                return new JsonResponse(
                    ['error' => 'paymentId absent des métadonnées Stripe.'],
                    400
                );
            }

            $payment = $this->paymentRepository->find((int) $paymentId);

            if (!$payment) {
                return new JsonResponse(
                    ['error' => 'Paiement Horti\'boat introuvable.'],
                    404
                );
            }

            /*
             * Un webhook Stripe peut être envoyé plusieurs fois.
             * On rend donc le traitement idempotent.
             */
            if ($payment->getStatus() === 'PAID') {
                return new JsonResponse(['received' => true]);
            }

            $paymentIntentId = $session->payment_intent;

            if (is_string($paymentIntentId)) {
                $payment->setProviderPaymentId($paymentIntentId);
            }

            $now = new \DateTimeImmutable();

            $payment->setProvider('STRIPE');
            $payment->setStatus('PAID');
            $payment->setPaidAt($now);

            $reservation = $payment->getReservation();

            if ($reservation->getStatus() !== 'CANCELLED') {
                $reservation->setStatus('CONFIRMED');
                $reservation->setUpdatedAt($now);
            }

            $this->entityManager->flush();
        }

        return new JsonResponse(['received' => true]);
    }
}