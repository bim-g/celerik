<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Support;

use Caelrik\Ui\Components\Action;
use Caelrik\Ui\Components\Badge;
use Caelrik\Ui\Components\Breadcrumb;
use Caelrik\Ui\Components\ContextMenu;
use Caelrik\Ui\Components\MenuButton;
use Caelrik\Ui\Components\Navigation;
use Caelrik\Ui\Components\SplitButton;
use Caelrik\Ui\Components\Stat;
use Caelrik\Ui\Components\Tabs;
use Caelrik\Ui\Components\UserMenu;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class IconTest extends TestCase
{
    protected function tearDown(): void
    {
        Icon::reset();
    }

    public function testABootstrapIconIsInlineSvgInTheTextColorAndHiddenFromScreenReaders(): void
    {
        $html = (string) Icon::make('pencil');

        self::assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"', $html);
        self::assertStringContainsString('width="1em" height="1em" fill="currentColor"', $html);
        self::assertStringContainsString('class="bi caelrik-icon"', $html);
        self::assertStringContainsString('focusable="false" aria-hidden="true"', $html);
        self::assertStringContainsString('<path d="M12.146.146', $html);
        self::assertStringEndsWith('</svg>', $html);
        self::assertStringNotContainsString('role=', $html);
        // The bi- prefix of Bootstrap's classes is accepted.
        self::assertSame($html, (string) Icon::make('bi-pencil'));
    }

    public function testALabelledIconIsAnImageNamedByItsTitle(): void
    {
        $html = (string) Icon::make('check-circle-fill', 'Paid <in full>')->addClass('text-success');

        self::assertStringContainsString('class="bi caelrik-icon text-success"', $html);
        self::assertStringContainsString('role="img"', $html);
        self::assertStringNotContainsString('aria-hidden', $html);
        self::assertStringContainsString('<title>Paid &lt;in full&gt;</title>', $html);
    }

    public function testUnknownOrInvalidNamesAreRefused(): void
    {
        foreach (['no-such-icon-anywhere', '../secret', 'Pencil', ''] as $name) {
            try {
                Icon::make($name)->render();
                self::fail(sprintf('"%s" should be refused.', $name));
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function testARegisteredSetIsUsedByItsPrefix(): void
    {
        Icon::register('fa', static fn (string $name): string => '<i class="fa-solid fa-' . $name . '"></i>');

        self::assertSame(
            '<span class="caelrik-icon" aria-hidden="true"><i class="fa-solid fa-pen"></i></span>',
            (string) Icon::make('fa:pen'),
        );
        self::assertSame(
            '<span class="caelrik-icon" role="img" aria-label="Edit"><i class="fa-solid fa-pen"></i></span>',
            (string) Icon::make('fa:pen', 'Edit'),
        );

        $this->expectException(InvalidArgumentException::class);
        Icon::make('heroicon:pencil')->render();
    }

    public function testIconsCanBeReadFromAnotherFolder(): void
    {
        $folder = sys_get_temp_dir() . '/caelrik-icons-' . bin2hex(random_bytes(4));
        mkdir($folder);
        file_put_contents($folder . '/dot.svg', '<svg viewBox="0 0 16 16"><circle cx="8" cy="8" r="4"/></svg>');
        try {
            Icon::directory($folder);
            self::assertStringContainsString('<circle cx="8" cy="8" r="4"/></svg>', (string) Icon::make('dot'));
        } finally {
            unlink($folder . '/dot.svg');
            rmdir($folder);
        }
    }

    public function testBesidePlacesTheIconWithTheGapOnTheTextSide(): void
    {
        self::assertSame('Save', Icon::beside(null, 'Save'));
        self::assertStringEndsWith('</svg>Save', Icon::beside(Icon::make('save'), 'Save'));
        self::assertStringContainsString('caelrik-icon-start', Icon::beside(Icon::make('save'), 'Save'));
        self::assertStringStartsWith('Next<svg', Icon::beside(Icon::make('arrow-right'), 'Next', 'end'));
        self::assertStringContainsString('caelrik-icon-end', Icon::beside(Icon::make('arrow-right'), 'Next', 'end'));
        self::assertSame(
            '<span class="caelrik-icon caelrik-icon-start" aria-hidden="true"><b>*</b></span>Star',
            Icon::beside(Html::raw('<b>*</b>'), 'Star'),
        );

        $this->expectException(InvalidArgumentException::class);
        Icon::beside(Icon::make('save'), 'Save', 'left');
    }

    public function testAnActionShowsItsIconBesideOrInsteadOfItsLabel(): void
    {
        $link = Action::link('edit', 'Edit', '/members/{id}/edit')->icon('pencil')->render(['id' => 7]);
        self::assertMatchesRegularExpression('#^<a href="/members/7/edit" class="[^"]+"><svg [^>]*caelrik-icon-start[^>]*>.*</svg>Edit</a>$#', $link);

        $end = Action::link('next', 'Next', '/next')->icon('arrow-right', 'end')->render();
        self::assertMatchesRegularExpression('#>Next<svg [^>]*caelrik-icon-end#', $end);

        $delete = Action::request('delete', 'Delete', '/members/7')->icon('trash3')->iconOnly()->render();
        self::assertStringContainsString('title="Delete"', $delete);
        self::assertMatchesRegularExpression('#<svg [^>]*class="bi caelrik-icon"[^>]*>.*</svg><span class="visually-hidden">Delete</span></button>#', $delete);

        $array = Action::link('edit', 'Edit', '/edit')->icon('pencil', 'end')->toArray();
        self::assertStringContainsString('caelrik-icon-end', $array['icon']);
        self::assertSame('end', $array['iconPosition']);
        self::assertArrayNotHasKey('iconOnly', $array);
        self::assertArrayNotHasKey('icon', Action::link('edit', 'Edit', '/edit')->toArray());

        $only = Action::link('edit', 'Edit', '/edit')->icon('pencil')->iconOnly()->toArray();
        self::assertTrue($only['iconOnly']);
        self::assertStringNotContainsString('caelrik-icon-start', $only['icon']);

        $this->expectException(InvalidArgumentException::class);
        Action::link('edit', 'Edit', '/edit')->iconOnly()->render();
    }

    public function testMenusNavigationTabsAndDisplayElementsTakeIcons(): void
    {
        $icon = static fn (string $html): int => substr_count($html, 'class="bi caelrik-icon caelrik-icon-start"');

        $menu = MenuButton::make('export')->label('Export')->icon('download')
            ->link('CSV', '/members.csv', icon: 'filetype-csv')
            ->link('PDF', '/members.pdf', disabled: true, icon: 'filetype-pdf')
            ->action(Action::request('email', 'E-mail me', '/email')->icon('envelope'))
            ->render();
        self::assertSame(4, $icon($menu));
        self::assertMatchesRegularExpression('#<svg [^>]*>.*</svg>CSV</a>#U', $menu);

        $split = SplitButton::make('save')->main(Action::request('save', 'Save', '/save')->icon('floppy'))
            ->link('Save as draft', '/draft', icon: 'file-earmark')->render();
        self::assertSame(2, $icon($split));

        $nav = Navigation::make('main')->item('Dashboard', '/', icon: 'speedometer2')
            ->group('Members', static fn (Navigation $group) => $group->item('All', '/members'), icon: 'people')
            ->render();
        self::assertSame(2, $icon($nav));
        // The group's label and icon stay together, apart from its arrow.
        self::assertMatchesRegularExpression('#<summary class="caelrik-nav-link"><span><svg .*</svg>Members</span></summary>#U', $nav);

        $tabs = Tabs::make('t')->tab('a', 'Profile', 'P', icon: 'person')->tab('b', 'Billing', 'B')->render();
        self::assertSame(1, $icon($tabs));

        self::assertSame(1, $icon(Badge::make()->text('Paid')->icon('check-circle')->render()));
        self::assertSame(1, $icon(Stat::make('s')->label('Members')->value(12)->icon('people')->render()));
        self::assertSame(1, $icon(UserMenu::make('u')->user('Ada')->link('Profile', '/me', icon: 'person')->render()));
        self::assertSame(1, $icon(Breadcrumb::make()->item('Home', '/', icon: 'house')->item('Members')->render()));

        $context = ContextMenu::make('c')->for('#files li')->link('Open', '/files/{id}', icon: 'folder2-open')->toArray();
        self::assertStringContainsString('caelrik-icon-start', $context['items'][0]['icon']);
        self::assertArrayNotHasKey('icon', ContextMenu::make('d')->for('#x')->link('Open', '/x')->toArray()['items'][0]);
    }
}
