<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Components;

use Caelrik\Ui\Components\Gauge;
use Caelrik\Ui\Components\Sparkline;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GaugeSparklineTest extends TestCase
{
    public function testASparklineIsAnImageNamedByItsRangeThatEChartsDraws(): void
    {
        self::assertSame(
            '<span id="revenue" class="caelrik-sparkline caelrik-sparkline-md caelrik-sparkline-primary" '
            . 'data-caelrik="sparkline" data-caelrik-options="{&quot;values&quot;:[1200.0,1500.0,900.5],'
            . '&quot;type&quot;:&quot;line&quot;,&quot;label&quot;:&quot;Revenue &lt;EUR&gt;&quot;,'
            . '&quot;name&quot;:&quot;{label}, last {count} values: from {first} to {last}, lowest {min}, highest {max}.&quot;}" '
            . 'role="img" '
            . 'aria-label="Revenue &lt;EUR&gt;, last 3 values: from 1,200 to 900.5, lowest 900.5, highest 1,500.">'
            . '<span class="caelrik-sparkline-chart" aria-hidden="true"></span></span>',
            Sparkline::make('revenue')->label('Revenue <EUR>')->values([1200, 1500, 900.5])->render(),
        );
    }

    public function testSparklineTypesAndOptions(): void
    {
        $area = Sparkline::make('a')->label('A')->values([1, 2])->type('area')->markLast()->size('lg')->color('success')
            ->addClass('ms-2');
        self::assertStringContainsString(
            'class="caelrik-sparkline caelrik-sparkline-lg caelrik-sparkline-success ms-2"',
            $area->render(),
        );
        self::assertSame(['values' => [1.0, 2.0], 'type' => 'area', 'markLast' => true, 'label' => 'A',
            'name' => Sparkline::LABELS['name']], $area->toArray());

        // Next to its written values: hidden, and nothing to name.
        $decorative = Sparkline::make()->values([1, 1])->decorative();
        self::assertStringContainsString('aria-hidden="true"', $decorative->render());
        self::assertStringNotContainsString('role=', $decorative->render());
        self::assertSame(['values' => [1.0, 1.0], 'type' => 'line'], $decorative->toArray());

        self::assertStringContainsString(
            'aria-label="Ventes : 2 valeurs"',
            Sparkline::make()->label('Ventes')->values([1, 2])->labels(['name' => '{label} : {count} valeurs'])->render(),
        );
        // Stat tiles draw their own line with the same helpers.
        self::assertSame(['0,23', '100,2'], Sparkline::points([1.0, 2.0], 100, 25));
    }

    public function testAGaugeIsAMeterWithItsValueWrittenAndItsOptionsForECharts(): void
    {
        $gauge = Gauge::make('cpu')->label('CPU <load>')->value(72)->format('{value}%')
            ->band(0, 60, 'success', 'Normal')->band(60, 85, 'warning', 'High')->band(85, 100, 'danger', 'Critical')
            ->target(90);
        $html = $gauge->render();

        self::assertStringStartsWith('<div id="cpu" class="caelrik-gauge caelrik-gauge-arc caelrik-gauge-md" data-caelrik="gauge"', $html);
        self::assertStringContainsString(
            '<p class="caelrik-gauge-label" id="cpu-label">CPU &lt;load&gt;</p>'
            . '<div class="caelrik-gauge-meter" role="meter" aria-labelledby="cpu-label" aria-valuemin="0" '
            . 'aria-valuemax="100" aria-valuenow="72" aria-valuetext="72%, High, target 90%">'
            . '<div class="caelrik-gauge-chart" aria-hidden="true"></div></div>'
            // Without JavaScript, the value and its band are written.
            . '<p class="caelrik-gauge-reading" aria-hidden="true"><span class="caelrik-gauge-value">72%</span>'
            . '<span class="caelrik-gauge-band">High</span></p></div>',
            $html,
        );
        self::assertStringNotContainsString('style=', $html);
        self::assertSame([
            'value' => 72.0, 'min' => 0.0, 'max' => 100.0, 'target' => 90.0, 'format' => '{value}%', 'shape' => 'arc',
            'size' => 'md', 'color' => 'primary', 'scale' => true,
            'bands' => [
                ['from' => 0.0, 'to' => 60.0, 'color' => 'success', 'label' => 'Normal'],
                ['from' => 60.0, 'to' => 85.0, 'color' => 'warning', 'label' => 'High'],
                ['from' => 85.0, 'to' => 100.0, 'color' => 'danger', 'label' => 'Critical'],
            ],
            'labels' => ['target' => 'target {target}'],
        ], $gauge->toArray());
    }

    public function testALinearGaugeAndItsLimits(): void
    {
        $gauge = Gauge::make('quota')->label('Storage')->value(2500)->range(0, 2000)->format('{value} GB')
            ->linear()->scale(false)->color('info')->decimals(1)->labels(['target' => 'objectif {target}'])->target(1500);
        $html = $gauge->render();

        self::assertStringContainsString(
            'class="caelrik-gauge caelrik-gauge-linear caelrik-gauge-md"',
            $html,
        );
        self::assertStringContainsString(
            '<div class="caelrik-gauge-head"><p class="caelrik-gauge-label" id="quota-label">Storage</p>'
            . '<p class="caelrik-gauge-reading" aria-hidden="true"><span class="caelrik-gauge-value">2,500.0 GB</span>'
            . '<span class="caelrik-gauge-band"></span></p></div><div class="caelrik-gauge-meter"',
            $html,
        );
        // Above the maximum: the meter stays in its range, the text says the real value.
        self::assertStringContainsString('aria-valuenow="2000" aria-valuetext="2,500.0 GB, objectif 1,500.0 GB"', $html);
        self::assertFalse($gauge->toArray()['scale']);
        self::assertSame(1, $gauge->toArray()['decimals']);
    }

    public function testALiveGauge(): void
    {
        $gauge = Gauge::make('cpu')->label('CPU')->value(40)->url('/stats/cpu')->refresh(5);
        self::assertSame('/stats/cpu', $gauge->toArray()['url']);
        self::assertSame(5, $gauge->toArray()['refresh']);

        $this->expectException(LogicException::class);
        Gauge::make('cpu')->label('CPU')->value(40)->refresh(5)->render();
    }

    public function testRequiredParts(): void
    {
        $renders = [
            static fn () => Sparkline::make()->label('A')->render(),
            static fn () => Sparkline::make()->values([1, 2])->render(),
            static fn () => Gauge::make()->value(1)->render(),
            static fn () => Gauge::make()->label('A')->render(),
        ];
        foreach ($renders as $render) {
            try {
                $render();
                self::fail('A required part was missing.');
            } catch (LogicException) {
                self::addToAssertionCount(1);
            }
        }
    }

    /**
     * @return iterable<string, array{callable(): mixed}>
     */
    public static function invalidConfigurations(): iterable
    {
        yield 'sparkline one value' => [static fn () => Sparkline::make()->values([1])];
        yield 'sparkline text value' => [static fn () => Sparkline::make()->values([1, '2'])];
        yield 'sparkline type' => [static fn () => Sparkline::make()->type('pie')];
        yield 'sparkline size' => [static fn () => Sparkline::make()->size('xl')];
        yield 'sparkline color' => [static fn () => Sparkline::make()->color('light')];
        yield 'sparkline label' => [static fn () => Sparkline::make()->labels(['nope' => 'x'])];
        yield 'gauge range' => [static fn () => Gauge::make()->range(10, 10)];
        yield 'gauge format' => [static fn () => Gauge::make()->format('%')];
        yield 'gauge decimals' => [static fn () => Gauge::make()->decimals(5)];
        yield 'gauge band' => [static fn () => Gauge::make()->band(5, 1, 'success')];
        yield 'gauge band color' => [static fn () => Gauge::make()->band(0, 1, 'pink')];
        yield 'gauge shape' => [static fn () => Gauge::make()->shape('circle')];
        yield 'gauge size' => [static fn () => Gauge::make()->size('xl')];
        yield 'gauge label' => [static fn () => Gauge::make()->labels(['nope' => 'x'])];
        yield 'gauge refresh' => [static fn () => Gauge::make()->refresh(0)];
    }

    #[DataProvider('invalidConfigurations')]
    public function testInvalidConfigurationsAreRefused(callable $configure): void
    {
        $this->expectException(InvalidArgumentException::class);
        $configure();
    }
}
