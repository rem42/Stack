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

namespace Tests\Sylius\ShadcnAdminUi\Functional;

use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\View\GridView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use TestApplication\Sylius\ShadcnAdminUi\Enum\BookCategory;
use TestApplication\Sylius\ShadcnAdminUi\Grid\BookCategoryQuickFilterProvider;
use Twig\Environment;

final class QuickFilterTest extends KernelTestCase
{
    private const URL = '/admin/books?criteria[category]=science-fiction&criteria[search][value]=dune&page=2&limit=20';

    public function testTheTabsAreRenderedAboveTheFiltersPanel(): void
    {
        $crawler = $this->crawlGrid(self::URL);

        $nav = $crawler->filter('nav[data-test-quick-filter="category"]');
        self::assertCount(1, $nav);
        self::assertSame('Category', $nav->attr('aria-label'));
        // The tabs come first in the grid hook (priority 100), before the filters panel (document order).
        $first = $crawler->filter('nav[data-test-quick-filter], [data-controller="shadcn--collapsible"]')->first();
        self::assertSame('category', $first->attr('data-test-quick-filter'));
    }

    public function testTheProviderGivesTheCountsAndTheDots(): void
    {
        $tabs = $this->crawlGrid(self::URL)->filter('nav[data-test-quick-filter] a');

        // "All" first; the categories without books are hidden.
        self::assertSame(
            ['6', '3', '2', '1'],
            $tabs->each(static fn (Crawler $tab): string => $tab->filter('.tabular-nums')->text()),
        );
        self::assertSame(1, $tabs->eq(2)->filter('.bg-tone-purple')->count(), 'the color of the case, from the palette');
        self::assertSame(0, $tabs->first()->filter('.rounded-full.size-2')->count(), 'no dot on "All"');
    }

    public function testTheTabOfTheCriterionIsActiveAndTheLinksKeepTheOtherCriteria(): void
    {
        $tabs = $this->crawlGrid(self::URL)->filter('nav[data-test-quick-filter] a');

        $active = $tabs->reduce(static fn (Crawler $tab): bool => 'page' === $tab->attr('aria-current'));
        self::assertCount(1, $active);
        self::assertSame('2', $active->filter('.tabular-nums')->text(), 'the "science-fiction" tab');
        self::assertStringContainsString('border-primary', (string) $active->attr('class'));
        self::assertSame('/admin/books?limit=20&criteria%5Bsearch%5D%5Bvalue%5D=dune', $tabs->first()->attr('href'));
        self::assertSame('/admin/books?limit=20&criteria%5Bsearch%5D%5Bvalue%5D=dune&criteria%5Bcategory%5D=fiction', $tabs->eq(1)->attr('href'));
    }

    public function testNothingIsRenderedWithoutAQuickFilterOption(): void
    {
        $crawler = $this->crawlGrid(self::URL, quickFilter: false);

        self::assertCount(0, $crawler->filter('nav[data-test-quick-filter]'));
    }

    private function crawlGrid(string $url, bool $quickFilter = true): Crawler
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);

        $category = Filter::fromNameAndType('category', 'enum');
        $category->setLabel('Category');
        $category->setFormOptions(['class' => BookCategory::class]);
        if ($quickFilter) {
            $category->setOptions(['quick_filter' => ['provider' => BookCategoryQuickFilterProvider::class]]);
        }
        $grid->addFilter($category);

        $view = new GridView([], $grid, new Parameters(Request::create($url)->query->all()));

        return $this->crawl($url, <<<'TWIG'
            {% hook 'sylius_admin.common.index.content.grid' with {resources: resources} %}
            TWIG, ['resources' => $view]);
    }

    /**
     * Renders the template within the grid page of the given URL.
     *
     * @param array<string, mixed> $context
     */
    private function crawl(string $url, string $template, array $context = []): Crawler
    {
        $request = Request::create($url);
        $request->attributes->set('_route', 'app_admin_book_index');
        $request->attributes->set('_route_params', []);

        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push($request);

        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render($context));
    }
}
