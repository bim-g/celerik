<?php

declare(strict_types=1);

namespace Caelrik\Ui\Components;

use Caelrik\Ui\Component;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;
use InvalidArgumentException;
use LogicException;
use Stringable;

/**
 * Panels that open and close under their headings (the WAI-ARIA accordion; the Telerik
 * PanelBar): a FAQ, a settings page in sections, filters in a sidebar.
 *
 * Each heading holds a button (aria-expanded) that shows or hides its panel, a region named
 * by the heading. One panel is open at a time, unless multiple(); Up, Down, Home and End move
 * between the headings. Without JavaScript, every panel is shown.
 *
 *     Accordion::make('faq')
 *         ->panel('Shipping', 'We ship within two days.', open: true, icon: 'truck')
 *         ->panel('Returns', Html::raw('<p>Thirty days, <a href="/returns">free</a>.</p>'));
 */
final class Accordion extends Component
{
    /** @var list<array{title: string, content: string|Stringable, open: bool, icon: string|Stringable|null}> */
    private array $panels = [];

    private bool $multiple = false;
    private int $headingLevel = 3;

    public static function name(): string
    {
        return 'accordion';
    }

    /**
     * Adds a panel. An accordion needs one at least: render() throws a LogicException without.
     *
     * @param string $title Its heading, which holds the button that opens it.
     * @param string|Stringable $content A component, or Html::raw(); a string is escaped text.
     * @param bool $open True: open at first.
     * @param string|Stringable|null $icon Before the title: a Bootstrap icon's name ('truck'), an Icon,
     *     HTML you trust, or null for none.
     */
    public function panel(
        string $title,
        string|Stringable $content,
        bool $open = false,
        string|Stringable|null $icon = null,
    ): self {
        $this->panels[] = ['title' => $title, 'content' => $content, 'open' => $open, 'icon' => $icon];

        return $this;
    }

    /**
     * Lets panels open and close on their own; by default, opening one closes the others.
     *
     * @param bool $multiple True to let several be open.
     */
    public function multiple(bool $multiple = true): self
    {
        $this->multiple = $multiple;

        return $this;
    }

    /**
     * The headings' level.
     *
     * @param int $level 2 to 6; 3 by default: one below the heading above the accordion.
     * @throws InvalidArgumentException When $level is outside 2 to 6.
     */
    public function headingLevel(int $level): self
    {
        if ($level < 2 || $level > 6) {
            throw new InvalidArgumentException('An accordion heading is h2 to h6.');
        }
        $this->headingLevel = $level;

        return $this;
    }

    public function toArray(): array
    {
        return $this->multiple ? ['multiple' => true] : [];
    }

    public function render(): string
    {
        if ($this->panels === []) {
            throw new LogicException(sprintf('Accordion "%s" has no panels.', $this->id));
        }
        $html = '';
        foreach ($this->panels as $index => $panel) {
            $button = $this->id . '-button-' . ($index + 1);
            $region = $this->id . '-panel-' . ($index + 1);
            // Without JavaScript every panel is shown: the buttons say so until the script
            // sets each panel's own state.
            $heading = Html::tag('h' . $this->headingLevel, ['class' => 'accordion-header'], Html::tag('button', [
                'type' => 'button',
                'class' => 'accordion-button',
                'id' => $button,
                'aria-expanded' => 'true',
                'aria-controls' => $region,
            ], Icon::beside(Icon::from($panel['icon']), Html::escape($panel['title']))));
            $body = Html::tag('div', [
                'class' => 'accordion-collapse',
                'id' => $region,
                'role' => 'region',
                'aria-labelledby' => $button,
                'data-open' => $panel['open'] ? 'true' : 'false',
            ], Html::tag('div', ['class' => 'accordion-body'], Html::content($panel['content'])));
            $html .= Html::tag('div', ['class' => 'accordion-item'], $heading . $body);
        }

        return Html::tag('div', $this->rootAttributes(['accordion', 'caelrik-accordion']), $html);
    }
}
