# Icons

Components take icons from [Bootstrap Icons](https://icons.getbootstrap.com) (MIT, over 2,000 icons), by name: `->icon('pencil')`. They are written inline as SVG on the server, so there is no icon font or stylesheet to load. An icon takes the text's color and size, follows dark mode and forced colors, and works under a [strict CSP](./csp).

Bootstrap Icons come with Caelrik (`twbs/bootstrap-icons` is one of its Composer dependencies). Find a name on [icons.getbootstrap.com](https://icons.getbootstrap.com): `house-door`, `trash3`, `check-circle-fill`. The `bi-` prefix of their classes is accepted too.

## On components

```php
use Caelrik\Ui\Components\Action;
use Caelrik\Ui\Components\MenuButton;
use Caelrik\Ui\Components\Navigation;

// Before the label (the default), or after it.
Action::link('edit', 'Edit', '/members/{id}/edit')->icon('pencil');
Action::link('next', 'Next', '/members?page=2')->icon('arrow-right', 'end');

// The icon alone: the label is still the button's name for screen readers, and its tooltip.
Action::request('delete', 'Delete', '/members/{id}')->method('DELETE')->icon('trash3')->iconOnly();

MenuButton::make('export')->label('Export')->icon('download')
    ->link('CSV', '/members.csv', icon: 'filetype-csv');

Navigation::make('main')
    ->item('Dashboard', '/', icon: 'speedometer2')
    ->group('Members', icon: 'people', build: fn (Navigation $group) => $group->item('All members', '/members'));
```

| Component | Icon |
|---|---|
| [Action](../components/actions) (on its own, in a Toolbar, a Grid's or a ListView's rows, a menu) | `icon($icon, $position = 'start')`, `iconOnly()` |
| [MenuButton, SplitButton](../components/menus) | `icon()` on the MenuButton; `link(…, icon:)` for an item; an action item has its own |
| [ContextMenu](../components/menus) | `link(…, icon:)` |
| [Navigation](../components/admin-layout#navigation) | `item(…, icon:)`, `group(…, icon:)` |
| [UserMenu](../components/admin-layout#usermenu) | `link(…, icon:)` |
| [Breadcrumb](../components/admin-layout#breadcrumb) | `item(…, icon:)` |
| [Tabs](../components/tabs) | `tab(…, icon:)` |
| [Badge](../components/display) | `icon()` |
| [Stat](../components/stats) | `icon()`, in the stat's color |

An icon beside a text is decorative: it is hidden from screen readers (`aria-hidden="true"`), and the text names the control.

## On its own

`Icon::make()` writes an icon anywhere. With a label, it is an image with that name, for an icon that stands for a text that is not shown:

```php
use Caelrik\Ui\Support\Icon;

echo Icon::make('check-circle-fill', 'Paid')->addClass('text-success');
```

## Another icon set

An icon given to a component can also be an `Icon`, or HTML you trust (`Html::raw()`). To use another set by name, register it with a prefix, then name its icons `prefix:name`:

```php
// Font Awesome, loaded by the page.
Icon::register('fa', fn (string $name) => '<i class="fa-solid fa-' . $name . '"></i>');

Action::link('edit', 'Edit', '/edit')->icon('fa:pen');
```

The HTML is trusted as it is, in a `<span class="caelrik-icon" aria-hidden="true">`.

When Bootstrap Icons are not installed with Composer, give their folder of SVG files: `Icon::directory('/path/to/bootstrap-icons/icons')`. An unknown name is an error, not an empty space.
