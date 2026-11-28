<?php

declare(strict_types=1);

namespace Caelrik\Ui\Tests\Components;

use Caelrik\Ui\Components\Grid;
use Caelrik\Ui\Components\Grid\Column;
use Caelrik\Ui\Components\Grid\Editor;
use Caelrik\Ui\Data\InvalidNewRow;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\TestCase;

final class GridAddRowsTest extends TestCase
{
    private function grid(): Grid
    {
        return Grid::make('members')
            ->column('id', 'ID', static fn (Column $c) => $c->hidden())
            ->column('name', 'Name', static fn (Column $c) => $c->editable(Editor::text(10)->required()))
            ->column('role', 'Role', static fn (Column $c) => $c->editable(Editor::select(['eng' => 'Engineer', 'dir' => 'Director'])))
            ->column('remote', 'Remote', static fn (Column $c) => $c->editable(Editor::boolean()))
            ->column('salary', 'Salary', static fn (Column $c) => $c->editable(Editor::number(0, 1000)))
            ->column('email')
            ->inlineEdit('/members/{id}')
            ->addRows('/members')
            ->csrf('t0k3n');
    }

    /**
     * @param array<string, mixed> $input
     */
    private function refusal(array $input): InvalidNewRow
    {
        try {
            $this->grid()->newRow($input);
        } catch (InvalidNewRow $refusal) {
            return $refusal;
        }
        self::fail('The new row was accepted.');
    }

    public function testRendersAnAddRowButtonHiddenUntilTheGridRuns(): void
    {
        $html = $this->grid()->render();

        self::assertStringContainsString(
            '<div class="caelrik-grid-add-bar mb-3" hidden><button type="button" class="btn btn-primary btn-sm'
            . ' caelrik-grid-add" data-caelrik-grid-add="members"><span aria-hidden="true">+</span> Add row</button></div>'
            . '<table id="members"',
            $html,
        );
    }

    public function testPassesTheAddUrlMethodAndLabelsToTheBrowser(): void
    {
        $options = $this->grid()->addRows('/teams/1/members', 'put')->labels(['add' => 'Ajouter'])->toArray();

        self::assertSame('/teams/1/members', $options['add']['url']);
        self::assertSame('PUT', $options['add']['method']);
        self::assertSame('Ajouter', $options['add']['labels']['add']);
        self::assertSame(
            ['add', 'newRow', 'saveRow', 'cancelRow', 'added', 'addFailed'],
            array_keys($options['add']['labels']),
        );
        self::assertSame('t0k3n', $options['edit']['csrf']['token']);
    }

    public function testAGridWithoutAddRowsHasNoButtonAndNoOption(): void
    {
        $grid = $this->grid();
        $plain = Grid::make('members')
            ->column('id', 'ID', static fn (Column $c) => $c->hidden())
            ->column('name', 'Name', static fn (Column $c) => $c->editable(Editor::text()))
            ->inlineEdit('/members/{id}');

        self::assertStringNotContainsString('caelrik-grid-add', $plain->render());
        self::assertArrayNotHasKey('add', $plain->toArray());
        self::assertArrayHasKey('add', $grid->toArray());
    }

    public function testNeedsInlineEditing(): void
    {
        $grid = Grid::make('members')->column('name')->addRows('/members');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Grid "members" adds rows with its inline editors: call inlineEdit() too');
        $grid->render();
    }

    public function testNeedsInlineEditingForItsOptionsToo(): void
    {
        $this->expectException(LogicException::class);
        Grid::make('members')->column('name')->addRows('/members')->toArray();
    }

    public function testRefusesAMethodOtherThanPostPutOrPatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('New rows are sent with POST, PUT or PATCH, not DELETE.');
        $this->grid()->addRows('/members', 'delete');
    }

    public function testReadsTheEditableColumnsTypedByTheirEditors(): void
    {
        $row = $this->grid()->newRow(['values' => [
            'name' => '  Ada  ', 'role' => 'dir', 'remote' => '1', 'salary' => '12.5',
            'email' => 'not editable', 'id' => '99', 'password' => 'never',
        ]]);

        self::assertSame(['name' => 'Ada', 'role' => 'dir', 'remote' => true, 'salary' => 12.5], $row->values);
    }

    public function testAnEmptyOptionalValueIsNull(): void
    {
        $row = $this->grid()->newRow(['values' => ['name' => 'Ada', 'role' => '', 'remote' => '0', 'salary' => '']]);

        self::assertSame(['name' => 'Ada', 'role' => null, 'remote' => false, 'salary' => null], $row->values);
    }

    public function testRefusesEveryBadValueAtOnce(): void
    {
        $refusal = $this->refusal(['values' => ['name' => '', 'role' => 'ceo', 'remote' => '0', 'salary' => '2000']]);

        self::assertSame([
            'name' => 'Enter a value.',
            'role' => 'Enter a valid value.',
            'salary' => 'Enter 1000 or less.',
        ], $refusal->errors);
        self::assertSame([
            'message' => 'Enter a value.',
            'errors' => [
                'name' => ['Enter a value.'],
                'role' => ['Enter a valid value.'],
                'salary' => ['Enter 1000 or less.'],
            ],
        ], $refusal->toArray());
    }

    public function testMissingOrMalformedValuesAreRefusedAsEmpty(): void
    {
        // A yes/no editor is always required: Yes or No.
        $empty = ['name' => 'Enter a value.', 'remote' => 'Enter a value.'];
        self::assertSame($empty, $this->refusal([])->errors);
        self::assertSame($empty, $this->refusal(['values' => 'name=Ada'])->errors);
        self::assertSame(
            ['name' => 'Enter a valid value.'],
            $this->refusal(['values' => ['name' => ['Ada'], 'remote' => '1']])->errors,
        );
    }

    public function testTranslatesItsMessages(): void
    {
        try {
            $this->grid()->labels(['required' => 'Obligatoire.'])->newRow(['values' => ['name' => '']]);
            self::fail('The new row was accepted.');
        } catch (InvalidNewRow $refusal) {
            self::assertSame('Obligatoire.', $refusal->getMessage());
        }
    }

    public function testAnswersWithTheSavedRowAndAMessage(): void
    {
        $row = $this->grid()->newRow(['values' => ['name' => 'Ada', 'remote' => '1']]);

        self::assertSame(['data' => ['name' => 'Ada', 'role' => null, 'remote' => true, 'salary' => null]], $row->answer());
        self::assertSame(
            ['data' => ['id' => 7, 'name' => 'Ada'], 'message' => 'Ada joined.'],
            $row->answer(['id' => 7, 'name' => 'Ada'], 'Ada joined.'),
        );
    }
}
