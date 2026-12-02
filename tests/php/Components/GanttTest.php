<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Components;

use Caelrik\Ui\Components\Gantt;
use Caelrik\Ui\Data\InvalidTaskChange;
use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GanttTest extends TestCase
{
    private function launch(): Gantt
    {
        return Gantt::make('launch')->label('Launch <v1>')->today('2026-11-20')
            ->task('design', 'Design', '2026-11-02', '2026-11-13', progress: 100)
            ->task('build', 'Build <api>', new DateTimeImmutable('2026-11-16 15:30'), '2026-11-27', 40, ['design'], 'success')
            ->milestone('release', 'Release', '2026-11-30', depends: ['build', 'design']);
    }

    public function testATableNamedByItsLabelWithTheTimelineAsLastColumn(): void
    {
        $html = $this->launch()->render();

        self::assertStringStartsWith(
            '<div id="launch" class="caelrik-gantt caelrik-gantt-week" data-caelrik="gantt" data-caelrik-options="{}">'
            . '<p id="launch-label" class="caelrik-gantt-label">Launch &lt;v1&gt;</p>'
            . '<div class="caelrik-gantt-scroll" role="region" aria-labelledby="launch-label" tabindex="0">'
            . '<div class="caelrik-gantt-canvas"><table class="caelrik-gantt-table" aria-labelledby="launch-label"><thead><tr>'
            . '<th scope="col">Task</th><th scope="col">Start</th><th scope="col">End</th><th scope="col">Progress</th>'
            . '<th scope="col">Depends on</th><th scope="col" class="caelrik-gantt-timeline"><span class="visually-hidden">'
            . 'Timeline</span><svg class="caelrik-gantt-scale" width="350" height="40" viewBox="0 0 350 40" '
            . 'aria-hidden="true" focusable="false">',
            $html,
        );
        // Whole weeks: Monday Nov 2 to Sunday Dec 6, 10 px a day.
        self::assertStringContainsString('<text x="4" y="15">Nov 2026</text>', $html);
        self::assertStringContainsString('<text x="214" y="33">Nov 23</text>', $html);
        self::assertStringContainsString('<text x="294" y="15">Dec 2026</text>', $html);
        // A month name that would be cut at the right end is left out.
        self::assertStringNotContainsString(
            'Dec 2026',
            Gantt::make()->label('A')->task('a', 'A', '2026-11-02', '2026-12-01')->scale('day')->render(),
        );

        self::assertStringContainsString(
            '<tr data-task="build" data-depends="design"><th scope="row" class="caelrik-gantt-name">Build &lt;api&gt;</th>'
            . '<td><time datetime="2026-11-16">Nov 16, 2026</time></td><td><time datetime="2026-11-27">Nov 27, 2026</time></td>'
            . '<td>40%</td><td>Design</td><td class="caelrik-gantt-timeline"><svg class="caelrik-gantt-row" width="350" '
            . 'height="28" viewBox="0 0 350 28" aria-hidden="true" focusable="false">',
            $html,
        );
        self::assertStringContainsString(
            '<line class="caelrik-gantt-today" x1="185" y1="0" x2="185" y2="28"></line>'
            . '<rect class="caelrik-gantt-bar caelrik-gantt-success" x="141" y="6" width="118" height="16" rx="3" '
            . 'data-task="build"></rect><rect class="caelrik-gantt-done caelrik-gantt-success" x="141" y="6" '
            . 'width="47.2" height="16" rx="3"></rect>',
            $html,
        );
        // A milestone: a diamond, "Milestone" written, the names of what it waits for.
        self::assertStringContainsString('<tr class="is-milestone" data-task="release" data-depends="build design">', $html);
        self::assertStringContainsString('<td>Milestone</td><td>Build &lt;api&gt;, Design</td>', $html);
        self::assertStringContainsString(
            '<polygon class="caelrik-gantt-milestone caelrik-gantt-primary" points="285,6 293,14 285,22 277,14" '
            . 'data-task="release">',
            $html,
        );
        self::assertStringNotContainsString('style=', $html);
    }

    public function testScalesAndOptions(): void
    {
        $day = Gantt::make('d')->label('Sprint')->scale('day')->today(null)->dateFormat('D j')
            ->labels(['task' => 'Tâche', 'milestone' => 'Jalon'])
            ->task('a', 'A', '2026-11-20', '2026-11-21')
            ->milestone('m', 'M', '2026-11-23')
            ->render();
        // One day before and after; 28 px a day; weekends shaded; no today line.
        self::assertStringContainsString('width="168" height="40"', $day);
        self::assertStringContainsString('<rect class="caelrik-gantt-weekend" x="56" y="0" width="28" height="28">', $day);
        self::assertStringContainsString('<text x="14" y="33" text-anchor="middle">19</text>', $day);
        self::assertStringNotContainsString('caelrik-gantt-today', $day);
        self::assertStringContainsString('<th scope="col">Tâche</th>', $day);
        self::assertStringContainsString('<time datetime="2026-11-20">Fri 20</time>', $day);
        self::assertStringContainsString('<td>Jalon</td>', $day);
        // A task without a progress has no done part and an empty cell.
        self::assertStringNotContainsString('caelrik-gantt-done', $day);

        $month = Gantt::make('m')->label('Roadmap')->scale('month')->today('2027-01-15')
            ->task('a', 'A', '2026-11-16', '2027-01-31')->render();
        // Nov 1 to Jan 31: 92 days, 3 px a day.
        self::assertStringContainsString('width="276" height="40"', $month);
        self::assertStringContainsString('<text x="4" y="15">2026</text>', $month);
        self::assertStringContainsString('<text x="187" y="15">2027</text>', $month);
        self::assertStringContainsString('<text x="187" y="33">Jan</text>', $month);
    }

    public function testRequiredParts(): void
    {
        $renders = [
            static fn () => Gantt::make()->label('A')->render(),
            static fn () => Gantt::make()->task('a', 'A', '2026-01-01', '2026-01-02')->render(),
            static fn () => Gantt::make()->label('A')->task('a', 'A', '2026-01-01', '2026-01-02', depends: ['x'])->render(),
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
        yield 'scale' => [static fn () => Gantt::make()->scale('decade')];
        yield 'view' => [static fn () => Gantt::make()->views(['week', 'decade'])];
        yield 'date' => [static fn () => Gantt::make()->task('a', 'A', '2026-02-30', '2026-03-01')];
        yield 'date format' => [static fn () => Gantt::make()->task('a', 'A', '01/02/2026', '2026-03-01')];
        yield 'ends before' => [static fn () => Gantt::make()->task('a', 'A', '2026-03-02', '2026-03-01')];
        yield 'progress' => [static fn () => Gantt::make()->task('a', 'A', '2026-03-01', '2026-03-02', 101)];
        yield 'color' => [static fn () => Gantt::make()->milestone('a', 'A', '2026-03-01', color: 'pink')];
        yield 'duplicate' => [static fn () => Gantt::make()->milestone('a', 'A', '2026-03-01')->milestone('a', 'B', '2026-03-02')];
        yield 'label' => [static fn () => Gantt::make()->labels(['nope' => 'x'])];
        yield 'update method' => [static fn () => Gantt::make()->updateUrl('/tasks/{id}', 'DELETE')];
        yield 'delete method' => [static fn () => Gantt::make()->deleteUrl('/tasks/{id}', 'PATCH')];
    }

    private function phases(): Gantt
    {
        return Gantt::make('plan')->label('Plan')->today('2026-11-20')
            ->milestone('release', 'Release', '2026-11-30', depends: ['p1'])
            ->summary('p1', 'Phase 1')
            ->task('design', 'Design', '2026-11-02', '2026-11-11', progress: 100, parent: 'p1')
            ->summary('build', 'Build', parent: 'p1', collapsed: true)
            ->task('api', 'API', '2026-11-12', '2026-11-21', progress: 50, parent: 'build')
            ->task('ui', 'UI', '2026-11-16', '2026-11-25', progress: 0, depends: ['api'], parent: 'build')
            ->milestone('demo', 'Demo', '2026-11-26', parent: 'build');
    }

    public function testSummaryTasksSpanTheirTasksInTheOrderOfTheTree(): void
    {
        $html = $this->phases()->render();

        // Rows in the order of the tree: Release was added first, at the top level.
        preg_match_all('#<tr [^>]*data-task="([a-z0-9]+)"#', $html, $rows);
        self::assertSame(['release', 'p1', 'design', 'build', 'api', 'ui', 'demo'], $rows[1]);
        self::assertStringContainsString(
            '<tr class="is-summary" id="plan-row-build" data-task="build" data-parent="p1" data-level="2" data-collapsed="true">',
            $html,
        );
        self::assertStringContainsString('<tr id="plan-row-api" data-task="api" data-parent="build" data-level="3">', $html);

        // Phase 1: Nov 2 to Nov 26 (Demo, a milestone, is its last day); 50% of its three tasks'
        // 30 days (Design 100%, API 50%, UI 0%), the milestone aside. Build: 25%.
        self::assertMatchesRegularExpression(
            '#data-task="p1" data-level="1">.*?<time datetime="2026-11-02">.*?<time datetime="2026-11-26">.*?<td>50%</td>#s',
            $html,
        );
        self::assertMatchesRegularExpression('#data-task="build" .*?<td>25%</td>#s', $html);
        // A thin bar with a tick at each end, in the summary's color (secondary by default).
        self::assertStringContainsString(
            '<rect class="caelrik-gantt-summary caelrik-gantt-secondary" x="1" y="8" width="248" height="6" data-task="p1"></rect>'
            . '<polygon class="caelrik-gantt-summary-start caelrik-gantt-secondary" points="1,8 8,8 1,20"></polygon>'
            . '<polygon class="caelrik-gantt-summary-end caelrik-gantt-secondary" points="242,8 249,8 249,20"></polygon>',
            $html,
        );

        // The button that opens and closes its rows: shown by the script; closed for Build.
        self::assertStringContainsString(
            '<button type="button" class="caelrik-gantt-toggle" aria-expanded="false" aria-controls="plan-row-api plan-row-ui'
            . ' plan-row-demo" hidden>',
            $html,
        );
        self::assertStringContainsString(
            '</svg></button><span class="caelrik-gantt-name-text">Build</span>'
            . '<span class="visually-hidden caelrik-gantt-in"> in Phase 1</span></th>',
            $html,
        );
        // A task at the top level says nothing more.
        self::assertStringContainsString(
            '<th scope="row" class="caelrik-gantt-name"><span class="caelrik-gantt-name-text">Release</span></th>',
            $html,
        );
    }

    public function testASummaryIsNotChangedByItself(): void
    {
        $html = $this->phases()->updateUrl('/tasks/{id}')->createUrl('/tasks')->render();

        self::assertStringNotContainsString('launch-change-p1', $html);
        self::assertStringNotContainsString('plan-change-p1"', $html);
        self::assertMatchesRegularExpression('#data-task="p1" data-level="1" data-name="Phase 1">#', $html);
        self::assertStringNotContainsString('data-task="p1" data-level="1" data-name="Phase 1" data-progress', $html);
        self::assertStringContainsString('plan-change-design', $html);
        // The Add form: under no summary, or one of them (indented by level).
        self::assertStringContainsString(
            '<select class="form-select form-select-sm" id="plan-add-parent" name="parent"><option value="">None</option>'
            . "<option value=\"p1\">Phase 1</option><option value=\"build\">\u{2003}Build</option></select>",
            $html,
        );
        self::assertSame('build', $this->phases()->newTask(['name' => 'Tests', 'start' => '2026-11-20', 'parent' => 'build'])->parent);
        self::assertNull($this->phases()->newTask(['name' => 'Tests', 'start' => '2026-11-20', 'parent' => ''])->parent);
    }

    public function testATreeMustHoldTogether(): void
    {
        $cases = [
            'empty summary' => static fn () => Gantt::make('x')->label('X')->summary('s', 'S')
                ->task('a', 'A', '2026-01-01', '2026-01-02'),
            'parent is a task' => static fn () => Gantt::make('x')->label('X')
                ->task('a', 'A', '2026-01-01', '2026-01-02')->task('b', 'B', '2026-01-01', '2026-01-02', parent: 'a'),
            'unknown parent' => static fn () => Gantt::make('x')->label('X')
                ->task('a', 'A', '2026-01-01', '2026-01-02', parent: 'nope'),
            'inside itself' => static fn () => Gantt::make('x')->label('X')->summary('s', 'S', parent: 't')
                ->summary('t', 'T', parent: 's')->task('a', 'A', '2026-01-01', '2026-01-02', parent: 's'),
        ];
        foreach ($cases as $case => $gantt) {
            try {
                $gantt()->render();
                self::fail('Rendered: ' . $case);
            } catch (LogicException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testViewsSwitchTheScaleInThePage(): void
    {
        $gantt = $this->launch()->scale('month')->views(['year', 'week', 'month']);
        $html = $gantt->render();

        // In the order of the scales; shown by the script, the current one pressed.
        self::assertStringContainsString(
            '<div class="caelrik-gantt-toolbar"><div class="btn-group btn-group-sm caelrik-gantt-views" role="group"'
            . ' aria-label="View" hidden>'
            . '<button type="button" class="btn btn-outline-secondary caelrik-action-button" aria-pressed="false"'
            . ' data-scale="week">Week</button>'
            . '<button type="button" class="btn btn-outline-secondary caelrik-action-button" aria-pressed="true"'
            . ' data-scale="month">Month</button>'
            . '<button type="button" class="btn btn-outline-secondary caelrik-action-button" aria-pressed="false"'
            . ' data-scale="year">Year</button></div></div>',
            $html,
        );
        // What the script draws with: each scale's width of a day, today, the first scale.
        self::assertSame([
            'from' => '2026-11-01',
            'days' => 30,
            'dayWidth' => 3,
            'scale' => 'month',
            'dayWidths' => ['day' => 28, 'week' => 10, 'month' => 3, 'year' => 1],
            'today' => '2026-11-20',
            'dateFormat' => 'M j, Y',
        ], $gantt->toArray());

        // One view is no switch; a chart without views or changes gives the script nothing.
        self::assertStringNotContainsString('caelrik-gantt-views', $this->launch()->views(['week'])->render());
        self::assertSame([], $this->launch()->views(['week'])->toArray());
    }

    public function testTheYearScaleShowsWholeYearsByMonth(): void
    {
        $html = $this->launch()->scale('year')->render();

        self::assertStringContainsString('class="caelrik-gantt caelrik-gantt-year"', $html);
        // 2026 at 1 px a day: 365 px, Jan 1 to Dec 31; the months' names and lines.
        self::assertStringContainsString('<svg class="caelrik-gantt-scale" width="365" height="40"', $html);
        self::assertStringContainsString('<text x="4" y="15">2026</text><text x="4" y="33">Jan</text>', $html);
        self::assertStringContainsString('<text x="308" y="33">Nov</text>', $html);
        self::assertStringContainsString('<line class="caelrik-gantt-grid" x1="304" y1="0" x2="304" y2="28"></line>', $html);
        // Design: Nov 2 (day 305) to Nov 13, 12 px less its margins.
        self::assertStringContainsString('x="306" y="6" width="10" height="16" rx="3" data-task="design"', $html);
    }

    public function testViewsMustIncludeTheScale(): void
    {
        $this->expectException(LogicException::class);
        $this->launch()->scale('day')->views(['week', 'month'])->render();
    }

    public function testDependenciesAreDrawnAndChecked(): void
    {
        $html = $this->phases()->updateUrl('/tasks/{id}')->render();

        // A circle after each bar, diamond and summary, dragged onto another task.
        self::assertStringContainsString(
            '<circle class="caelrik-gantt-link-handle" cx="106" cy="14" r="4" data-edge="link"></circle>',
            $html,
        );
        self::assertSame(7, substr_count($html, 'data-edge="link"'));

        // Depends on, in API's form: not API itself, not the summaries it is in (Build,
        // Phase 1); UI waits for it, and may still be listed (the browser refuses the loop).
        preg_match('#<fieldset class="caelrik-gantt-depends mb-3">.*?</fieldset>#s', explode('plan-change-api"', $html, 3)[2], $api);
        self::assertStringStartsWith(
            '<fieldset class="caelrik-gantt-depends mb-3"><legend class="form-label small mb-1">Depends on</legend>'
            . '<div class="caelrik-gantt-depends-list">',
            $api[0],
        );
        self::assertStringEndsWith('</div><input type="hidden" name="depends[]" value=""></fieldset>', $api[0]);
        preg_match_all('#value="([a-z0-9]+)"#', $api[0], $values);
        self::assertSame(['release', 'design', 'ui', 'demo'], $values[1]);
        // UI depends on API: checked in its form.
        self::assertStringContainsString(
            'id="plan-change-ui-depends-api" name="depends[]" value="api" checked>',
            $html,
        );
    }

    public function testATaskChangeReadsItsDependencies(): void
    {
        $gantt = Gantt::make('plan');
        $read = static fn (array $depends): ?array => $gantt->taskChange(['start' => '2026-11-03'] + $depends)->depends;

        self::assertNull($read([]));
        self::assertSame([], $read(['depends' => ['']]));
        self::assertSame(['design', 'api'], $read(['depends' => ['', 'design', 'api', 'design']]));
        foreach ([['depends' => 'design'], ['depends' => [['design']]]] as $input) {
            try {
                $read($input);
                self::fail('Accepted ' . json_encode($input));
            } catch (InvalidTaskChange) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testResourcesAreShownAfterTheBarsAndInTheirColumn(): void
    {
        $gantt = Gantt::make('team')->label('Team')->today('2026-11-20')
            ->task('design', 'Design', '2026-11-02', '2026-11-13', resources: [' Ada ', 'Grace', 'Ada', ''])
            ->milestone('demo', 'Demo', '2026-11-16', resources: ['Linus']);
        $html = $gantt->render();

        self::assertStringContainsString('<th scope="col">Depends on</th><th scope="col">Resources</th>', $html);
        self::assertStringContainsString('<td class="caelrik-gantt-resources-cell">Ada, Grace</td>', $html);
        // After the bar (6 px), or after its link circle (16 px) in a changeable chart.
        self::assertStringContainsString('<text class="caelrik-gantt-resources" x="125" y="18">Ada, Grace</text>', $html);
        self::assertStringContainsString('<text class="caelrik-gantt-resources" x="159" y="18">Linus</text>', $html);
        $editable = $gantt->updateUrl('/tasks/{id}')->createUrl('/tasks')->render();
        self::assertStringContainsString('<text class="caelrik-gantt-resources" x="135" y="18">Ada, Grace</text>', $editable);
        self::assertStringContainsString(
            'id="team-change-design-resources" name="resources" value="Ada, Grace" autocomplete="off"'
            . ' aria-describedby="team-change-design-resources-help">',
            $editable,
        );
        self::assertStringContainsString('id="team-add-resources" name="resources" value=""', $editable);
        // A chart where no task has any shows neither the column nor the field.
        self::assertStringNotContainsString('Resources', $this->launch()->updateUrl('/tasks/{id}')->render());

        self::assertSame(['Ada', 'Linus'], $gantt->taskChange(['start' => '2026-11-03', 'resources' => 'Ada, , Linus, Ada'])->resources);
        self::assertNull($gantt->taskChange(['start' => '2026-11-03'])->resources);
        self::assertSame(['Grace'], $gantt->newTask(['name' => 'QA', 'start' => '2026-11-03', 'resources' => ['Grace']])->resources);
        self::assertSame([], $gantt->newTask(['name' => 'QA', 'start' => '2026-11-03'])->resources);
        $this->expectException(InvalidTaskChange::class);
        $gantt->taskChange(['start' => '2026-11-03', 'resources' => str_repeat('x', 101)]);
    }

    public function testPlannedDaysAreUnderTheBarAndInTheirColumn(): void
    {
        $html = Gantt::make('plan')->label('Plan')->today('2026-11-20')
            ->task('design', 'Design', '2026-11-02', '2026-11-13', planned: ['2026-10-28', '2026-11-10'])
            ->task('build', 'Build', '2026-11-16', '2026-11-20', planned: ['2026-11-16', '2026-11-19'])
            ->task('docs', 'Docs', '2026-11-16', '2026-11-18', planned: ['2026-11-16', '2026-11-20'])
            ->milestone('demo', 'Demo', '2026-11-23', planned: '2026-11-23')
            ->render();

        self::assertStringContainsString('<th scope="col">Planned</th>', $html);
        // Its days, and how late it is (not how early).
        self::assertStringContainsString(
            '<td class="caelrik-gantt-planned-cell"><time datetime="2026-10-28">Oct 28, 2026</time> to '
            . '<time datetime="2026-11-10">Nov 10, 2026</time><span class="caelrik-gantt-late">, 3 days late</span></td>',
            $html,
        );
        self::assertStringContainsString('<span class="caelrik-gantt-late">, 1 day late</span>', $html);
        self::assertSame(2, substr_count($html, '<span class="caelrik-gantt-late"></span>'));
        self::assertStringContainsString(
            '<td class="caelrik-gantt-planned-cell"><time datetime="2026-11-23">Nov 23, 2026</time>',
            $html,
        );
        // The timeline starts at the planned day's week (Monday Oct 26); the thin bar is drawn first.
        self::assertStringContainsString('<tr data-task="design" data-planned="2026-10-28 2026-11-10">', $html);
        self::assertMatchesRegularExpression(
            '#<rect class="caelrik-gantt-planned" x="21" y="23" width="138" height="3"></rect><rect class="caelrik-gantt-bar#',
            $html,
        );

        $wrongPlans = [
            static fn () => Gantt::make()->task('a', 'A', '2026-01-01', '2026-01-02', planned: ['2026-01-01']),
            static fn () => Gantt::make()->task('a', 'A', '2026-01-01', '2026-01-02', planned: ['2026-01-03', '2026-01-01']),
        ];
        foreach ($wrongPlans as $wrong) {
            try {
                $wrong();
                self::fail('Accepted a wrong plan.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testAChartWithoutUpdateUrlHasNothingToChange(): void
    {
        $html = $this->launch()->render();

        self::assertStringContainsString('data-caelrik-options="{}"', $html);
        self::assertStringNotContainsString('caelrik-gantt-editable', $html);
        self::assertStringNotContainsString('popover', $html);
        self::assertStringNotContainsString('caelrik-gantt-handle', $html);
        self::assertStringNotContainsString('role="status"', $html);
        self::assertStringNotContainsString('data-name=', $html);
    }

    public function testChangeableTasksHaveHandlesAChangeFormAndTheirOptions(): void
    {
        $gantt = $this->launch()->updateUrl('/tasks/{id}/dates', 'put')->csrf('t<1>', '_csrf', 'X-Token');
        $html = $gantt->render();

        self::assertStringContainsString('class="caelrik-gantt caelrik-gantt-week caelrik-gantt-editable"', $html);
        self::assertStringContainsString('<p class="caelrik-gantt-help">Drag a bar to move its task', $html);
        self::assertStringContainsString(
            '<div class="visually-hidden" role="status" data-caelrik-gantt-status></div>',
            $html,
        );
        self::assertStringContainsString('<th scope="col" class="caelrik-gantt-actions">Change</th>', $html);
        // Each row keeps what it shows, for the script: its name, its progress (none for a milestone).
        self::assertStringContainsString('<tr data-task="design" data-name="Design" data-progress="100">', $html);
        self::assertStringContainsString(
            '<tr class="is-milestone" data-task="release" data-depends="build design" data-name="Release">',
            $html,
        );
        // A bar's ends and its progress triangle (not on a milestone).
        self::assertSame(2, substr_count($html, 'data-edge="start"'));
        self::assertStringContainsString(
            '<rect class="caelrik-gantt-handle" x="-1" y="4" width="6" height="20" data-edge="start"></rect>'
            . '<rect class="caelrik-gantt-handle" x="115" y="4" width="6" height="20" data-edge="end"></rect>'
            . '<polygon class="caelrik-gantt-progress-handle" points="119,21 124,27 114,27" data-edge="progress">',
            $html,
        );

        // The Change button names its task; its form is a popover, sent as a page without JavaScript.
        self::assertStringContainsString('popovertarget="launch-change-build"><svg', $html);
        self::assertStringContainsString('<span class="visually-hidden">Change Build &lt;api&gt;</span>', $html);
        self::assertStringContainsString(
            '<div id="launch-change-build" class="caelrik-gantt-form" popover role="dialog"'
            . ' aria-labelledby="launch-change-build-title"><form action="/tasks/build/dates" method="post"'
            . ' data-task="build">',
            $html,
        );
        self::assertStringContainsString(
            '<input type="hidden" name="_method" value="PUT"><input type="hidden" name="_csrf" value="t&lt;1&gt;">',
            $html,
        );
        self::assertStringContainsString('id="launch-change-build-end" name="end" value="2026-11-27" required>', $html);
        self::assertStringContainsString(
            'id="launch-change-build-progress" name="progress" value="40" min="0" max="100"',
            $html,
        );
        // A milestone has one date, no end and no progress.
        self::assertStringContainsString(
            '<label class="form-label small mb-1" for="launch-change-release-start">Date</label>',
            $html,
        );
        self::assertStringNotContainsString('launch-change-release-end', $html);

        self::assertSame([
            'from' => '2026-11-02',
            'days' => 35,
            'dayWidth' => 10,
            'dateFormat' => 'M j, Y',
            'method' => 'PUT',
            'csrf' => ['token' => 't<1>', 'field' => '_csrf', 'header' => 'X-Token'],
        ], array_diff_key($gantt->toArray(), ['labels' => true]));
        self::assertSame('{task}: {start} to {end}, {progress} done.', $gantt->toArray()['labels']['changed']);
        self::assertArrayHasKey('confirmDelete', $gantt->toArray()['labels']);
    }

    public function testTheChangeFormRenamesAndDeletes(): void
    {
        $html = $this->launch()->updateUrl('/tasks/{id}')->deleteUrl('/tasks/{id}/delete', 'post')->csrf('t')->render();

        // The name first, then the dates.
        self::assertMatchesRegularExpression(
            '#data-task="build"><p class="caelrik-gantt-form-title" id="launch-change-build-title">Change Build &lt;api&gt;</p>'
            . '<input type="hidden" name="_method" value="PATCH"><input type="hidden" name="_token" value="t">'
            . '<div class="mb-2"><label class="form-label small mb-1" for="launch-change-build-name">Name</label>'
            . '<input type="text" class="form-control form-control-sm" id="launch-change-build-name" name="name"'
            . ' value="Build &lt;api&gt;" required maxlength="200" autocomplete="off"></div>#',
            $html,
        );
        // The Delete form, beside the Change form in the popover, sent with POST here.
        self::assertStringContainsString(
            '<button type="submit" class="btn btn-primary btn-sm">Save</button></form>'
            . '<form class="caelrik-gantt-delete" action="/tasks/build/delete" method="post" data-task="build">'
            . '<input type="hidden" name="_token" value="t"><button type="submit" class="btn btn-outline-danger btn-sm caelrik-action-button">',
            $html,
        );
        self::assertStringContainsString('Delete<span class="visually-hidden"> Delete Build &lt;api&gt;</span>', $html);
        self::assertStringNotContainsString('caelrik-gantt-add', $html);
    }

    public function testTheAddFormAndTheRowsANewTaskIsMadeFrom(): void
    {
        $html = $this->launch()->updateUrl('/tasks/{id}')->createUrl('/tasks?project=1&x=<y>')
            ->deleteUrl('/tasks/{id}')->render();

        self::assertStringContainsString(
            '<div class="caelrik-gantt-toolbar"><button type="button" class="btn btn-sm btn-outline-secondary caelrik-action-button caelrik-gantt-add"'
            . ' popovertarget="launch-add">',
            $html,
        );
        self::assertStringContainsString(
            '<form action="/tasks?project=1&amp;x=&lt;y&gt;" method="post" data-caelrik-gantt-add>',
            $html,
        );
        // Its first day: today, within the chart.
        self::assertStringContainsString('id="launch-add-start" name="start" value="2026-11-20" required>', $html);
        self::assertStringContainsString(
            '<input type="checkbox" class="form-check-input" id="launch-add-milestone" name="milestone" value="1">',
            $html,
        );
        // A task's row and a milestone's, for the script, with "__new__" for the id it gets.
        self::assertStringContainsString('<template data-caelrik-gantt-template="task"><tr data-task="__new__" data-name="">', $html);
        self::assertStringContainsString(
            '<template data-caelrik-gantt-template="milestone"><tr class="is-milestone" data-task="__new__" data-name="">',
            $html,
        );
        self::assertStringContainsString('<form action="/tasks/__new__" method="post" data-task="__new__">', $html);
        self::assertSame(2, substr_count($html, 'id="launch-change-__new__"'));
    }

    public function testAddingAndDeletingNeedUpdateUrl(): void
    {
        $this->expectException(LogicException::class);
        $this->launch()->createUrl('/tasks')->render();
    }

    public function testANewTaskIsReadAndChecked(): void
    {
        $gantt = Gantt::make('plan');

        $task = $gantt->newTask(['name' => '  Write the docs ', 'start' => '2026-11-03', 'end' => '2026-11-10', 'progress' => '']);
        self::assertSame(['Write the docs', '2026-11-03', '2026-11-10', null, false], [
            $task->name,
            $task->start->format('Y-m-d'),
            $task->end->format('Y-m-d'),
            $task->progress,
            $task->milestone,
        ]);
        // A milestone: one day, no progress, whatever else was sent.
        $milestone = $gantt->newTask([
            'name' => 'Release', 'start' => '2026-11-30', 'end' => '2026-12-04', 'progress' => '20', 'milestone' => '1',
        ]);
        self::assertSame(['2026-11-30', '2026-11-30', null, true], [
            $milestone->start->format('Y-m-d'),
            $milestone->end->format('Y-m-d'),
            $milestone->progress,
            $milestone->milestone,
        ]);

        $refused = [
            ['start' => '2026-11-03'],
            ['name' => '   ', 'start' => '2026-11-03'],
            ['name' => str_repeat('x', 201), 'start' => '2026-11-03'],
            ['name' => 'A', 'start' => '2026-11-10', 'end' => '2026-11-03'],
        ];
        foreach ($refused as $input) {
            try {
                $gantt->newTask($input);
                self::fail('Accepted ' . json_encode($input));
            } catch (InvalidTaskChange) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function testATaskChangeIsReadAndChecked(): void
    {
        $gantt = Gantt::make('plan')->labels(['invalid' => 'Check the dates.']);

        $change = $gantt->taskChange(['start' => '2026-11-03', 'end' => '2026-11-10', 'progress' => '40']);
        self::assertSame(['2026-11-03', '2026-11-10', 40], [
            $change->start->format('Y-m-d'),
            $change->end->format('Y-m-d'),
            $change->progress,
        ]);
        // A milestone sends its date only; a task may have no progress.
        $milestone = $gantt->taskChange(['start' => '2026-11-30', 'progress' => '']);
        self::assertSame(['2026-11-30', '2026-11-30', null], [
            $milestone->start->format('Y-m-d'),
            $milestone->end->format('Y-m-d'),
            $milestone->progress,
        ]);
        // No name from a drag; a trimmed name from the Change form.
        self::assertNull($change->name);
        self::assertSame('Design v2', $gantt->taskChange(['name' => ' Design v2 ', 'start' => '2026-11-03'])->name);

        $refused = [
            [],
            ['start' => '2026-02-30'],
            ['start' => ['2026-11-03']],
            ['start' => '2026-11-10', 'end' => '2026-11-03'],
            ['start' => '2026-11-03', 'progress' => '101'],
            ['start' => '2026-11-03', 'progress' => '-1'],
            ['start' => '2026-11-03', 'progress' => '4.5'],
            ['name' => '', 'start' => '2026-11-03'],
        ];
        foreach ($refused as $input) {
            try {
                $gantt->taskChange($input);
                self::fail('Accepted ' . json_encode($input));
            } catch (InvalidTaskChange $error) {
                self::assertSame(['message' => 'Check the dates.'], $error->toArray());
            }
        }
    }

    #[DataProvider('invalidConfigurations')]
    public function testInvalidConfigurationsAreRefused(callable $configure): void
    {
        $this->expectException(InvalidArgumentException::class);
        $configure();
    }
}
