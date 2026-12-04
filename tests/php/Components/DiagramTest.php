<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Components;

use Caelrik\Ui\Components\Diagram;
use Caelrik\Ui\Data\InvalidStepChange;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DiagramTest extends TestCase
{
    private function signup(): Diagram
    {
        return Diagram::make('signup')->label('Sign-up <flow>')
            ->node('visit', 'Visit the site', 'terminal')
            ->node('form', 'Fill in the sign-up form')
            ->node('valid', 'Is the form valid?', 'decision')
            ->node('done', 'Account <created>', 'terminal', 'success')
            ->edge('visit', 'form')
            ->edge('form', 'valid')
            ->edge('valid', 'done', 'Yes')
            ->edge('valid', 'form', 'No');
    }

    public function testAnImageNamedByItsCaptionAndItsStepsAsText(): void
    {
        $html = $this->signup()->render();

        self::assertStringStartsWith(
            '<figure id="signup" class="caelrik-diagram" data-caelrik="diagram" data-caelrik-options="{&quot;labels&quot;:{&quot;image&quot;:&quot;Sign-up &lt;flow&gt;. '
            . 'The steps are written as text below.&quot;,&quot;now&quot;:&quot;Current step: {step}.&quot;,'
            . '&quot;current&quot;:&quot;Current step&quot;,&quot;done&quot;:&quot;Done&quot;}}">'
            . '<div class="caelrik-diagram-scroll"><svg class="caelrik-diagram-svg" width="',
            $html,
        );
        self::assertStringContainsString(
            'role="img" aria-label="Sign-up &lt;flow&gt;. The steps are written as text below."><defs>'
            . '<marker id="signup-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" '
            . 'orient="auto-start-reverse"><path class="caelrik-diagram-arrowhead" d="M0 0L10 5L0 10z"></path></marker></defs>',
            $html,
        );
        self::assertStringContainsString(
            '<figcaption class="caelrik-diagram-caption">Sign-up &lt;flow&gt;</figcaption>'
            . '<details class="caelrik-diagram-details"><summary>Steps as text</summary><ol class="caelrik-diagram-steps">'
            . '<li id="signup-step-visit" data-step="visit"><span class="caelrik-diagram-step">Visit the site</span> '
            . '<span class="caelrik-diagram-tag">(Start)</span><span class="caelrik-diagram-links">Next: '
            . '<a href="#signup-step-form">Fill in the sign-up form</a></span></li>',
            $html,
        );
        self::assertStringContainsString(
            '<li id="signup-step-valid" data-step="valid"><span class="caelrik-diagram-step">Is the form valid?</span>'
            . '<span class="caelrik-diagram-links">Yes: <a href="#signup-step-done">Account &lt;created&gt;</a> · '
            . 'No: <a href="#signup-step-form">Fill in the sign-up form</a></span></li>',
            $html,
        );
        self::assertStringContainsString(
            '<li id="signup-step-done" data-step="done"><span class="caelrik-diagram-step">Account &lt;created&gt;</span> '
            . '<span class="caelrik-diagram-tag">(End)</span></li>',
            $html,
        );
        self::assertStringNotContainsString('style=', $html);
    }

    public function testShapesRanksAndLoops(): void
    {
        $html = $this->signup()->render();

        // Steps go down by rank: visit, form, valid, done.
        preg_match_all('/data-step="(\w+)"><(?:rect|polygon)[^>]* (?:y="([\d.]+)"|points="[\d.]+,([\d.]+))/', $html, $steps);
        $tops = array_combine($steps[1], array_map(
            static fn (string $y, string $point): float => (float) ($y !== '' ? $y : $point),
            $steps[2],
            $steps[3],
        ));
        self::assertTrue($tops['visit'] < $tops['form'] && $tops['form'] < $tops['valid'] && $tops['valid'] < $tops['done']);

        // A terminal is a pill, a decision a diamond; a long text wraps.
        self::assertMatchesRegularExpression('/data-step="visit"><rect class="caelrik-diagram-shape caelrik-diagram-default"[^>]*rx="18"/', $html);
        self::assertStringContainsString('data-step="valid"><polygon class="caelrik-diagram-shape caelrik-diagram-default"', $html);
        self::assertStringContainsString('class="caelrik-diagram-shape caelrik-diagram-success"', $html);
        self::assertMatchesRegularExpression('/<tspan[^>]*>Fill in the sign-up<\/tspan><tspan[^>]*>form<\/tspan>/', $html);

        // The loop back to the form is drawn around the side, dashed by its class; one arrow has it.
        self::assertSame(1, substr_count($html, 'caelrik-diagram-edge is-loop'));
        self::assertSame(4, substr_count($html, 'marker-end="url(#signup-arrow)"'));
        // Edge labels: a background and the text.
        self::assertMatchesRegularExpression('/<g class="caelrik-diagram-edge-label" data-from="valid" data-to="done"><rect [^>]*><\/rect><text [^>]*>Yes<\/text><\/g>/', $html);
    }

    public function testAnArrowAcrossRanksGoesAroundTheStepsBetween(): void
    {
        $html = Diagram::make('order')->label('Order')->direction('right')
            ->node('stock', 'In stock?', 'decision')
            ->node('wait', 'Order from the supplier')
            ->node('ship', 'Ship it')
            ->edge('stock', 'ship', 'Yes')
            ->edge('stock', 'wait', 'No')
            ->edge('wait', 'ship')
            ->render();

        preg_match('/data-step="wait"><rect [^>]*y="([\d.]+)" width="[\d.]+" height="([\d.]+)"/', $html, $wait);
        preg_match_all('/<path class="caelrik-diagram-edge" d="([^"]+)"/', $html, $paths);
        // The first arrow (stock to ship) passes through a waypoint: the end of its first curve.
        preg_match('/^M[\d.]+ [\d.]+C(?:[\d.]+ ){5}([\d.]+)C/', $paths[1][0], $waypoint);
        self::assertNotEmpty($waypoint);
        $y = (float) $waypoint[1];
        self::assertTrue(
            $y < (float) $wait[1] || $y > (float) $wait[1] + (float) $wait[2],
            sprintf('The arrow crosses the step: %s within %s + %s.', $y, $wait[1], $wait[2]),
        );
        // Waypoints are neither drawn as steps nor written as text.
        self::assertSame(3, substr_count($html, 'class="caelrik-diagram-node"'));
        self::assertSame(3, substr_count($html, '<li id="order-step-'));
    }

    public function testTranslatedTextsAndHashedIds(): void
    {
        $html = Diagram::make('d')->label('Flux')
            ->labels(['image' => '{label}, décrit plus bas.', 'text' => 'Étapes', 'next' => 'Ensuite', 'start' => 'Début', 'end' => 'Fin'])
            ->node('a b', 'A')->node('c', 'C')->edge('a b', 'c')->render();
        self::assertStringContainsString('aria-label="Flux, décrit plus bas."', $html);
        self::assertStringContainsString('<summary>Étapes</summary>', $html);
        self::assertMatchesRegularExpression('/<li id="d-step-h[0-9a-f]{10}" data-step="a b">.*\(Début\).*Ensuite: <a href="#d-step-c">C<\/a>/', $html);
        self::assertStringContainsString('(Fin)', $html);
    }

    public function testBrokenDiagrams(): void
    {
        $renders = [
            static fn () => Diagram::make()->node('a', 'A')->render(),
            static fn () => Diagram::make()->label('A')->render(),
            static fn () => Diagram::make()->label('A')->node('a', 'A')->edge('a', 'b')->render(),
            static fn () => Diagram::make()->label('A')->node('a', 'A')->state('b')->render(),
            static fn () => Diagram::make()->label('A')->node('a', 'A')->state(done: ['b'])->render(),
            static fn () => Diagram::make()->label('A')->node('a', 'A')->deleteUrl('/a/{id}')->render(),
        ];
        foreach ($renders as $render) {
            try {
                $render();
                self::fail('A broken diagram was drawn.');
            } catch (LogicException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testStepsAndArrowsFromData(): void
    {
        $fromArrays = Diagram::make('a')->label('Flow')
            ->nodes([
                ['id' => 'form', 'text' => 'Fill in the form'],
                ['id' => 'valid', 'text' => 'Valid?', 'shape' => 'decision'],
                ['id' => 'done', 'text' => 'Done', 'shape' => 'terminal', 'color' => 'success'],
            ])
            ->edges([
                ['from' => 'form', 'to' => 'valid'],
                ['from' => 'valid', 'to' => 'done', 'label' => 'Yes'],
                ['from' => 'valid', 'to' => 'form', 'label' => 'No'],
            ]);
        // Rows: one next, a list, or labelled arrows; a row may lead to a later one.
        $fromRows = Diagram::make('a')->label('Flow')->fromRows([
            ['id' => 'form', 'text' => 'Fill in the form', 'next' => 'valid'],
            (object) ['id' => 'valid', 'text' => 'Valid?', 'shape' => 'decision', 'next' => ['done' => 'Yes', 'form' => 'No']],
            ['id' => 'done', 'text' => 'Done', 'shape' => 'terminal', 'color' => 'success', 'next' => null],
        ]);
        self::assertSame($fromArrays->render(), $fromRows->render());

        $list = Diagram::make('b')->label('Fan out')->fromRows([
            ['key' => 1, 'title' => 'Start', 'goes' => [2, 3]],
            ['key' => 2, 'title' => 'Left'],
            ['key' => 3, 'title' => 'Right'],
        ], id: 'key', text: 'title', next: 'goes')->render();
        self::assertStringContainsString('Next: <a href="#b-step-2">Left</a> · Next: <a href="#b-step-3">Right</a>', $list);

        // Labelled arrows with numeric ids, as saved from a database (json_decode() makes
        // the keys integers).
        $labelled = Diagram::make('c')->label('Numbers')->fromRows([
            ['id' => 1, 'text' => 'Valid?', 'shape' => 'decision', 'next' => json_decode('{"2": "Yes", "3": "No"}', true)],
            ['id' => 2, 'text' => 'Done'],
            ['id' => 3, 'text' => 'Fix it', 'next' => [1 => null]],
        ])->render();
        self::assertStringContainsString('Yes: <a href="#c-step-2">Done</a> · No: <a href="#c-step-3">Fix it</a>', $labelled);
        self::assertStringContainsString('Next: <a href="#c-step-1">Valid?</a>', $labelled);
    }

    public function testAStepWithAUrlIsALinkAndSelectableStepsAreMarked(): void
    {
        $html = Diagram::make('l')->label('Links')
            ->node('a', 'Order', url: '/orders/12')
            ->node('b', 'Bad', url: 'javascript:alert(1)')
            ->node('c', 'Plain')
            ->edge('a', 'b')->edge('b', 'c')
            ->selectable()
            ->render();

        self::assertStringContainsString('<g class="caelrik-diagram-node is-link" data-url="/orders/12" data-step="a">', $html);
        self::assertStringContainsString('<a class="caelrik-diagram-step" href="/orders/12">Order</a>', $html);
        // An unsafe url is dropped: the step stays text, selectable like the others.
        self::assertStringContainsString('<g class="caelrik-diagram-node is-link" data-step="b">', $html);
        self::assertStringContainsString('<span class="caelrik-diagram-step">Bad</span>', $html);
        self::assertStringContainsString('&quot;selectable&quot;:true', $html);
        self::assertStringNotContainsString('javascript:', $html);

        self::assertStringContainsString(
            '<g class="caelrik-diagram-node" data-step="c">',
            Diagram::make('n')->label('N')->node('c', 'Plain')->render(),
        );
    }

    public function testTheStateIsDrawnAndWritten(): void
    {
        $html = $this->signup()->state('valid', ['visit', 'form'])->render();

        self::assertStringContainsString(
            'aria-label="Sign-up &lt;flow&gt;. The steps are written as text below. Current step: Is the form valid?."',
            $html,
        );
        self::assertStringContainsString('<g class="caelrik-diagram-node is-current" data-step="valid">', $html);
        self::assertMatchesRegularExpression(
            '/<g class="caelrik-diagram-node is-done" data-step="form">.*?<g class="caelrik-diagram-mark"><circle [^>]*r="8"><\/circle><path d="[^"]+"><\/path><\/g><\/g>/',
            $html,
        );
        self::assertSame(2, substr_count($html, 'caelrik-diagram-mark'));
        self::assertStringContainsString(
            '<li id="signup-step-valid" data-step="valid" aria-current="step"><span class="caelrik-diagram-step">Is the form valid?</span> '
            . '<span class="caelrik-diagram-state">(Current step)</span>',
            $html,
        );
        self::assertStringContainsString('<span class="caelrik-diagram-tag">(Start)</span> <span class="caelrik-diagram-state">(Done)</span>', $html);
    }

    public function testAnEndpointToFollow(): void
    {
        $options = $this->signup()->url('/flows/signup')->refresh(5)->toArray();

        self::assertSame('/flows/signup', $options['url']);
        self::assertSame(5, $options['refresh']);
        self::assertSame('Current step: {step}.', $options['labels']['now']);
        self::assertArrayNotHasKey('refresh', $this->signup()->refresh(5)->toArray());
    }

    public function testEditableStepsHaveFormsThatWorkWithoutJavaScript(): void
    {
        $html = $this->signup()
            ->createUrl('/flows/1/steps')
            ->updateUrl('/flows/1/steps/{id}')
            ->deleteUrl('/flows/1/steps/{id}')
            ->csrf('t0k3n')
            ->render();

        // Add a step: a button opening a native popover, with its form.
        self::assertStringContainsString(
            '<div class="caelrik-diagram-tools"><button type="button" class="btn btn-sm btn-outline-secondary '
            . 'caelrik-action-button caelrik-diagram-add" popovertarget="signup-add">',
            $html,
        );
        self::assertMatchesRegularExpression(
            '/<div id="signup-add" class="caelrik-diagram-form" popover role="dialog" aria-labelledby="signup-add-title">'
            . '<p class="caelrik-diagram-form-title" id="signup-add-title">Add a step<\/p>'
            . '<form action="\/flows\/1\/steps" method="post" data-caelrik-diagram-add>'
            . '<input type="hidden" name="_token" value="t0k3n">/',
            $html,
        );
        self::assertStringContainsString('<option value="" selected>No step</option><option value="visit">Visit the site</option>', $html);

        // Each step: a Change button in the text (open), its form and its Delete form.
        self::assertStringContainsString('<details class="caelrik-diagram-details" open>', $html);
        self::assertStringContainsString(
            '<button type="button" class="btn btn-sm btn-link p-0 caelrik-diagram-change" popovertarget="signup-change-valid">',
            $html,
        );
        self::assertStringContainsString('<span class="visually-hidden">Change Is the form valid?</span>', $html);
        self::assertStringContainsString(
            '<form class="caelrik-diagram-change-form" action="/flows/1/steps/valid" method="post" data-step="valid">'
            . '<input type="hidden" name="_method" value="PATCH"><input type="hidden" name="_token" value="t0k3n">',
            $html,
        );
        self::assertStringContainsString('<option value="decision" selected>Decision</option>', $html);
        // Its arrows: checked, with their labels; not to itself.
        self::assertStringContainsString(
            '<input type="checkbox" class="form-check-input" id="signup-change-valid-next-done" name="next[]" value="done" checked>',
            $html,
        );
        self::assertStringContainsString(
            'name="arrow[done]" value="Yes" maxlength="100" autocomplete="off" aria-label="Label of the arrow to Account &lt;created&gt;"',
            $html,
        );
        self::assertStringNotContainsString('id="signup-change-valid-next-valid"', $html);
        self::assertStringContainsString(
            '<form class="caelrik-diagram-delete" action="/flows/1/steps/done" method="post" data-step="done">'
            . '<input type="hidden" name="_method" value="DELETE">',
            $html,
        );
        self::assertStringContainsString('<g class="caelrik-diagram-node is-link" data-step="form">', $html);
        self::assertStringContainsString('<p class="visually-hidden" role="status" data-caelrik-diagram-status></p>', $html);

        $options = $this->signup()->updateUrl('/s/{id}')->csrf('t0k3n')->toArray();
        self::assertTrue($options['editable']);
        self::assertSame(['field' => '_token', 'token' => 't0k3n', 'header' => 'X-CSRF-TOKEN'], $options['csrf']);
        self::assertSame('{step} deleted.', $options['labels']['deleted']);
        self::assertArrayNotHasKey('csrf', $this->signup()->csrf('t0k3n')->toArray());
    }

    public function testChangesAreReadAndChecked(): void
    {
        $change = $this->signup()->stepChange([
            '_method' => 'PATCH',
            'text' => '  Is it valid?  ',
            'shape' => 'decision',
            'color' => 'warning',
            'next' => ['', 'done', 'form'],
            'arrow' => ['done' => ' Yes ', 'form' => '', 'visit' => 'ignored'],
        ], 'valid');
        self::assertSame('Is it valid?', $change->text);
        self::assertSame('decision', $change->shape);
        self::assertSame('warning', $change->color);
        self::assertSame(['done' => 'Yes', 'form' => null], $change->next);

        $plain = $this->signup()->stepChange(['text' => 'Visit', 'color' => '', 'next' => ['']], 'visit');
        self::assertSame(['box', null, []], [$plain->shape, $plain->color, $plain->next]);

        $new = $this->signup()->newStep([
            'text' => 'Send an e-mail', 'shape' => 'box', 'after' => 'valid', 'afterLabel' => 'Yes', 'next' => ['', 'done'],
        ]);
        self::assertSame(['valid', 'Yes', ['done' => null]], [$new->after, $new->afterLabel, $new->next]);
        self::assertNull($this->signup()->newStep(['text' => 'Alone', 'after' => '', 'afterLabel' => 'x'])->afterLabel);

        // A diagram built only to read a request takes any step id.
        self::assertSame(['42' => null], Diagram::make()->stepChange(['text' => 'A', 'next' => ['42']], '7')->next);
    }

    /**
     * @return iterable<string, array{callable(Diagram): mixed}>
     */
    public static function refusedChanges(): iterable
    {
        yield 'no text' => [static fn (Diagram $d) => $d->stepChange(['text' => ' '])];
        yield 'long text' => [static fn (Diagram $d) => $d->stepChange(['text' => str_repeat('a', 201)])];
        yield 'shape' => [static fn (Diagram $d) => $d->stepChange(['text' => 'A', 'shape' => 'circle'])];
        yield 'color' => [static fn (Diagram $d) => $d->stepChange(['text' => 'A', 'color' => 'pink'])];
        yield 'unknown step' => [static fn (Diagram $d) => $d->stepChange(['text' => 'A', 'next' => ['nope']])];
        yield 'to itself' => [static fn (Diagram $d) => $d->stepChange(['text' => 'A', 'next' => ['form']], 'form')];
        yield 'next not a list' => [static fn (Diagram $d) => $d->stepChange(['text' => 'A', 'next' => 'form'])];
        yield 'long label' => [static fn (Diagram $d) => $d->stepChange(['text' => 'A', 'next' => ['form'], 'arrow' => ['form' => str_repeat('a', 101)]])];
        yield 'unknown after' => [static fn (Diagram $d) => $d->newStep(['text' => 'A', 'after' => 'nope'])];
    }

    #[DataProvider('refusedChanges')]
    public function testRefusedChangesSayWhy(callable $change): void
    {
        try {
            $change($this->signup());
            self::fail('A wrong change was accepted.');
        } catch (InvalidStepChange $error) {
            self::assertSame(
                ['message' => 'Write a text of 200 characters at most, and choose a shape, a color and steps of this diagram.'],
                $error->toArray(),
            );
        }
    }

    /**
     * @return iterable<string, array{callable(): mixed}>
     */
    public static function invalidConfigurations(): iterable
    {
        yield 'direction' => [static fn () => Diagram::make()->direction('up')];
        yield 'duplicate' => [static fn () => Diagram::make()->node('a', 'A')->node('a', 'B')];
        yield 'no text' => [static fn () => Diagram::make()->node('a', ' ')];
        yield 'shape' => [static fn () => Diagram::make()->node('a', 'A', 'circle')];
        yield 'color' => [static fn () => Diagram::make()->node('a', 'A', color: 'pink')];
        yield 'to itself' => [static fn () => Diagram::make()->edge('a', 'a')];
        yield 'label' => [static fn () => Diagram::make()->labels(['nope' => 'x'])];
        yield 'unsafe url' => [static fn () => Diagram::make()->url('javascript:alert(1)')];
        yield 'refresh' => [static fn () => Diagram::make()->refresh(0)];
        yield 'update method' => [static fn () => Diagram::make()->updateUrl('/s/{id}', 'GET')];
        yield 'delete method' => [static fn () => Diagram::make()->deleteUrl('/s/{id}', 'PATCH')];
        yield 'row without text' => [static fn () => Diagram::make()->fromRows([['id' => 'a']])];
        yield 'node without id' => [static fn () => Diagram::make()->nodes([['text' => 'A']])];
    }

    #[DataProvider('invalidConfigurations')]
    public function testInvalidConfigurationsAreRefused(callable $configure): void
    {
        $this->expectException(InvalidArgumentException::class);
        $configure();
    }
}
