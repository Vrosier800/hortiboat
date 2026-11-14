<?php

namespace App\State\Availability;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Dto\Availability\AvailabilityOutput;
use App\Repository\FormulaRepository;
use App\Service\Availability\AvailabilityService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<AvailabilityOutput>
 */
final class AvailabilityProvider implements ProviderInterface
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly FormulaRepository $formulaRepository,
        private readonly AvailabilityService $availabilityService,
    ) {
    }

    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): AvailabilityOutput {
        $request = $this->requestStack->getCurrentRequest();

        $dateParameter = $request?->query->get('date');
        $formulaId = $request?->query->getInt('formulaId');

        if (!$dateParameter || !$formulaId) {
            throw new BadRequestHttpException(
                'Les paramètres date et formulaId sont obligatoires.'
            );
        }

        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dateParameter,
            new \DateTimeZone('Europe/Paris')
        );

        if (!$date) {
            throw new BadRequestHttpException(
                'La date doit être au format YYYY-MM-DD.'
            );
        }

        $formula = $this->formulaRepository->find($formulaId);

        if (!$formula) {
            throw new NotFoundHttpException('Formule non trouvée.');
        }

        if (!$formula->isActive() || !$formula->getActivity()?->isActive()) {
            throw new NotFoundHttpException('Formule non disponible.');
        }

        $output = new AvailabilityOutput();
        $output->date = $date->format('Y-m-d');
        $output->formulaId = $formula->getId();

        $durationMinutes = $formula->getDurationMinutes();

        for ($minutes = 0; $minutes < 24 * 60; $minutes += 30) {
            $hours = intdiv($minutes, 60);
            $mins = $minutes % 60;

            $startAt = $date->setTime($hours, $mins);

            $endAt = $startAt->modify(
                sprintf('+%d minutes', $durationMinutes)
            );

            if ($this->availabilityService->isAvailable($startAt, $endAt)) {
                $output->slots[] = $startAt->format('H:i');
            }
        }

        return $output;
    }
}