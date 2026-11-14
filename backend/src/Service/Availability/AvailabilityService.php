<?php

namespace App\Service\Availability;

use App\Repository\AvailabilityExceptionRepository;
use App\Repository\OpeningRuleRepository;
use App\Repository\ReservationRepository;

final class AvailabilityService
{
    public function __construct(
        private readonly OpeningRuleRepository $openingRuleRepository,
        private readonly AvailabilityExceptionRepository $availabilityExceptionRepository,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }


    public function isAvailable(
        \DateTimeImmutable $startAt,
        \DateTimeImmutable $endAt,
    ): bool {
        if ($endAt <= $startAt) {
            return false;
        }

        /*
         * 1. Exceptions OPEN / CLOSED
         */
        $exceptions = $this->availabilityExceptionRepository
            ->findOverlapping($startAt, $endAt);

        foreach ($exceptions as $exception) {
            /*
             * Une fermeture exceptionnelle est prioritaire.
             * Dès qu'elle touche le créneau, celui-ci est indisponible.
             */
            if ($exception->getType() === 'CLOSED') {
                return false;
            }
        }

        /*
         * Une exception OPEN peut ouvrir exceptionnellement
         * un créneau normalement fermé.
         *
         * Elle doit couvrir la totalité de la réservation.
         */
        $coveredByOpenException = false;

        foreach ($exceptions as $exception) {
            if (
                $exception->getType() === 'OPEN'
                && $exception->getStartAt() <= $startAt
                && $exception->getEndAt() >= $endAt
            ) {
                $coveredByOpenException = true;
                break;
            }
        }

        /*
         * 2. Horaires habituels
         */
        $coveredByOpeningRule = false;

        if (!$coveredByOpenException) {
            $openingRules = $this->openingRuleRepository
                ->findApplicableForDate($startAt);

            foreach ($openingRules as $rule) {
                $openingStart = $this->combineDateAndTime(
                    $startAt,
                    $rule->getStartTime()
                );

                $openingEnd = $this->combineDateAndTime(
                    $startAt,
                    $rule->getEndTime()
                );

                if (
                    $startAt >= $openingStart
                    && $endAt <= $openingEnd
                ) {
                    $coveredByOpeningRule = true;
                    break;
                }
            }

            if (!$coveredByOpeningRule) {
                return false;
            }
        }

        /*
         * 3. Une seule barque :
         * aucune autre réservation ne doit chevaucher le créneau.
         */
        if ($this->reservationRepository->hasOverlap($startAt, $endAt)) {
            return false;
        }

        return true;
    }

    private function combineDateAndTime(
        \DateTimeImmutable $date,
        \DateTimeImmutable $time,
    ): \DateTimeImmutable {
        return $date->setTime(
            (int) $time->format('H'),
            (int) $time->format('i'),
            (int) $time->format('s'),
        );
    }
}