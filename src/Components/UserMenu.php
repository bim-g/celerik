<?php

declare(strict_types=1);

namespace Caelrik\Ui\Components;

use Caelrik\Ui\Component;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;
use Caelrik\Ui\Support\Url;
use LogicException;
use Stringable;

/**
 * The signed-in user's menu, in an app bar: their name and picture (or initials), and
 * links such as Profile, plus actions such as Sign out (an Action::request()).
 *
 * It is a disclosure (<details>), not an ARIA menu: it opens and closes without
 * JavaScript, and its links are read and reached as links. With JavaScript, Escape closes
 * it and returns focus to its button, and it closes when focus or a click leaves it.
 *
 *     UserMenu::make('account')->user('Ada Lovelace', 'ada@example.com', '/avatars/ada.jpg')
 *         ->link('Profile', '/profile')->link('Settings', '/settings')
 *         ->divider()->action(Action::request('logout', 'Sign out', '/logout')->csrf($token));
 */
final class UserMenu extends Component
{
    private string $userName = '';
    private ?string $detail = null;
    private ?string $avatar = null;

    /** @var list<array{type: string, label?: string, url?: string, icon?: string|Stringable|null, action?: Action}> */
    private array $items = [];

    public static function name(): string
    {
        return 'usermenu';
    }

    /**
     * The user's name, a detail under it in the menu (e.g. their e-mail), and their picture's
     * URL (relative, http or https; otherwise their initials are shown).
     */
    public function user(string $name, ?string $detail = null, ?string $avatar = null): self
    {
        $this->userName = $name;
        $this->detail = $detail;
        $this->avatar = $avatar === null ? null : Url::safe($avatar);

        return $this;
    }

    /**
     * @param string|Stringable|null $icon Before the label: a Bootstrap icon's name, an Icon,
     *                                     or trusted HTML (an action has its own: Action::icon()).
     */
    public function link(string $label, string $url, string|Stringable|null $icon = null): self
    {
        $this->items[] = ['type' => 'link', 'label' => $label, 'url' => $url, 'icon' => $icon];

        return $this;
    }

    /**
     * An action in the menu, e.g. Sign out: Action::request('logout', 'Sign out', '/logout').
     */
    public function action(Action $action): self
    {
        $this->items[] = ['type' => 'action', 'action' => $action];

        return $this;
    }

    public function divider(): self
    {
        $this->items[] = ['type' => 'divider'];

        return $this;
    }

    public function toArray(): array
    {
        return [];
    }

    public function render(): string
    {
        if ($this->userName === '') {
            throw new LogicException(sprintf('User menu "%s" has no user(): name the signed-in user.', $this->id));
        }

        $picture = $this->avatar !== null
            ? Html::tag('img', ['class' => 'caelrik-usermenu-avatar', 'src' => $this->avatar, 'alt' => ''])
            : Html::tag(
                'span',
                ['class' => 'caelrik-usermenu-avatar caelrik-usermenu-initials', 'aria-hidden' => 'true'],
                Html::escape(self::initials($this->userName)),
            );
        $summary = Html::tag('summary', ['class' => 'btn caelrik-usermenu-toggle'], $picture . Html::tag(
            'span',
            ['class' => 'caelrik-usermenu-name'],
            Html::escape($this->userName),
        ));

        $items = '';
        foreach ($this->items as $item) {
            $items .= match ($item['type']) {
                'divider' => Html::tag('li', ['class' => 'caelrik-usermenu-divider', 'aria-hidden' => 'true'], ''),
                'action' => Html::tag('li', [], $item['action']->render()),
                default => Html::tag('li', [], Html::tag('a', [
                    'class' => 'caelrik-usermenu-item',
                    'href' => $item['url'],
                ], Icon::beside(Icon::from($item['icon'] ?? null), Html::escape($item['label'])))),
            };
        }
        $detail = $this->detail === null
            ? ''
            : Html::tag('p', ['class' => 'caelrik-usermenu-detail'], Html::escape($this->detail));
        $panel = Html::tag('div', ['class' => 'caelrik-usermenu-panel'], $detail . Html::tag(
            'ul',
            ['class' => 'list-unstyled mb-0'],
            $items,
        ));

        return Html::tag('details', $this->rootAttributes(['caelrik-usermenu']), $summary . $panel);
    }

    /**
     * "Ada Lovelace" → "AL"; one letter for one name.
     */
    private static function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];
        $first = mb_substr($words[0] ?? '', 0, 1);
        $last = count($words) > 1 ? mb_substr((string) end($words), 0, 1) : '';

        return mb_strtoupper($first . $last);
    }
}
