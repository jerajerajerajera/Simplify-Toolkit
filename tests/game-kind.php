<?php

// Which automatic player count fits an egg (GameKind), without a panel: the eggs as pelican-eggs ships them, the
// ports to ask, what is known to be wrong in a game's answer, and the remote console answers of ARK and Factorio.
declare(strict_types=1);

require __DIR__.'/../src/Services/ServerKind.php';
require __DIR__.'/../src/Services/SteamQuery.php';
require __DIR__.'/../src/Services/GameStatus.php';
require __DIR__.'/../src/Services/GameKind.php';

use Simplify\Toolkit\Services\GameKind;
use Simplify\Toolkit\Services\GameStatus;
use Simplify\Toolkit\Services\SteamQuery;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}

$java = ['SERVER_JARFILE' => 'server.jar'];
$steam = fn (string $app, array $more = []): array => ['SRCDS_APPID' => $app] + $more;

// TK-B13: Bedrock eggs are counted the Bedrock way without a choice per egg, also the two that carry Minecraft's EULA.
foreach (['Vanilla Bedrock' => [['minecraft', 'bedrock'], []], 'PocketmineMP' => [[], []], 'PowerNukkitX' => [['minecraft'], ['eula']],
    'GoMint' => [['minecraft'], ['eula', 'java_version']], 'Waterdog PE' => [[], ['eula', 'java_version']], 'My Geyser standalone' => [[], []]] as $name => [$tags, $features]) {
    check(GameKind::of($name, $tags, $features, $java) === GameKind::BEDROCK, "TK-B13 $name is Bedrock: ".GameKind::of($name, $tags, $features, $java));
}
// TK-B14: Minecraft by the egg's tag, and a Java server with Geyser beside it is asked the Java way.
check(GameKind::of('Feather', ['minecraft'], [], []) === GameKind::JAVA && GameKind::of('Krypton', ['Minecraft'], [], []) === GameKind::JAVA, 'TK-B14 an egg tagged minecraft is Minecraft Java');
check(GameKind::of('Purpur-Geyser-Floodgate', [], ['eula', 'java_version'], $java) === GameKind::JAVA, 'TK-B14 Purpur with Geyser is a Java server');
check(GameKind::of('Paper', ['minecraft'], ['eula'], $java) === GameKind::JAVA && GameKind::of('Velocity', ['minecraft', 'proxy'], [], $java) === GameKind::JAVA, 'Paper and Velocity stay Minecraft Java');
// TK-B15: a Steam game is never Minecraft, whatever its name holds.
check(GameKind::of('Arma Reforger', ['steamcmd'], ['steam_disk_space'], $steam('1874900', ['ADMIN_PASS' => 'x'])) === GameKind::STEAM
    && GameKind::of('Citadel: Forged with Fire', [], [], $steam('489650')) === GameKind::STEAM, 'TK-B15 a Steam game with "forge" in its name is asked Steam\'s way');
// TK-B16: FiveM and RedM by their licence variable or their name.
check(GameKind::of('FiveM', [], [], ['FIVEM_LICENSE' => '']) === GameKind::FIVEM && GameKind::of('RedM', [], [], ['CFX_LICENSE' => '']) === GameKind::FIVEM
    && GameKind::of('Red M', [], [], []) === GameKind::FIVEM && GameKind::of('My renamed roleplay', [], [], ['FIVEM_LICENSE' => 'x']) === GameKind::FIVEM, 'TK-B16 FiveM and RedM are found without a choice per egg');
