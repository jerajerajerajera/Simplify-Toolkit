<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Models\Server;
use App\Repositories\Daemon\DaemonFileRepository;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Players of a running game, for Simplify's server cards. Automatic, by what the egg is (GameKind): Minecraft Java or
 * Bedrock, FiveM/RedM, Steam's server query (Valheim, Enshrouded, V Rising, Counter-Strike, …), and the remote console
 * of Palworld, ARK: Survival Ascended and Factorio. Chosen per egg (PlayerCounts):
 * Minecraft Java or Bedrock, Steam, FiveM/RedM, Palworld's REST API or remote console, on the query port chosen; or
 * Player Counter's game query when that plugin has one for the egg. An answer is kept 30 seconds; no answer is kept two
 * minutes, so a game that never answers does not slow down every page that lists it.
 */
final class GameStatus
{
    /** The protocols that send the server's admin password along with the question. */
    private const WITH_PASSWORD = ['palworld_rest', 'palworld_rcon'];

    /** Palworld's own settings file, where the server takes AdminPassword from when no egg variable gives it (TK-B12). */
    public const PALWORLD_SETTINGS = ['/Pal/Saved/Config/LinuxServer/PalWorldSettings.ini', '/Pal/Saved/Config/WindowsServer/PalWorldSettings.ini'];

    /**
     * Toolkit's own automatic count, by what the egg is (GameKind): Minecraft's status ping (Java) or unconnected ping
     * (Bedrock), FiveM's and RedM's own answer, Steam's server query, or the remote console of Palworld, ARK: Survival
     * Ascended and Factorio. [] for any other egg, and while the server does not answer.
     *
     * @return array{players: int, max_players: int|null, version: string, motd?: string, favicon?: string}|array{}
     */
    public static function get(Server $server): array
    {
        $allocation = $server->allocation;
        if ($allocation === null || $allocation->port < 1) {
            return [];
        }
        $variables = self::variables($server);
        $kind = GameKind::forServer($server);
        if ($kind === '') {
            // A game Toolkit cannot ask itself: another plugin's counter that knows the server, when there is one.
            $counter = CounterPlugins::for($server);

            return $counter === null ? [] : self::kept($server, fn (): array => GameKind::settle(CounterPlugins::ask($counter, $server), $variables));
        }
        if ($kind === GameKind::JAVA) {
            // The status ping keeps its own answer.
            $status = StatusPing::get($server);

            return $status === [] ? [] : array_intersect_key($status, array_flip(['players', 'max_players', 'version', 'motd', 'favicon']));
        }

        return self::kept($server, function () use ($server, $allocation, $variables, $kind): array {
            $own = self::ownPorts($server);
            $answer = match ($kind) {
                GameKind::BEDROCK => BedrockQuery::ask(self::hosts($server), $allocation->port),
                GameKind::FIVEM => self::ask('fivem', self::hosts($server), $allocation->port, $variables),
                GameKind::PALWORLD => in_array((int) ($variables['RCON_PORT'] ?? 0), $own, true)
                    ? self::palworld(self::hosts($server, true), self::withPalworldPassword($server, $variables)) : [],
                GameKind::ARK_ASCENDED => self::console($server, $own, $variables, self::palworldPasswordFrom($variables), 'ListPlayers',
                    fn (string $text): int => GameKind::arkPlayers($text)),
                GameKind::FACTORIO => in_array(strtolower(trim($variables['RCON_ENABLED'] ?? '')), ['1', 'true'], true)
                    ? self::console($server, $own, $variables, $variables['RCON_PASSWORD'] ?? '', '/players online count',
                        fn (string $text): ?int => GameKind::factorioPlayers($text)) : [],
                default => self::steam($server, self::onlyOwn(self::queryPorts($allocation->port, $variables), $own)),
            };

            return GameKind::settle($answer, $variables);
        });
    }

