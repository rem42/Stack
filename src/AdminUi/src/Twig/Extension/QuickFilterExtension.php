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

namespace Sylius\AdminUi\Twig\Extension;

use Psr\Container\ContainerInterface;
use Sylius\AdminUi\Grid\GridPage;
use Sylius\AdminUi\Grid\QuickFilter\QuickFilterProviderInterface;
use Sylius\AdminUi\Grid\QuickFilter\Tone;
use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Turns the enum filter of a grid that has a "quick_filter" option into tabs above the grid.
 *
 *     EnumFilter::create('state', StateEnum::class)
 *         ->addOption('quick_filter', [
 *             'cases' => [StateEnum::New, StateEnum::Shipped], // optional, every case by default
 *             'provider' => StateQuickFilterProvider::class,   // optional, see QuickFilterProviderInterface
 *             'all_label' => 'app.ui.all_orders',              // optional, "sylius.ui.all" by default
 *         ]),
 */
final class QuickFilterExtension extends AbstractExtension
{
    public function __construct(
        private readonly ContainerInterface $providers,
        private readonly TranslatorInterface $translator,
        private readonly GridPage $page,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('sylius_admin_ui_quick_filter', [$this, 'getQuickFilter']),
        ];
    }

    /**
     * @return array{criterion: string, label: string, tabs: list<array{label: string, url: string, active: bool, count: ?int, tone: ?string}>}|null null when there is nothing to show
     */
    public function getQuickFilter(?Grid $grid): ?array
    {
        $criteria = $this->page->criteria();
        $filter = $this->findFilter($grid);

        if (null === $criteria || null === $filter) {
            return null;
        }

        /** @var array{cases?: list<\BackedEnum|int|string>, provider?: string, all_label?: string} $options */
        $options = $filter->getOptions()['quick_filter'];

        $enumClass = $filter->getFormOptions()['class'] ?? null;

        if (!\is_string($enumClass) || !is_subclass_of($enumClass, \BackedEnum::class)) {
            throw new \LogicException(sprintf('The enum filter "%s" has a "quick_filter" option but no backed enum "class" form option.', $filter->getName()));
        }

        $choiceLabel = $filter->getFormOptions()['choice_label'] ?? null;
        $choiceLabel = \is_callable($choiceLabel) ? $choiceLabel : null;

        $provider = isset($options['provider']) ? $this->provider($options['provider']) : null;
        $counts = $provider?->getCounts();

        $criterion = $filter->getName();

        $rawCurrent = $criteria[$criterion] ?? '';
        // A non-scalar criterion (criteria[x][]=...) still filters the grid, but matches no tab: nothing is active.
        $current = \is_scalar($rawCurrent) ? (string) $rawCurrent : null;
        $otherCriteria = array_diff_key($criteria, [$criterion => true]);

        $tabs = [[
            'label' => $this->translator->trans($options['all_label'] ?? 'sylius.ui.all'),
            'url' => $this->page->url($otherCriteria),
            'active' => '' === $current,
            'count' => null === $counts ? null : array_sum($counts),
            'tone' => null,
        ]];

        foreach ($options['cases'] ?? $enumClass::cases() as $case) {
            $case = $case instanceof \BackedEnum ? $case : $enumClass::from($case);
            $value = (string) $case->value;
            $active = $value === $current;
            $count = null === $counts ? null : $counts[$case->value] ?? 0;

            if (0 === $count && !$active) {
                continue;
            }

            $tabs[] = [
                'label' => $this->caseLabel($case, $choiceLabel),
                'url' => $this->page->url($otherCriteria + [$criterion => $value]),
                'active' => $active,
                'count' => $count,
                'tone' => Tone::normalize($provider?->getColor($case)),
            ];
        }

        $label = $filter->getLabel();

        return [
            'criterion' => $criterion,
            'label' => \is_string($label) && '' !== $label ? $this->translator->trans($label) : $criterion,
            'tabs' => $tabs,
        ];
    }

    /**
     * The "choice_label" form option of the filter (callable), else the trans() of a translatable enum, else the
     * translated value.
     */
    private function caseLabel(\BackedEnum $case, ?callable $choiceLabel): string
    {
        if (null !== $choiceLabel) {
            $label = $choiceLabel($case, $case->name, $case->value);

            if (\is_string($label) || $label instanceof \Stringable) {
                return $this->translator->trans((string) $label);
            }
        }

        return $case instanceof TranslatableInterface ? $case->trans($this->translator) : $this->translator->trans((string) $case->value);
    }

    private function provider(string $id): QuickFilterProviderInterface
    {
        $provider = $this->providers->has($id) ? $this->providers->get($id) : null;

        if (!$provider instanceof QuickFilterProviderInterface) {
            throw new \LogicException(sprintf('Quick filter provider "%s" must be a service implementing %s.', $id, QuickFilterProviderInterface::class));
        }

        return $provider;
    }

    private function findFilter(?Grid $grid): ?Filter
    {
        foreach ($grid?->getEnabledFilters() ?? [] as $filter) {
            if ('enum' === $filter->getType() && isset($filter->getOptions()['quick_filter'])) {
                return $filter;
            }
        }

        return null;
    }
}
