<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Grid;

use App\Enum\ApplicationStatus;
use App\Repository\ApplicationRepository;
use Sylius\AdminUi\Grid\QuickFilter\QuickFilterProviderInterface;
use Sylius\AdminUi\Grid\QuickFilter\Tone;

/**
 * Counts and colors of the status tabs of the applications grid.
 */
final class ApplicationStatusQuickFilterProvider implements QuickFilterProviderInterface
{
    public function __construct(
        private readonly ApplicationRepository $applicationRepository,
    ) {
    }

    public function getCounts(): ?array
    {
        /** @var list<array{status: ApplicationStatus|string, total: int|string}> $rows */
        $rows = $this->applicationRepository->createQueryBuilder('application')
            ->select('application.status AS status', 'COUNT(application.id) AS total')
            ->groupBy('application.status')
            ->getQuery()
            ->getArrayResult()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $status = $row['status'] instanceof ApplicationStatus ? $row['status']->value : $row['status'];
            $counts[$status] = (int) $row['total'];
        }

        return $counts;
    }

    public function getColor(\BackedEnum $case): ?string
    {
        return match ($case) {
            ApplicationStatus::DRAFT => Tone::GRAY,
            ApplicationStatus::SUBMITTED => Tone::BLUE,
            ApplicationStatus::ACCEPTED => Tone::GREEN,
            ApplicationStatus::REJECTED => Tone::RED,
            ApplicationStatus::CANCELLED => Tone::DARK,
            ApplicationStatus::WAITING_LIST => Tone::YELLOW,
            default => null,
        };
    }
}