    /**
     * Steam's server query on the ports given. The address and the port that answered are remembered for a day and
     * asked first the next time, so a game with several ports to try answers within the first try.
     *
     * @param  list<int>  $ports
     * @return array{players: int, max_players: int, version: string}|array{}
     */
    private static function steam(Server $server, array $ports): array
    {
        if ($ports === []) {
            return [];
        }
        $key = 'simplify-toolkit.game-status.at.'.$server->uuid;
        $last = Cache::get($key);
        $last = is_array($last) ? $last : [];
        $found = SteamQuery::askAt(GameKind::first(self::hosts($server), $last['host'] ?? null), GameKind::first($ports, $last['port'] ?? null));
        if ($found['answer'] !== [] && ($found['host'] !== ($last['host'] ?? '') || $found['port'] !== ($last['port'] ?? 0))) {
            Cache::put($key, ['host' => $found['host'], 'port' => $found['port']], 86400);
        }

        return $found['answer'];
    }

    /**
     * Who is online from a game's remote console (ARK: Survival Ascended, Factorio), with the most players from the
     * egg's variables. The password goes along, so as with Palworld: only on RCON_PORT when that port is given to the
     * server, only to the node itself, and the password is never shown, kept or written to a log.
     *
     * @param  list<int>  $own
     * @param  array<string, string>  $variables
     * @param  callable(string): ?int  $count
     * @return array{players: int, max_players: int, version: string}|array{}
     */
    private static function console(Server $server, array $own, array $variables, string $password, string $command, callable $count): array
    {
        $port = (int) ($variables['RCON_PORT'] ?? 0);
        if ($password === '' || self::onlyOwn([$port], $own) === []) {
            return [];
        }
        foreach (self::hosts($server, true) as $host) {
            $answer = SourceRcon::run($host, $port, $password, $command);
            if ($answer !== null) {
                $players = $count($answer);

                return $players === null ? [] : ['players' => $players, 'max_players' => GameKind::maxPlayers($variables), 'version' => ''];
            }
        }

        return [];
    }

    /**
     * The count the admin chose for the server's egg: from Player Counter when it has a game query for the egg, else
     * the protocol and query port set under Simplify › Toolkit › Player counts ([] while it does not answer, and for
     * "Off"). Null when the egg is automatic, so the caller counts as before.
     *
     * @return array{players: int, max_players: int|null, version: string, motd?: string, favicon?: string}|array{}|null
     */
    public static function chosen(Server $server): ?array
    {
        if (isset(PlayerCounter::eggs()[(int) $server->egg_id])) {
            return self::kept($server, fn (): array => PlayerCounter::get($server) ?? []);
        }
        $choice = PlayerCounts::forEgg((int) $server->egg_id);
        if (CounterPlugins::isChoice($choice['protocol'])) {
            // Another plugin's counter, chosen for the egg. When that plugin is gone the egg is automatic again.
            $counter = CounterPlugins::named($choice['protocol']);

            return $counter === null ? null
                : self::kept($server, fn (): array => GameKind::settle(CounterPlugins::ask($counter, $server), self::variables($server)));
        }
        if ($choice['protocol'] === PlayerCounts::AUTOMATIC) {
            return null;
        }
        $allocation = $server->allocation;
        if ($choice['protocol'] === PlayerCounts::OFF || $allocation === null || $allocation->port < 1) {
            return [];
        }

        return self::kept($server, function () use ($server, $allocation, $choice): array {
            $variables = self::variables($server);
            $port = PlayerCounts::port($choice, $allocation->port, $variables);
            // Every protocol asks only on a port given to the server, never another service on the node.
            if (self::onlyOwn([$port], self::ownPorts($server)) === []) {
                return [];
            }
            $secret = in_array($choice['protocol'], self::WITH_PASSWORD, true);
            if ($secret) {
                $variables = self::withPalworldPassword($server, $variables);
            }

            return GameKind::settle(self::ask($choice['protocol'], self::hosts($server, $secret), $port, $variables), $variables);
        });
    }

