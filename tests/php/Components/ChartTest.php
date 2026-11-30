<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Components;

use Caelrik\Ui\Components\Chart;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ChartTest extends TestCase
{
    public function testRendersASurfaceWithAccessibleNameAndDataTable(): void
    {
        $html = Chart::make('sales')
            ->type('bar')
            ->title('Sales <2026>')
            ->labels(['Jan', 'Feb'])
            ->dataset('Revenue', [10, 20.5])
            ->render();

        self::assertStringContainsString('<figure id="sales"', $html);
        self::assertStringContainsString(
            '<div class="caelrik-chart__canvas"><div class="caelrik-chart__surface" role="img"'
            . ' aria-label="Sales &lt;2026&gt;"></div></div>',
            $html,
        );
        self::assertStringContainsString('<div class="visually-hidden caelrik-chart__data"><table><caption>Sales &lt;2026&gt;</caption>', $html);
        self::assertStringContainsString('<th scope="row">Feb</th><td>20.5</td>', $html);
    }

    public function testBuildsDatasetsFromRows(): void
    {
        $chart = Chart::make()->fromRows(
            [['month' => 'Jan', 'orders' => '3', 'refunds' => 1], ['month' => 'Feb', 'orders' => 5, 'refunds' => null]],
            'month',
            ['orders' => 'Orders', 'refunds' => 'Refunds'],
        );

        self::assertSame([
            'labels' => ['Jan', 'Feb'],
            'datasets' => [
                ['label' => 'Orders', 'data' => [3, 5]],
                ['label' => 'Refunds', 'data' => [1, null]],
            ],
        ], $chart->toData());
    }

    public function testRemoteChartDoesNotEmbedData(): void
    {
        $options = Chart::make()->url('/stats')->height(300)->toArray();

        self::assertSame(['type' => 'line', 'url' => '/stats', 'height' => 300], $options);
    }

    public function testPatternsAreLeftToTheChartTypeUnlessSet(): void
    {
        self::assertArrayNotHasKey('patterns', Chart::make()->toArray());
        self::assertTrue(Chart::make()->type('bar')->patterns()->toArray()['patterns']);
        self::assertFalse(Chart::make()->patterns(false)->toArray()['patterns']);
    }

    public function testRawOptionsArePassedThrough(): void
    {
        $options = Chart::make()->options(['legend' => ['bottom' => 0], 'dataZoom' => [['type' => 'inside']]])->toArray();

        self::assertSame(0, $options['options']['legend']['bottom']);
        self::assertSame('inside', $options['options']['dataZoom'][0]['type']);
    }

    public function testRejectsUnknownType(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Chart::make()->type('pyramid');
    }

    public function testDatasetOptionsAreSeriesOptions(): void
    {
        $data = Chart::make()->labels(['Jan'])->dataset('Sales', [3], ['smooth' => true, 'stack' => 'total'])->toData();

        self::assertSame([['label' => 'Sales', 'data' => [3], 'smooth' => true, 'stack' => 'total']], $data['datasets']);
    }

    public function testATheme(): void
    {
        self::assertArrayNotHasKey('theme', Chart::make()->toArray());
        self::assertSame(['light' => 'vintage'], Chart::make()->theme('vintage')->toArray()['theme']);
        self::assertSame(
            ['light' => 'vintage', 'dark' => 'dark'],
            Chart::make()->theme('vintage', 'dark')->toArray()['theme'],
        );

        $brand = ['color' => ['#0b5', '#e60'], 'backgroundColor' => 'transparent'];
        self::assertSame(['light' => $brand, 'dark' => 'dark-bold'], Chart::make()->theme($brand, 'dark-bold')->toArray()['theme']);
    }

    public function testRejectsAThemeNameThatIsNotAName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid chart theme name "../x"');

        Chart::make()->theme('../x');
    }

    public function testRejectsAnEmptyThemeArray(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Chart::make()->theme('vintage', []);
    }

    public function testListsTheThemesEChartsShips(): void
    {
        $directory = dirname(__DIR__, 3) . '/node_modules/echarts/theme';
        if (!is_dir($directory)) {
            self::markTestSkipped('Run npm install to compare with the themes ECharts ships.');
        }
        $shipped = array_map(static fn (string $file): string => basename($file, '.js'), glob($directory . '/*.js') ?: []);
        sort($shipped);

        self::assertSame($shipped, Chart::themes());
    }

    public function testARenderer(): void
    {
        self::assertArrayNotHasKey('renderer', Chart::make()->toArray());
        self::assertSame('canvas', Chart::make()->renderer('canvas')->toArray()['renderer']);

        $this->expectException(InvalidArgumentException::class);
        Chart::make()->renderer('webgl');
    }
}
