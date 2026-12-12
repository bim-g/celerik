<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Components;

use Caelrik\Ui\Components\Accordion;
use Caelrik\Ui\Components\Action;
use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Components\Form;
use Caelrik\Ui\Components\Splitter;
use Caelrik\Ui\Support\Html;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class AccordionCardSplitterTest extends TestCase
{
    public function testAccordionHeadingsHoldButtonsThatControlNamedRegions(): void
    {
        $accordion = Accordion::make('faq')->headingLevel(4)
            ->panel('Shipping <fast>', 'Two days.', open: true)
            ->panel('Returns', Html::raw('<p>Thirty days.</p>'));
        $html = $accordion->render();

        self::assertStringContainsString('<div id="faq" class="accordion caelrik-accordion" data-caelrik="accordion"', $html);
        self::assertStringContainsString(
            '<h4 class="accordion-header"><button type="button" class="accordion-button" id="faq-button-1" '
            . 'aria-expanded="true" aria-controls="faq-panel-1">Shipping &lt;fast&gt;</button></h4>',
            $html,
        );
        self::assertStringContainsString(
            '<div class="accordion-collapse" id="faq-panel-2" role="region" aria-labelledby="faq-button-2" data-open="false">'
            . '<div class="accordion-body"><p>Thirty days.</p></div></div>',
            $html,
        );
        self::assertSame([], $accordion->toArray());

        $icon = Accordion::make('help')->panel('Shipping', 'Two days.', icon: 'truck')->render();
        self::assertMatchesRegularExpression(
            '#aria-controls="help-panel-1"><svg [^>]*class="[^"]*caelrik-icon-start[^"]*"[^>]*>.*</svg>Shipping</button>#s',
            $icon,
        );
        self::assertSame(['multiple' => true], $accordion->multiple()->toArray());
    }

    public function testCardHasATitleLinkCoveringItAndActionsAboveIt(): void
    {
        $html = Card::make('revenue')
            ->title('Revenue <Q4>', level: 2)
            ->subtitle('November')
            ->text('Up 12%.')
            ->body(Html::raw('<canvas></canvas>'))
            ->image('javascript:alert(1)', 'Nope')
            ->link('/reports/revenue')
            ->actions(Action::request('rename', 'Rename', '/reports/1')->form(Form::make('rename-report')))
            ->footer('Updated today')
            ->render();

        self::assertStringContainsString('<div id="revenue" class="card caelrik-card" data-caelrik="card"', $html);
        self::assertStringContainsString(
            '<h2 class="card-title h5"><a class="stretched-link caelrik-card-link" href="/reports/revenue">Revenue &lt;Q4&gt;</a></h2>',
            $html,
        );
        self::assertStringContainsString('<p class="card-subtitle mb-2 text-body-secondary">November</p><p class="card-text">Up 12%.</p><canvas></canvas>', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('<div class="caelrik-card-actions">', $html);
        self::assertStringContainsString('<div class="card-footer text-body-secondary">Updated today</div>', $html);
        self::assertSame(1, substr_count($html, 'id="rename-report-modal"'));

        $picture = Card::make('p')->title('P')->image('/img/p.png')->render();
        self::assertStringContainsString('<img class="card-img-top" src="/img/p.png" alt="" loading="lazy">', $picture);
    }

    public function testCardHeaderFooterAndBorderTakeAColor(): void
    {
        $html = Card::make('quota')
            ->title('Storage almost full', level: 2)
            ->subtitle('Team plan')
            ->link('/storage')
            ->header('warning', solid: true)
            ->text('92% of 50 GB used.')
            ->footer('Upgrade before Friday', 'danger')
            ->border('warning')
            ->render();

        self::assertStringContainsString('<div id="quota" class="card caelrik-card border-warning" data-caelrik="card"', $html);
        self::assertStringContainsString(
            '<div class="card-header caelrik-card-colored text-bg-warning"><h2 class="card-title h5 mb-0">'
            . '<a class="stretched-link caelrik-card-link" href="/storage">Storage almost full</a></h2>'
            . '<p class="caelrik-card-subtitle mt-1 mb-0 small">Team plan</p></div>'
            . '<div class="card-body"><p class="card-text">92% of 50 GB used.</p></div>',
            $html,
        );
        self::assertStringContainsString(
            '<div class="card-footer caelrik-card-colored bg-danger-subtle text-danger-emphasis border-danger-subtle">'
            . 'Upgrade before Friday</div>',
            $html,
        );

        // A neutral header; a card with only a header has no empty body.
        $plain = Card::make('n')->title('Notes')->header()->render();
        self::assertSame(
            '<div id="n" class="card caelrik-card" data-caelrik="card" data-caelrik-options="{}"><div class="card-header">'
            . '<h3 class="card-title h5 mb-0">Notes</h3></div></div>',
            $plain,
        );
        $soft = Card::make('s')->title('Paid')->header('success')->render();
        self::assertStringContainsString('class="card-header caelrik-card-colored bg-success-subtle text-success-emphasis border-success-subtle"', $soft);
    }

    public function testSplitterPanesAreSeparatedByNamedFocusableDividers(): void
    {
        $splitter = Splitter::make('mail')->orientation('vertical')->remember()
            ->pane('Folders', size: 30, min: 20, max: 60, label: 'Folders')
            ->pane('Message')
            ->pane('Details', label: 'Details');
        $html = $splitter->render();

        self::assertStringContainsString('class="caelrik-splitter caelrik-splitter-vertical" data-caelrik="splitter"', $html);
        self::assertStringContainsString('<div class="caelrik-splitter-pane" id="mail-pane-1" data-size="30" data-min="20" data-max="60">Folders</div>', $html);
        self::assertStringContainsString(
            '<div class="caelrik-splitter-handle" role="separator" tabindex="0" aria-orientation="horizontal" '
            . 'aria-controls="mail-pane-1" aria-valuemin="20" aria-valuemax="60" aria-valuenow="30" aria-label="Resize Folders"></div>',
            $html,
        );
        // An unnamed pane's divider is named by its number; the last pane has none after it.
        self::assertStringContainsString('aria-label="Resize pane 2"', $html);
        self::assertSame(2, substr_count($html, 'role="separator"'));
        self::assertStringNotContainsString('style=', $html, 'No inline styles: a strict CSP allows none.');
        self::assertSame(['orientation' => 'vertical', 'remember' => true], $splitter->toArray());
    }

    public function testRejectsBadConfiguration(): void
    {
        $invalid = [
            static fn () => Accordion::make('a')->headingLevel(1),
            static fn () => Card::make('c')->title('T', level: 7),
            static fn () => Card::make('c')->title('T')->header('purple'),
            static fn () => Card::make('c')->footer('F', 'light'),
            static fn () => Card::make('c')->border('pink'),
            static fn () => Card::make('c')->header()->render(),
            static fn () => Splitter::make('s')->orientation('diagonal'),
            static fn () => Splitter::make('s')->pane('A', size: 5, min: 10),
            static fn () => Splitter::make('s')->pane('A', min: 60, max: 40),
            static fn () => Splitter::make('s')->labels(['nope' => 'x']),
        ];
        foreach ($invalid as $case) {
            try {
                $case();
                self::fail('A bad argument was accepted.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
        try {
            Accordion::make('a')->render();
            self::fail('An empty accordion was rendered.');
        } catch (LogicException) {
            self::addToAssertionCount(1);
        }

        $this->expectException(LogicException::class);
        Splitter::make('s')->pane('Only one')->render();
    }
}