    /**
     * One protocol on one port, for each host in turn.
     *
     * @param  list<string>  $hosts
     * @param  array<string, string>  $variables
     * @return array{players: int, max_players: int, version: string, motd?: string, favicon?: string}|array{}
     */
    public static function ask(string $protocol, array $hosts, int $port, array $variables): array
    {
        switch ($protocol) {
            case 'minecraft_java':
                $status = StatusPing::at($hosts, $port);

                return $status === [] ? [] : array_intersect_key($status, array_flip(['players', 'max_players', 'version', 'motd', 'favicon']));
            case 'minecraft_bedrock':
                return BedrockQuery::ask($hosts, $port);
            case 'steam':
                return SteamQuery::ask($hosts, [$port]);
            case 'palworld_rcon':
                return self::palworld($hosts, ['RCON_PORT' => (string) $port] + $variables);
        }
        foreach (array_slice($hosts, 0, 2) as $host) {
            $base = 'http://'.(str_contains($host, ':') ? '['.$host.']' : $host).':'.$port;
            try {
                $answer = match ($protocol) {
                    'fivem' => self::fivem(self::json(Http::timeout(2)->connectTimeout(1)->acceptJson()->get($base.'/dynamic.json'))),
                    'palworld_rest' => ($variables['ADMIN_PASSWORD'] ?? '') === '' ? [] : self::palworldRest(self::json(Http::timeout(2)->connectTimeout(1)->acceptJson()
                        ->withBasicAuth('admin', $variables['ADMIN_PASSWORD'])->get($base.'/v1/api/metrics'))),
                    default => [],
                };
            } catch (Throwable) {
                $answer = [];
            }
            if ($answer !== []) {
                return $answer;
            }
        }

        return [];
    }

    /**
     * FiveM's and RedM's /dynamic.json: "clients" and "sv_maxclients".
     *
     * @param  array<mixed>  $answer
     * @return array{players: int, max_players: int, version: string}|array{}
     */
    public static function fivem(array $answer): array
    {
        if (! isset($answer['clients']) || ! is_numeric($answer['clients'])) {
            return [];
        }

        return ['players' => max(0, (int) $answer['clients']), 'max_players' => max(0, (int) ($answer['sv_maxclients'] ?? 0)), 'version' => ''];
    }

    /**
     * Palworld's REST API, /v1/api/metrics: "currentplayernum" and "maxplayernum".
     *
     * @param  array<mixed>  $answer
     * @return array{players: int, max_players: int, version: string}|array{}
     */
    public static function palworldRest(array $answer): array
    {
        if (! isset($answer['currentplayernum']) || ! is_numeric($answer['currentplayernum'])) {
            return [];
        }

        return ['players' => max(0, (int) $answer['currentplayernum']), 'max_players' => max(0, (int) ($answer['maxplayernum'] ?? 0)), 'version' => ''];
    }

    /** @return array<string, string> the egg variables of the server, with its own values */
    public static function variables(Server $server): array
    {
        $variables = [];
        foreach ($server->variables as $variable) {
            $variables[$variable->env_variable] = (string) ($variable->server_value ?? $variable->default_value);
        }

        return $variables;
    }

    /**
     * The egg variables with ADMIN_PASSWORD filled in for Palworld (TK-B12): the egg's ADMIN_PASSWORD, else another
     * variable that holds the admin password (eggs name it differently), else AdminPassword from the server's own
     * PalWorldSettings.ini, read through Wings. The file is read at most every ten minutes and kept encrypted. The
     * password is never shown or written to a log.
     *
     * @param  array<string, string>  $variables
     * @return array<string, string>
     */
    private static function withPalworldPassword(Server $server, array $variables): array
    {
        $password = self::palworldPasswordFrom($variables);
        if ($password === '') {
            $key = 'simplify-toolkit.palworld-password.'.$server->uuid;
            $kept = Cache::get($key);
            if (is_string($kept)) {
                $password = (string) rescue(fn () => Crypt::decryptString($kept), '', false);
            } else {
                $password = self::palworldPasswordOnServer($server);
                Cache::put($key, Crypt::encryptString($password), 600);
            }
        }

        return ['ADMIN_PASSWORD' => $password] + $variables;
    }

    /**
     * The admin password among the egg variables: ADMIN_PASSWORD, else a variable whose name says admin password
     * (ADMIN_PASS, SRV_ADMIN_PW, SERVER_ADMIN_PASSWORD, …). '' when none is filled in.
     *
     * @param  array<string, string>  $variables
     */
    public static function palworldPasswordFrom(array $variables): string
    {
        if (($variables['ADMIN_PASSWORD'] ?? '') !== '') {
            return $variables['ADMIN_PASSWORD'];
        }
        ksort($variables);
        foreach ($variables as $name => $value) {
            if ($value !== '' && preg_match('/ADMIN_?(PASS|PASSWORD|PW|PWD)$/i', (string) $name) === 1) {
                return $value;
            }
        }

        return '';
    }

