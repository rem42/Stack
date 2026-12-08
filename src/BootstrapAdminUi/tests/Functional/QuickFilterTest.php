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

namespace Tests\Sylius\BootstrapAdminUi\Functional;

use Sylius\AdminUi\Grid\QuickFilter\Tone;
use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\TwigHooks\Registry\HookablesRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

final class QuickFilterTest extends KernelTestCase
{
    private const TEMPLATE = <<<'TWIG'
        {% include '@SyliusBootstrapAdminUi/shared/crud/index/content/grid/quick_filter.html.twig' with {hookable_metadata: {context: {resources: {definition: grid}}}} %}
        TWIG;

    public function testTheTabsAreHookedFirstInTheGrid(): void
    {
        /** @var HookablesRegistry $registry */
        $registry = self::getContainer()->get('sylius_twig_hooks.registry.hookables');
        $hookables = $registry->getEnabledFor('sylius_admin.common.index.content.grid');

        self::assertSame('quick_filter', $hookables[0]->name);
        self::assertSame('@SyliusBootstrapAdminUi/shared/crud/index/content/grid/quick_filter.html.twig', $hookables[0]->template);
    }

    public function testItRendersOneTabPerCaseAfterAll(): void
    {
        $crawler = $this->crawl('/books?criteria[status]=done&page=3', self::TEMPLATE, ['grid' => $this->grid()]);

        $nav = $crawler->filter('nav[data-test-quick-filter="status"]');
        self::assertCount(1, $nav);
        self::assertSame('Status', $nav->attr('aria-label'));

        $tabs = $nav->filter('a.nav-link');
        self::assertCount(3, $tabs, '"All", then the cases of the "cases" option');
        self::assertSame('/books', $tabs->first()->attr('href'));
        self::assertSame('/books?criteria%5Bstatus%5D=new', $tabs->eq(1)->attr('href'));
        self::assertSame('page', $tabs->eq(2)->attr('aria-current'));
        self::assertStringContainsString('active', (string) $tabs->eq(2)->attr('class'));
        self::assertNull($tabs->first()->attr('aria-current'));
    }

    public function testTheAllTabIsActiveWithoutCriterion(): void
    {
        $tabs = $this->crawl('/books', self::TEMPLATE, ['grid' => $this->grid()])->filter('a.nav-link');

        self::assertSame('page', $tabs->first()->attr('aria-current'));
        self::assertCount(0, $tabs->filter('.badge'), 'no counts without a provider');
    }

    public function testEveryToneHasAStatusClass(): void
    {
        // The aliases of the template map the tones Tabler has no "status-*" class for.
        $aliases = ['gray', 'grey', 'brown', 'body', 'black'];
        $tabler = ['blue', 'azure', 'indigo', 'purple', 'pink', 'red', 'orange', 'yellow', 'lime', 'green', 'teal', 'cyan', 'success', 'danger', 'warning', 'info', 'primary', 'secondary', 'muted', 'dark'];

        self::assertSame([], array_values(array_diff(Tone::ALL, $aliases, $tabler)));
    }

    private function grid(): Grid
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);

        $status = Filter::fromNameAndType('status', 'enum');
        $status->setLabel('Status');
        $status->setFormOptions(['class' => QuickFilterStatus::class]);
        $status->setOptions(['quick_filter' => ['cases' => [QuickFilterStatus::New, QuickFilterStatus::Done]]]);
        $grid->addFilter($status);

        return $grid;
    }

    /**
     * Renders the template within the grid page of the given URL.
     *
     * @param array<string, mixed> $context
     */
    private function crawl(string $url, string $template, array $context = []): Crawler
    {
        $request = Request::create($url);
        $request->attributes->set('_route', 'app_book_index');
        $request->attributes->set('_route_params', []);

        /** @var RequestStack $requestStack */
        $requestStack = self::getContainer()->get('request_stack');
        $requestStack->push($request);

        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        return new Crawler($twig->createTemplate($template)->render($context));
    }
}

enum QuickFilterStatus: string
{
    case New = 'new';
    case Done = 'done';
    case Archived = 'archived';
}
