<?php

namespace App\Service\Payment\Gateway;

use App\Entity\Payment;

interface PaymentGatewayInterface
{
    /**
     * Crée le paiement chez le prestataire
     * et retourne l'URL vers laquelle envoyer le client.
     */
    public function createCheckout(Payment $payment): string;

    /**
     * Effectue le remboursement intégral du paiement.
     */
    public function refund(Payment $payment): void;
}