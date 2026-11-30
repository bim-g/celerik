<?php

declare(strict_types=1);

namespace Caelrik\Ui\Support;

use Closure;
use Composer\InstalledVersions;
use InvalidArgumentException;
use Stringable;

/**
 * An icon, written inline as SVG: by default one of the Bootstrap Icons (MIT,
 * https://icons.getbootstrap.com), by its name ('pencil', 'trash3', 'house-door').
 *
 *     Action::link('edit', 'Edit', '/members/{id}/edit')->icon('pencil')
 *     Navigation::make('main')->item('Dashboard', '/', icon: 'speedometer2')
 *     echo Icon::make('check-circle-fill', 'Paid');
 *
 * The icon takes the text's color and size (1em), and needs no stylesheet or font. Without a
 * label it is decorative (aria-hidden), as next to a text; with one, it is an image named by it.
 *
 * Another icon set is registered by its prefix, then used as 'prefix:name':
 *
 *     Icon::register('fa', fn (string $name): string => '<i class="fa-solid fa-' . $name . '"></i>');
 *     Action::link('edit', 'Edit', '/edit')->icon('fa:pen');
 */
final class Icon implements Stringable
{
    /** @var array<string, Closure(string): (string|Stringable)> */
    private static array $sets = [];

    private static ?string $directory = null;

    /** @var array<string, string> The SVG of each Bootstrap icon already read. */
    private static array $svg = [];

    /** @var list<string> */
    private array $classes = [];

    private function __construct(
        private readonly string $name,
        private readonly ?string $label,
    ) {
    }

    /**
     * @param string $name A Bootstrap icon's name ('pencil', or 'bi-pencil'), or 'prefix:name'
     *                     for a registered set.
     * @param string|null $label The icon's accessible name, when it stands for a text that is
     *                           not shown. Without it the icon is hidden from screen readers.
     */
    public static function make(string $name, ?string $label = null): self
    {
        if (trim($name) === '') {
            throw new InvalidArgumentException('An icon needs a name.');
        }

        return new self(trim($name), $label === null || trim($label) === '' ? null : $label);
    }

    /**
     * An icon given to a component: a name, an Icon, or HTML you trust (Html::raw()); null
     * for none.
     */
    public static function from(string|Stringable|null $icon): self|RawHtml|null
    {
        return match (true) {
            $icon === null, $icon instanceof self => $icon,
            is_string($icon) => self::make($icon),
            default => Html::raw((string) $icon),
        };
    }

    /**
     * A component's text with its icon (none: the text alone), at the start or the end. The
     * icon is decorative: the text names the control. $text is HTML (escaped by the caller).
     */
    public static function beside(self|RawHtml|null $icon, string $text, string $position = 'start'): string
    {
        if ($icon === null) {
            return $text;
        }
        $end = Icon::position($position) === 'end';
        $html = self::html($icon, $text === '' ? null : 'caelrik-icon-' . $position);

        return $end ? $text . $html : $html . $text;
    }

    /**
     * An icon's HTML, with a class: an Icon's SVG, or trusted HTML in a decorative span.
     */
    public static function html(self|RawHtml $icon, ?string $class = null): string
    {
        if ($icon instanceof self) {
            return ($class === null ? $icon : $icon->addClass($class))->render();
        }

        $attributes = ['class' => Html::classes(['caelrik-icon', $class]), 'aria-hidden' => 'true'];

        return Html::tag('span', $attributes, (string) $icon);
    }

    /**
     * Checks an icon's position: 'start' (before the text) or 'end'.
     */
    public static function position(string $position): string
    {
        if (!in_array($position, ['start', 'end'], true)) {
            throw new InvalidArgumentException(sprintf('Icon position "%s": use start or end.', $position));
        }

        return $position;
    }

