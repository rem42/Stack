---
description: >-
  Tabs above a grid, one per value of an enum filter, with optional counts and colored dots.
---

# Quick filter

Tabs above a grid, one per value of an `enum` filter, plus an "All" tab. Counts and colored dots are optional. They
are rendered by [Shadcn Admin UI](../shadcn-admin-ui/getting-started.md) and
[Bootstrap Admin UI](../bootstrap-admin-ui/getting-started.md).

![The status tabs of the applications, with the counts and the colors of a provider](../.gitbook/assets/admin-ui-quick-filter.png)

## Usage

There is nothing to enable: add the `quick_filter` option to an `enum` filter of your grid.

{% code title="src/Grid/BookGrid.php" lineNumbers="true" %}
```php
use Sylius\Bundle\GridBundle\Builder\Filter\EnumFilter;

EnumFilter::create('category', BookCategory::class)
    ->addOption('quick_filter', [
        'cases' => [BookCategory::NOVEL, BookCategory::ESSAY], // optional, every case by default
        'provider' => CategoryQuickFilterProvider::class,      // optional, service id
        'all_label' => 'app.ui.all_books',                     // optional, "sylius.ui.all" by default
    ]);
```
{% endcode %}

Only the first enabled `enum` filter that carries the option is rendered. The label of a tab is the `choice_label` form
option of the filter (callable), else the `trans()` of an enum implementing
`Symfony\Contracts\Translation\TranslatableInterface`, else the value; it is translated.

Each tab links to the current page with `criteria[<filter>]` replaced (removed for "All"). The other criteria and query
parameters are kept, `page` is dropped. If the criterion of the request is an array (`criteria[category][]=...`) or an
unknown value, the grid is filtered as usual but no tab is active.

## Counts and colors: the provider

A provider is optional. Without one, tabs only show their label. To get counts and dots, implement
`Sylius\AdminUi\Grid\QuickFilter\QuickFilterProviderInterface`:

{% code title="src/Grid/CategoryQuickFilterProvider.php" lineNumbers="true" %}
```php
use Sylius\AdminUi\Grid\QuickFilter\QuickFilterProviderInterface;
use Sylius\AdminUi\Grid\QuickFilter\Tone;

final class CategoryQuickFilterProvider implements QuickFilterProviderInterface
{
    public function getCounts(): ?array
    {
        // The number of resources per enum value, for every value; null hides the counts.
        return [BookCategory::NOVEL->value => 12, BookCategory::ESSAY->value => 3];
    }

    public function getColor(\BackedEnum $case): ?string
    {
        return match ($case) {
            BookCategory::NOVEL => Tone::BLUE, // 'blue'
            default => null,                   // no dot
        };
    }
}
```
{% endcode %}

The provider must be a service implementing the interface, referenced by its service id in the `provider` option. With
autoconfiguration it is tagged `sylius_admin_ui.quick_filter_provider` automatically. Anything else throws a
`LogicException`. So does a filter with a `quick_filter` option but no backed enum `class` form option.

* The count of the "All" tab is the sum of the counts.
* When counts are available, the tabs at 0 are hidden, unless they are the active tab.
* The tones are the constants of `Tone`, listed in `Tone::ALL`: `blue`, `azure`, `indigo`, `purple`, `pink`, `red`,
  `orange`, `yellow`, `lime`, `green`, `teal`, `cyan`, `gray`, `grey`, `brown`, `success`, `danger`, `warning`, `info`,
  `primary`, `secondary`, `muted`, `dark`, `body`, `black`. An unknown tone is ignored (no dot).

## Rendering

The `quick_filter` hookable is declared in the `sylius_admin.common.index.content.grid` hook with priority 100, above
the filters panel. Its root element is a `nav` labelled with the filter label.

* Shadcn Admin UI: underlined tabs, the dot colored by the `tone` macro of the palette, the count in a rounded pill.
* Bootstrap Admin UI: Tabler underlined tabs (`ul.nav.nav-bordered`) that scroll sideways on narrow screens, the dot in
  a `span.status-dot.status-<tone>` (`gray` and `grey` use `secondary`, `brown` uses `orange`, `body` and `black` use
  `dark`), the count in a `span.badge`.

To render the tabs somewhere else, disable the `quick_filter` hookable and call the `sylius_admin_ui_quick_filter(grid)`
Twig function in your template. It returns `null` when no filter has the option, or:

```php
[
    'criterion' => 'category',
    'label' => 'Category',        // translated, used as aria-label
    'tabs' => [                   // the first tab is "All"
        ['label' => 'All', 'url' => '...', 'active' => false, 'count' => 15, 'tone' => null],
        ['label' => 'Novel', 'url' => '...', 'active' => true, 'count' => 12, 'tone' => 'blue'],
    ],
]
```
