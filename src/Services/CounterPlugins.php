<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Models\Server;
use Throwable;

/**
 * Player counters of other plugins. A plugin that can count the players of games Toolkit cannot ask itself tags one
 * object 'simplify.toolkit.player-counts' in the container, with:
 *
 * - id(): string                    a fixed name of its own: a-z, 0-9 and "-", at most 24 characters
 * - label(): string                 the name admins see under Simplify › Toolkit › Player counts
 * - supports(Server $server): bool  whether it can count this server, read from the server's own data, without a
 *                                   network request
 * - count(Server $server): array    the answer: online (bool), players (int), max (int or null), names (list of
 *                                   strings, optional), version (string, optional). online false when the game says it
 *                                   is offline; [] when there was no valid response
 *
 * The object needs nothing of Toolkit, so the plugin works without it. Toolkit uses a counter by itself for a server
 * it cannot count, and an admin can choose it, or switch it off, per egg. Toolkit keeps the answer, catches every
 * error and cleans what comes back. Names are taken along and never shown on a card or in the public server list.
 */
final class CounterPlugins
{
    public const TAG = 'simplify.toolkit.player-counts';

    /** The start of an egg's protocol that names a counter: "plugin:" and the counter's id. */
    public const PREFIX = 'plugin:';

    /** @var array<string, object>|null */
    private static ?array $all = null;

    /** @return array<string, object> the registered counters by id */
    public static function all(): array
    {
        if (self::$all === null) {
            self::$all = [];
            try {
                foreach (app()->tagged(self::TAG) as $counter) {
                    $id = self::idOf($counter);
                    if ($id !== '' && ! isset(self::$all[$id])) {
                        self::$all[$id] = $counter;
                    }
                }
            } catch (Throwable $error) {
                report($error);
            }
        }

        return self::$all;
    }

    /** @return array<string, string> the counters' names by id, for the settings */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::all() as $id => $counter) {
            try {
                $label = self::text((string) $counter->label(), 60);
            } catch (Throwable) {
                $label = '';
            }
            $labels[$id] = $label === '' ? $id : $label;
        }

        return $labels;
    }

    /** The counter an egg's protocol names ("plugin:<id>"); null for any other protocol or when it is not installed. */
    public static function named(string $protocol): ?object
    {
        return self::isChoice($protocol) ? (self::all()[substr($protocol, strlen(self::PREFIX))] ?? null) : null;
    }

    /** Whether a protocol names a counter of another plugin, installed or not. */
    public static function isChoice(string $protocol): bool
    {
        return preg_match('/^'.self::PREFIX.'[a-z0-9][a-z0-9-]{0,23}$/', $protocol) === 1;
    }

    /** The first counter that says it can count the server; null when none does. */
    public static function for(Server $server): ?object
    {
        foreach (self::all() as $counter) {
            try {
                if ($counter->supports($server) === true) {
                    return $counter;
                }
            } catch (Throwable $error) {
                report($error);
            }
        }

        return null;
    }

    /**
     * The counter's answer for the server, cleaned: players and the rest, ['online' => false] when the game says it is
     * offline, [] when there was no valid response or the counter failed.
     *
     * @return array{players: int, max_players: int|null, version: string, names: list<string>}|array{online: false}|array{}
     */
    public static function ask(object $counter, Server $server): array
    {
        try {
            return self::clean($counter->count($server));
        } catch (Throwable $error) {
            report($error);

            return [];
        }
    }

    /**
     * What a counter gave, with only what Toolkit takes: whole numbers from 0 to 99999, text without control
     * characters and cut short, at most 100 names. Anything that is not a valid answer is [].
     *
     * @return array{players: int, max_players: int|null, version: string, names: list<string>}|array{online: false}|array{}
     */
    public static function clean(mixed $answer): array
    {
        if (! is_array($answer) || ! is_bool($answer['online'] ?? null)) {
            return [];
        }
        if ($answer['online'] === false) {
            return ['online' => false];
        }
        $players = self::number($answer['players'] ?? null);
        if ($players === null) {
            return [];
        }
        $names = [];
        foreach (is_array($answer['names'] ?? null) ? array_slice($answer['names'], 0, 100) : [] as $name) {
            $name = is_string($name) ? self::text($name, 64) : '';
            if ($name !== '') {
                $names[] = $name;
            }
        }
        $max = self::number($answer['max'] ?? null);

        return [
            'players' => $players,
            'max_players' => $max !== null && $max > 0 ? $max : null,
            'version' => is_string($answer['version'] ?? null) ? self::text($answer['version'], 60) : '',
            'names' => $names,
        ];
    }

    /** For tests: forget the counters read from the container. */
    public static function forget(): void
    {
        self::$all = null;
    }

    private static function idOf(mixed $counter): string
    {
        if (! is_object($counter)) {
            return '';
        }
        foreach (['id', 'label', 'supports', 'count'] as $method) {
            if (! method_exists($counter, $method)) {
                return '';
            }
        }
        try {
            $id = $counter->id();
        } catch (Throwable) {
            return '';
        }

        return is_string($id) && self::isChoice(self::PREFIX.$id) ? $id : '';
    }

    private static function number(mixed $value): ?int
    {
        return is_int($value) && $value >= 0 && $value <= 99999 ? $value : null;
    }

    private static function text(string $value, int $length): string
    {
        return mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]|§./u', '', mb_scrub($value, 'UTF-8'))), 0, $length);
    }
}
