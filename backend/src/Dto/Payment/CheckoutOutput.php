<?php

namespace App\Dto\Payment;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use App\State\Payment\CheckoutProcessor;


#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/payments/{id}/checkout',
            input: false,
            read: false,
            processor: CheckoutProcessor::class,
        ),
    ],
)]
final class CheckoutOutput
{
    public int $paymentId;

    public string $checkoutUrl;
}