    private static function palworldPasswordOnServer(Server $server): string
    {
        foreach (self::PALWORLD_SETTINGS as $path) {
            try {
                $password = self::palworldIniPassword(app(DaemonFileRepository::class)->setServer($server)->getContent($path, 262144));
            } catch (Throwable) {
                continue;
            }
            if ($password !== '') {
                return $password;
            }
        }

        return '';
    }

    /** AdminPassword from PalWorldSettings.ini: OptionSettings=(…,AdminPassword="…",…). '' when it is not set. */
    public static function palworldIniPassword(string $ini): string
    {
        if (preg_match('/[(,]\s*AdminPassword\s*=\s*(?:"((?:[^"\\\\]|\\\\.)*)"|([^,)\s]*))/i', $ini, $match) !== 1) {
            return '';
        }

        return $match[1] !== '' ? str_replace(['\\"', '\\\\'], ['"', '\\'], $match[1]) : (string) ($match[2] ?? '');
    }

    /**
     * The ports given to the server. A count only asks on these: a port from a variable the owner fills in, or the game
     * port plus a number, could be another service on the node, and Palworld's question takes the admin password along.
     *
     * @return list<int>
     */
    private static function ownPorts(Server $server): array
    {
        $ports = array_map('intval', $server->allocations()->pluck('port')->all());
        $ports[] = (int) $server->allocation?->port;

        return array_values(array_unique($ports));
    }

    /**
     * The ports that are the server's own, in the order given.
     *
     * @param  list<int>  $ports
     * @param  list<int>  $own
     * @return list<int>
     */
    public static function onlyOwn(array $ports, array $own): array
    {
        return array_values(array_filter($ports, fn (int $port): bool => $port > 0 && in_array($port, $own, true)));
    }

    /**
     * The addresses to ask. With a secret (Palworld's admin password) only the node itself: the allocation's address,
     * 127.0.0.1 or the node's host name, never the alias, which is free text and can point to another machine.
     *
     * @return list<string>
     */
    private static function hosts(Server $server, bool $secret = false): array
    {
        $allocation = $server->allocation;
        $node = (string) parse_url($server->node->getConnectionAddress(), PHP_URL_HOST);

        return self::askHosts($allocation?->ip, $allocation?->ip_alias, $node, $secret, PlayerCounts::useAlias());
    }

    /** @return list<string> the addresses to ask; with a secret never the alias */
    public static function askHosts(?string $ip, ?string $alias, string $node, bool $secret, bool $useAlias): array
    {
        return StatusPing::targets($ip, $alias, $node, ! $secret && $useAlias);
    }

    /**
     * An answer is kept 30 seconds; no answer is kept two minutes, so a game that never answers does not slow down
     * every page that lists it. "Offline" from another plugin's counter (['online' => false]) is an answer too: no
     * count, asked again after 30 seconds. A game that is still starting loads its world and mods and registers with
     * Steam before it answers: no answer while the server was not running yet ends as soon as it runs, and no answer in
     * the first minutes after the start is kept 30 seconds, so the count shows as soon as the game can give it.
     *
     * @param  callable(): array  $ask
     */
    private static function kept(Server $server, callable $ask): array
    {
        $key = 'simplify-toolkit.game-status.'.$server->uuid;
        $kept = Cache::get($key);
        if (is_array($kept)) {
            $then = Cache::get($key.'.state');
            if (! is_string($then) || ! self::pauseEnds($then, self::state($server)['state'])) {
                return $kept;
            }
        }
        try {
            $status = $ask();
        } catch (Throwable) {
            $status = [];
        }
        $state = $status === [] ? self::state($server) : ['state' => 'running', 'uptime' => null];
        $seconds = $status === [] ? self::noAnswerSeconds($state['state'], $state['uptime']) : 30;
        if (($status['online'] ?? null) === false) {
            $status = [];
        }
        Cache::put($key, $status, $seconds);
        if ($state['state'] === 'running') {
            Cache::forget($key.'.state');
        } else {
            Cache::put($key.'.state', $state['state'], $seconds);
        }

        return $status;
    }

    /** True when no answer was kept while the server was not running (starting, offline) and it runs now. */
    public static function pauseEnds(string $then, string $now): bool
    {
        return $then !== 'running' && $now === 'running';
    }

