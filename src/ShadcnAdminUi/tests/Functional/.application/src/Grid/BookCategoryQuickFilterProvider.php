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

namespace TestApplication\Sylius\ShadcnAdminUi\Grid;

use Sylius\AdminUi\Grid\QuickFilter\QuickFilterProviderInterface;
use TestApplication\Sylius\ShadcnAdminUi\Enum\BookCategory;

/**
 * Counts and colors of the quick filter tabs of the book categories. Fixed counts: a real provider would query them.
 */
final class BookCategoryQuickFilterProvider implements QuickFilterProviderInterface
{
    public function getCounts(): ?array
    {
        return [
            BookCategory::FICTION->value => 3,
            BookCategory::MYSTERY->value => 0,
            BookCategory::SCIENCE_FICTION->value => 2,
            BookCategory::FANTASY->value => 1,
            BookCategory::HISTORY->value => 0,
            BookCategory::TECHNOLOGY->value => 0,
        ];
    }

    public function getColor(\BackedEnum $case): ?string
    {
        return $case instanceof BookCategory ? $case->color() : null;
    }
}