check(GameKind::of('Redmine', [], [], []) === '' && GameKind::of('Rust', [], [], []) === '' && GameKind::of('TeamSpeak 3', ['voice'], [], []) === '', 'an egg Toolkit does not know gets no automatic count');
// TK-B17: the query ports eggs name.
check(GameStatus::queryPorts(27015, ['QPORT' => '27016', 'SERVER_PORT' => '27015']) === [27016, 27015], 'TK-B17 QPORT is a query port: '.json_encode(GameStatus::queryPorts(27015, ['QPORT' => '27016'])));
check(GameStatus::queryPorts(27500, ['UPDATE_PORT' => '27505']) === [27505, 27501, 27500], 'TK-B17 UPDATE_PORT is a query port');
check(GameStatus::queryPorts(27000, ['QUERY_PORT' => '27003', 'STEAM_QUERY_PORT' => '27020', 'STEAM_MASTER_PORT' => '27021']) === [27020, 27003, 27001, 27000], 'TK-B17 Avorion: Steam\'s query port before its own');
check(GameStatus::queryPorts(2456, ['RCON_PORT' => '25575', 'SERVER_PORT' => '2456', 'MY_QPORTAL' => '1']) === [2457, 2456], 'other ports are not query ports');
// TK-B18: a Source or GoldSrc game without an app id in its egg.
check(GameKind::of('Garry\'s Mod - Reworked', [], [], ['MAX_PLAYERS' => '32'], './srcds_run -game garrysmod -console -port {{SERVER_PORT}}') === GameKind::STEAM
    && GameKind::of('Custom HLDS Engine Game', [], [], [], './hlds_run -console -game {{HLDS_GAME}}') === GameKind::STEAM
    && GameKind::of('Some game', ['source'], [], []) === GameKind::STEAM && GameKind::of('Some game', [], [], [], './run.sh srcds_runner') === '', 'TK-B18 srcds and hlds are asked Steam\'s way');
// TK-B19: Valheim with crossplay always answers 0 players.
$valheim = $steam('896660', ['ENABLE_CROSSPLAY' => '1']);
check(GameKind::settle(['players' => 0, 'max_players' => 10, 'version' => 'x'], $valheim) === [], 'TK-B19 Valheim with crossplay: no count instead of a wrong 0');
check(GameKind::settle(['players' => 0, 'max_players' => 10, 'version' => 'x'], $steam('896660', ['ENABLE_CROSSPLAY' => '0']))['players'] === 0
    && GameKind::settle(['players' => 2, 'max_players' => 10, 'version' => 'x'], $valheim)['players'] === 2
    && GameKind::settle(['players' => 0, 'max_players' => 10, 'version' => 'x'], $steam('892970', ['ENABLE_CROSSPLAY' => '1']))['players'] === 0, 'Valheim without crossplay, and other games, keep their 0');
// TK-B20: the most players from the egg variable when the answer has none or a wrong one.
check(GameKind::settle(['players' => 3, 'max_players' => 200, 'version' => ''], $steam('2334200', ['MAX_PLAYERS' => '40']))['max_players'] === 40, 'TK-B20 The Front always says 200');
check(GameKind::settle(['players' => 3, 'max_players' => 255, 'version' => ''], $steam('258550', ['MAX_PLAYERS' => '300']))['max_players'] === 300
    && GameKind::settle(['players' => 3, 'max_players' => 255, 'version' => ''], $steam('258550', ['MAX_PLAYERS' => '100']))['max_players'] === 255, 'TK-B20 Rust above 255 players');
check(GameKind::settle(['players' => 4, 'max_players' => 0, 'version' => ''], ['MAX_PLAYERS' => '32'])['max_players'] === 32
    && GameKind::settle(['players' => 4, 'max_players' => 48, 'version' => ''], ['MAX_PLAYERS' => '32'])['max_players'] === 48
    && GameKind::settle([], ['MAX_PLAYERS' => '32']) === [], 'TK-B20 an answer without a maximum takes the egg\'s; a real maximum and no answer stay');
check(GameKind::maxPlayers(['max_slots' => '20']) === 20 && GameKind::maxPlayers(['MAX_PLAYERS' => 'many', 'SLOTS' => '8']) === 8
    && GameKind::maxPlayers(['MAX_PLAYERS' => '0']) === 0 && GameKind::maxPlayers(['MAX_PLAYERS' => '-5', 'PLAYERS' => '999999']) === 0, 'the most players only from a sensible number');
