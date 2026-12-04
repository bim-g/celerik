<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Components;

use Caelrik\Ui\Components\Diagram;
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
