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

namespace Sylius\AdminUi\Grid\QuickFilter;

/**
 * Counts and colors of the quick filter tabs of one enum grid filter.
 *
 * Optional: referenced by its service id in the "quick_filter.provider" option of the filter.
 * Without one, the tabs show only their label.
 * Services implementing it are tagged "sylius_admin_ui.quick_filter_provider" automatically.
 */
interface QuickFilterProviderInterface
{
    /**
     * Number of resources per enum value, for every value (the "All" tab shows their sum).
     * Null hides the counts, e.g. when the current user must not see them.
     *
     * @return array<int|string, int>|null
     */
    public function getCounts(): ?array;

    /**
     * Name of the tone of the tab dot (see Tone::ALL), null for no dot. Unknown tones are ignored.
     */
    public function getColor(\BackedEnum $case): ?string;
}