    /**
     * Registers an icon set: `$render` returns the HTML of the icon named after 'prefix:'.
     * Its HTML is trusted, and should be hidden from screen readers (aria-hidden="true").
     *
     * @param Closure(string): (string|Stringable) $render
     */
    public static function register(string $prefix, Closure $render): void
    {
        if (preg_match('/^[a-z][a-z0-9-]*$/', $prefix) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Icon set prefix "%s": lowercase letters, digits and hyphens.',
                $prefix,
            ));
        }
        self::$sets[$prefix] = $render;
    }

    /**
     * The folder of the Bootstrap Icons' SVG files, when they are not installed with
     * Composer (twbs/bootstrap-icons). null finds them in Composer's packages again.
     */
    public static function directory(?string $directory): void
    {
        self::$directory = $directory === null ? null : rtrim($directory, '/\\');
        self::$svg = [];
    }

    /**
     * Forgets the registered sets and the folder (for tests).
     */
    public static function reset(): void
    {
        self::$sets = [];
        self::directory(null);
    }

    /**
     * A class on the icon, as 'me-2' or 'text-success'.
     */
    public function addClass(string $class): self
    {
        $icon = clone $this;
        $icon->classes[] = $class;

        return $icon;
    }

    public function render(): string
    {
        $colon = strpos($this->name, ':');
        if ($colon !== false) {
            $prefix = substr($this->name, 0, $colon);
            if (!isset(self::$sets[$prefix])) {
                throw new InvalidArgumentException(sprintf(
                    'Unknown icon set "%s" (icon "%s"): register it with Icon::register().',
                    $prefix,
                    $this->name,
                ));
            }
            $html = (string) (self::$sets[$prefix])(substr($this->name, $colon + 1));

            return Html::tag('span', [
                'class' => Html::classes(['caelrik-icon', ...$this->classes]),
                'role' => $this->label === null ? null : 'img',
                'aria-label' => $this->label,
                'aria-hidden' => $this->label === null ? 'true' : null,
            ], $html);
        }

        $svg = self::svg(str_starts_with($this->name, 'bi-') ? substr($this->name, 3) : $this->name);
        $attributes = Html::attributes([
            'xmlns' => 'http://www.w3.org/2000/svg',
            'viewBox' => '0 0 16 16',
            'width' => '1em',
            'height' => '1em',
            'fill' => 'currentColor',
            'class' => Html::classes(['bi', 'caelrik-icon', ...$this->classes]),
            'focusable' => 'false',
            'role' => $this->label === null ? null : 'img',
            'aria-hidden' => $this->label === null ? 'true' : null,
        ]);
        $title = $this->label === null ? '' : Html::tag('title', [], Html::escape($this->label));

        return '<svg' . $attributes . '>' . $title . $svg . '</svg>';
    }

    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * The inside of a Bootstrap icon's SVG file (its paths).
     */
    private static function svg(string $name): string
    {
        if (isset(self::$svg[$name])) {
            return self::$svg[$name];
        }
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $name) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a Bootstrap icon name.', $name));
        }
        $file = self::folder() . '/' . $name . '.svg';
        $content = is_file($file) ? file_get_contents($file) : false;
        if ($content === false || preg_match('/<svg[^>]*>(.*)<\/svg>/s', $content, $match) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Unknown Bootstrap icon "%s": see https://icons.getbootstrap.com for the names.',
                $name,
            ));
        }

        return self::$svg[$name] = trim((string) preg_replace('/>\s+</', '><', $match[1]));
    }

    private static function folder(): string
    {
        if (self::$directory !== null) {
            return self::$directory;
        }
        $path = class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('twbs/bootstrap-icons')
            ? InstalledVersions::getInstallPath('twbs/bootstrap-icons')
            : null;
        if ($path === null) {
            throw new InvalidArgumentException(
                'Bootstrap Icons are not installed: run composer require twbs/bootstrap-icons, '
                . 'or give their folder with Icon::directory().',
            );
        }

        return self::$directory = rtrim($path, '/\\') . '/icons';
    }
}
