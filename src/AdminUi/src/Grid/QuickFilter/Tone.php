<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\AdminUi\Grid\QuickFilter;

/**
 * Tones available for the dot of a quick filter tab: the colors of the Shadcn Admin UI palette, aliases included.
 */
final class Tone
{
    public const BLUE = 'blue';

    public const AZURE = 'azure';

    public const INDIGO = 'indigo';

    public const PURPLE = 'purple';

    public const PINK = 'pink';

    public const RED = 'red';

    public const ORANGE = 'orange';

    public const YELLOW = 'yellow';

    public const LIME = 'lime';

    public const GREEN = 'green';

    public const TEAL = 'teal';

    public const CYAN = 'cyan';

    public const GRAY = 'gray';

    public const GREY = 'grey';

    public const BROWN = 'brown';

    public const SUCCESS = 'success';

    public const DANGER = 'danger';

    public const WARNING = 'warning';

    public const INFO = 'info';

    public const PRIMARY = 'primary';

    public const SECONDARY = 'secondary';

    public const MUTED = 'muted';

    public const DARK = 'dark';

    public const BODY = 'body';

    public const BLACK = 'black';

    public const ALL = [
        self::BLUE,
        self::AZURE,
        self::INDIGO,
        self::PURPLE,
        self::PINK,
        self::RED,
        self::ORANGE,
        self::YELLOW,
        self::LIME,
        self::GREEN,
        self::TEAL,
        self::CYAN,
        self::GRAY,
        self::GREY,
        self::BROWN,
        self::SUCCESS,
        self::DANGER,
        self::WARNING,
        self::INFO,
        self::PRIMARY,
        self::SECONDARY,
        self::MUTED,
        self::DARK,
        self::BODY,
        self::BLACK,
    ];

    /**
     * The tone itself, null when it is unknown.
     */
    public static function normalize(?string $tone): ?string
    {
        return null !== $tone && \in_array($tone, self::ALL, true) ? $tone : null;
    }
}
