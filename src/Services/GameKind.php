<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Models\Server;

/**
 * Which automatic player count fits a server, read from its egg only (no call to the server): by the Steam app id
 * first, then the egg's tags, features and variables, and the egg's name last, because an admin can rename an egg.
 * Also what is known to be wrong in a game's own answer (settle()).
 */
final class GameKind
{
    public const JAVA = 'minecraft_java';

    public const BEDROCK = 'minecraft_bedrock';

    public const FIVEM = 'fivem';

    public const PALWORLD = 'palworld';

    public const ARK_ASCENDED = 'ark_ascended';

    public const FACTORIO = 'factorio';

    public const STEAM = 'steam';

    private const APPS = ['2394010' => self::PALWORLD, '2430930' => self::ARK_ASCENDED];

    private const VALHEIM = '896660';

    private const THE_FRONT = '2334200';

    /** Egg variables that hold the most players a server takes, in the order they are tried. */
    private const MAX_VARIABLES = ['MAX_PLAYERS', 'MAXPLAYERS', 'SERVER_MAX_PLAYERS', 'SERVER_MAXPLAYERS', 'MAX_SLOTS', 'SERVER_SLOTS', 'SLOTS', 'NUM_PLAYERS', 'PLAYER_COUNT', 'SERVER_PLAYERS', 'PLAYERS'];

    /**
     * @param  list<string>  $tags  the egg's tags, such as "minecraft" or "source"
     * @param  list<string>  $features  the egg's features, such as "eula" or "steam_disk_space"
     * @param  array<string, string>  $variables  the server's variables by env name
     * @param  string  $startup  the server's start command
     * @return string one of the constants, or '' when Toolkit has no automatic count for the egg
     */
    public static function of(string $eggName, array $tags, array $features, array $variables, string $startup = ''): string
    {
        $egg = strtolower($eggName);
        $tags = array_map('strtolower', array_map('strval', $tags));
        $app = trim($variables['SRCDS_APPID'] ?? '');
        if (isset(self::APPS[$app])) {
            return self::APPS[$app];
        }
        // Bedrock first: most Bedrock eggs carry the tag "minecraft" too, and GoMint and Waterdog PE the feature "eula".
        $javaName = preg_match('/paper|purpur|spigot|bukkit|folia|fabric|forge|quilt/', $egg) === 1;
        if (in_array('bedrock', $tags, true) || preg_match('/bedrock|pocketmine|nukkit|gomint|waterdog\s?pe/', $egg) === 1
            || (str_contains($egg, 'geyser') && ! $javaName)) {
            return self::BEDROCK;
        }
        // A Steam game is never Minecraft, whatever its name holds ("Arma Reforger" and "Citadel: Forged with Fire" hold
        // "forge"). A Java server with Geyser beside it (Purpur-Geyser-Floodgate) answers the Java ping for all players.
        $steam = GameStatus::isSteamGame($features, $variables) && ! in_array('eula', $features, true);
        if (! $steam && (ServerKind::of($eggName, $features, $variables)['minecraft'] || in_array('minecraft', $tags, true) || (str_contains($egg, 'geyser') && $javaName))) {
            return self::JAVA;
        }
        if (array_key_exists('FIVEM_LICENSE', $variables) || array_key_exists('CFX_LICENSE', $variables) || preg_match('/\b(five\s?m|red\s?m)\b/', $egg) === 1) {
            return self::FIVEM;
        }
        if (in_array('factorio', $tags, true) || array_key_exists('FACTORIO_VERSION', $variables) || str_contains($egg, 'factorio')) {
            return self::FACTORIO;
        }
        // A Source or GoldSrc game without an app id in its egg still starts srcds or hlds (Garry's Mod - Reworked).
        if ($steam || GameStatus::isSteamGame($features, $variables) || in_array('source', $tags, true) || preg_match('/\b(srcds|hlds)_(run|linux)\b/', $startup) === 1) {
            return self::STEAM;
        }

        return '';
    }

    public static function forServer(Server $server): string
    {
        return self::of((string) $server->egg->name, (array) $server->egg->tags, (array) ($server->egg->features ?? []), GameStatus::variables($server), (string) $server->startup);
    }

    /**
     * An answer with what is known to be wrong in it put right; [] when the count itself cannot be trusted.
     * Valheim with crossplay always says 0 players, so that 0 is not shown. The most players comes from the egg
     * variable when the game gives none, when it always gives the same number (The Front: 200) or when the answer
     * cannot hold it (Steam's query stops at 255).
     *
     * @param  array<string, mixed>  $answer
     * @param  array<string, string>  $variables
     * @return array<string, mixed>
     */
    public static function settle(array $answer, array $variables): array
    {
        if ($answer === [] || ! isset($answer['players'])) {
            return $answer;
        }
        $app = trim($variables['SRCDS_APPID'] ?? '');
        $crossplay = in_array(strtolower(trim($variables['ENABLE_CROSSPLAY'] ?? '')), ['1', 'true'], true);
        if ($app === self::VALHEIM && $crossplay && (int) $answer['players'] === 0) {
            return [];
        }
        $own = self::maxPlayers($variables);
        $given = (int) ($answer['max_players'] ?? 0);
        if ($own > 0 && ($given === 0 || $app === self::THE_FRONT || ($given === 255 && $own > 255))) {
            $answer['max_players'] = $own;
        }

        return $answer;
    }

    /**
     * The most players from the egg's variables (MAX_PLAYERS, SERVER_SLOTS, …), 0 when none holds a number.
     *
     * @param  array<string, string>  $variables
     */
    public static function maxPlayers(array $variables): int
    {
        $upper = array_change_key_case($variables, CASE_UPPER);
        foreach (self::MAX_VARIABLES as $name) {
            $value = trim((string) ($upper[$name] ?? ''));
            if (ctype_digit($value) && (int) $value > 0 && (int) $value < 100000) {
                return (int) $value;
            }
        }

        return 0;
    }

    /**
     * The list with the value given put first when it is in the list: the address and the port that answered last
     * time are asked first.
     *
     * @template T
     *
     * @param  list<T>  $list
     * @param  T|null  $first
     * @return list<T>
     */
    public static function first(array $list, mixed $first): array
    {
        return $first !== null && in_array($first, $list, true) ? array_values(array_unique([$first, ...$list], SORT_REGULAR)) : $list;
    }

    /** The players in ARK's answer to ListPlayers: one line "0. Name, id" per player, or "No Players Connected". */
    public static function arkPlayers(string $answer): int
    {
        return (int) preg_match_all('/^\s*\d+\.\s+\S/m', $answer);
    }

    /** The players in Factorio's answer to "/players online count": "Online players (2)". Null for any other text. */
    public static function factorioPlayers(string $answer): ?int
    {
        return preg_match('/players\s*\((\d{1,5})\)/i', $answer, $match) === 1 ? (int) $match[1] : null;
    }
}