// TK-B21: the address and the port that answered are asked first the next time.
check(GameKind::first([2457, 2456, 27015], 27015) === [27015, 2457, 2456] && GameKind::first([2457, 2456], 9999) === [2457, 2456]
    && GameKind::first(['127.0.0.1', 'node.example.com'], 'node.example.com') === ['node.example.com', '127.0.0.1'] && GameKind::first([1, 2], null) === [1, 2], 'TK-B21 what answered last goes first, and only when it is still in the list');
if (function_exists('pcntl_fork')) {
    $server = stream_socket_server('udp://127.0.0.1:0', $code, $error, STREAM_SERVER_BIND);
    $name = (string) stream_socket_get_name($server, false);
    $port = (int) substr($name, strrpos($name, ':') + 1);
    $child = pcntl_fork();
    if ($child === 0) {
        $request = stream_socket_recvfrom($server, 1400, 0, $peer);
        stream_socket_sendto($server, "\xFF\xFF\xFF\xFFI\x11"."My server\x00Dedicated\x00valheim\x00Valheim\x00".pack('v', 0).chr(1).chr(10).chr(0).'dl'."\x00\x001.0\x00", 0, $peer);
        exit(0);
    }
    $found = SteamQuery::askAt(['127.0.0.1'], [$port], 2.0);
    pcntl_waitpid($child, $status);
    check($found['host'] === '127.0.0.1' && $found['port'] === $port && ($found['answer']['players'] ?? null) === 1, 'TK-B21 Steam\'s query tells which address and port answered: '.json_encode($found));
    check(SteamQuery::askAt(['127.0.0.1'], [], 0.2) === ['answer' => [], 'host' => '', 'port' => 0], 'no ports, no answer');
}
// ARK: Survival Ascended and Factorio: their own egg, and the answers of their remote console.
$ark = $steam('2430930', ['RCON_PORT' => '37015', 'ARK_ADMIN_PASSWORD' => 'pw', 'MAX_PLAYERS' => '70']);
check(GameKind::of('ARK: Survival Ascended', ['steamcmd'], ['steam_disk_space'], $ark) === GameKind::ARK_ASCENDED
    && GameKind::of('Renamed', [], [], $ark) === GameKind::ARK_ASCENDED && GameKind::of('Ark: Survival Evolved', [], [], $steam('376030')) === GameKind::STEAM, 'ARK: Survival Ascended by its app id, not ARK: Survival Evolved');
check(GameStatus::palworldPasswordFrom($ark) === 'pw' && GameKind::maxPlayers($ark) === 70, 'ARK\'s admin password and most players from its egg');
check(GameKind::arkPlayers("0. Alice, 0002abc\n1. Bob the Builder, 0002def \n") === 2 && GameKind::arkPlayers("No Players Connected \n") === 0
    && GameKind::arkPlayers('') === 0 && GameKind::arkPlayers("\n0. Alice, 0002abc\n") === 1, 'players in ARK\'s answer to ListPlayers');
check(GameKind::of('Factorio', ['factorio'], [], []) === GameKind::FACTORIO && GameKind::of('Factorio ARM64', [], [], ['FACTORIO_VERSION' => 'latest']) === GameKind::FACTORIO
    && GameKind::of('My factory', [], [], ['FACTORIO_VERSION' => 'latest', 'RCON_ENABLED' => '0']) === GameKind::FACTORIO, 'Factorio by its tag, name or version variable');
check(GameKind::factorioPlayers("Online players (2):\n  Alice (online)\n  Bob (online)\n") === 2 && GameKind::factorioPlayers('Online players (0)') === 0
    && GameKind::factorioPlayers('Unknown command') === null && GameKind::factorioPlayers('') === null, 'players in Factorio\'s answer to /players online count');
check(GameKind::of('Palworld', [], ['steam_disk_space'], $steam('2394010')) === GameKind::PALWORLD && GameKind::of('Valheim', [], ['steam_disk_space'], $steam('896660')) === GameKind::STEAM, 'Palworld and Valheim as before');

if ($failures !== []) {
    echo "FAIL\n - ".implode("\n - ", $failures)."\n";
    exit(1);
}
echo "PASS game kind\n";