    /**
     * How long no answer is kept: 30 seconds in the first five minutes after the start (the game may still be getting
     * ready although Wings already says running), else two minutes.
     */
    public static function noAnswerSeconds(string $state, ?int $uptimeMs): int
    {
        return $state === 'running' && $uptimeMs !== null && $uptimeMs >= 0 && $uptimeMs < 300000 ? 30 : 120;
    }

    /**
     * The server's state from Pelican (kept by Pelican itself for a few seconds, the same answer the cards use) and,
     * while it runs, how long it runs in milliseconds.
     *
     * @return array{state: string, uptime: int|null}
     */
    private static function state(Server $server): array
    {
        try {
            $state = (string) $server->retrieveStatus()->value;
            $uptime = $state === 'running' ? ($server->retrieveResources()['uptime'] ?? null) : null;

            return ['state' => $state, 'uptime' => is_numeric($uptime) ? (int) $uptime : null];
        } catch (Throwable) {
            return ['state' => 'unknown', 'uptime' => null];
        }
    }

    /** @return array<mixed> */
    private static function json(Response $response): array
    {
        $json = $response->successful() ? $response->json() : null;

        return is_array($json) ? $json : [];
    }

    /**
     * A game installed with SteamCMD: its egg names a Steam app id (SRCDS_APPID) or asks for Steam's disk space check.
     *
     * @param  array<int|string, mixed>  $features
     * @param  array<string, string>  $variables
     */
    public static function isSteamGame(array $features, array $variables): bool
    {
        return trim($variables['SRCDS_APPID'] ?? '') !== '' || in_array('steam_disk_space', $features, true);
    }

    /**
     * Ports to ask, in order: a query port the egg names (QUERY_PORT, VR_QUERY_PORT, QPORT, UPDATE_PORT, …; Steam's own
     * first, as Avorion names both STEAM_QUERY_PORT and QUERY_PORT), the port after the game's port (Valheim,
     * Enshrouded) and the game's port itself (Source games such as Counter-Strike).
     *
     * @param  array<string, string>  $variables
     * @return list<int>
     */
    public static function queryPorts(int $port, array $variables): array
    {
        $steam = [];
        $ports = [];
        foreach ($variables as $name => $value) {
            if (preg_match('/(^|_)(QUERY(_PORT)?|QPORT|UPDATE_PORT)$/', (string) $name) === 1 && ctype_digit(trim($value))) {
                if (str_starts_with((string) $name, 'STEAM_')) {
                    $steam[] = (int) trim($value);
                } else {
                    $ports[] = (int) trim($value);
                }
            }
        }
        $ports = [...$steam, ...$ports];
        $ports[] = $port + 1;
        $ports[] = $port;

        return array_values(array_unique(array_filter($ports, fn (int $number) => $number > 0 && $number < 65536)));
    }

    /**
     * Palworld: who is online from its remote console (ShowPlayers), and the most players from the egg's MAX_PLAYERS.
     * Only while the remote console is on; the callers ask only on a port that is given to the server (ownPorts).
     *
     * @param  list<string>  $hosts
     * @param  array<string, string>  $variables
     * @return array{players: int, max_players: int, version: string}|array{}
     */
    private static function palworld(array $hosts, array $variables): array
    {
        $port = (int) ($variables['RCON_PORT'] ?? 0);
        $password = $variables['ADMIN_PASSWORD'] ?? '';
        if (strtolower(trim($variables['RCON_ENABLE'] ?? 'true')) === 'false' || $port < 1 || $password === '') {
            return [];
        }
        foreach ($hosts as $host) {
            $answer = SourceRcon::run($host, $port, $password, 'ShowPlayers');
            if ($answer !== null) {
                return ['players' => self::palworldPlayers($answer), 'max_players' => max(0, (int) ($variables['MAX_PLAYERS'] ?? 0)), 'version' => ''];
            }
        }

        return [];
    }

    /** The players in Palworld's answer to ShowPlayers: a line "name,playeruid,steamid", then one line per player. */
    public static function palworldPlayers(string $answer): int
    {
        $lines = array_filter(array_map('trim', explode("\n", $answer)), fn (string $line) => $line !== '');

        return max(0, count($lines) - 1);
    }
}
