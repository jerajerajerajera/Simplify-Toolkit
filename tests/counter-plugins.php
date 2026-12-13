<?php

// Player counters of other plugins (CounterPlugins), without a panel: what a counter may answer and what Toolkit
// makes of it, the three outcomes, and the choice per egg.
declare(strict_types=1);

require __DIR__.'/../src/Services/ServerKind.php';
require __DIR__.'/../src/Services/GameStatus.php';
require __DIR__.'/../src/Services/GameKind.php';
require __DIR__.'/../src/Services/CounterPlugins.php';
require __DIR__.'/../src/Services/PlayerCounts.php';

use Simplify\Toolkit\Services\CounterPlugins;
use Simplify\Toolkit\Services\GameKind;
use Simplify\Toolkit\Services\PlayerCounts;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}

// Outcome 1: online, with a count.
check(CounterPlugins::clean(['online' => true, 'players' => 3, 'max' => 6, 'names' => ['Alice', 'Bob'], 'version' => '0.9.1'])
    === ['players' => 3, 'max_players' => 6, 'version' => '0.9.1', 'names' => ['Alice', 'Bob']], 'a full answer: '.json_encode(CounterPlugins::clean(['online' => true, 'players' => 3, 'max' => 6, 'names' => ['Alice', 'Bob'], 'version' => '0.9.1'])));
check(CounterPlugins::clean(['online' => true, 'players' => 0]) === ['players' => 0, 'max_players' => null, 'version' => '', 'names' => []], 'only online and players are needed');
check(CounterPlugins::clean(['online' => true, 'players' => 3, 'max' => null])['max_players'] === null
    && CounterPlugins::clean(['online' => true, 'players' => 3, 'max' => 0])['max_players'] === null
    && CounterPlugins::clean(['online' => true, 'players' => 3, 'max' => '6'])['max_players'] === null, 'no maximum, 0 or text is no maximum');
// Outcome 2: the game says it is offline. Outcome 3: no valid response.
check(CounterPlugins::clean(['online' => false]) === ['online' => false] && CounterPlugins::clean(['online' => false, 'players' => 9]) === ['online' => false], 'offline is an answer of its own, without a count');
foreach ([[], null, 'online', ['players' => 3], ['online' => 1, 'players' => 3], ['online' => true], ['online' => true, 'players' => '3'],
    ['online' => true, 'players' => -1], ['online' => true, 'players' => 100000], ['online' => true, 'players' => 2.5]] as $bad) {
    check(CounterPlugins::clean($bad) === [], 'not a valid response: '.json_encode($bad));
}
// What comes back is cleaned: control characters and colour codes out, cut short, at most 100 names, only text.
$dirty = CounterPlugins::clean(['online' => true, 'players' => 2, 'version' => "1.0\x1b[31m\n".str_repeat('x', 200), 'names' => ["Al\x00ice", '§cBob', 7, ['x'], '', "  \t "]]);
check($dirty['names'] === ['Alice', 'Bob'] && mb_strlen($dirty['version']) === 60 && ! preg_match('/[\x00-\x1F]/', $dirty['version']), 'text is cleaned: '.json_encode($dirty));
check(count(CounterPlugins::clean(['online' => true, 'players' => 500, 'names' => array_fill(0, 500, 'name')])['names']) === 100, 'at most 100 names');
check(CounterPlugins::clean(['online' => true, 'players' => 1, 'names' => 'Alice', 'version' => ['1.0']]) === ['players' => 1, 'max_players' => null, 'version' => '', 'names' => []], 'names and version of the wrong kind are left out');

// The same corrections as Toolkit's own counts: the most players from the egg when the counter gives none.
check(GameKind::settle(CounterPlugins::clean(['online' => true, 'players' => 3]), ['MAX_PLAYERS' => '6'])['max_players'] === 6
    && GameKind::settle(CounterPlugins::clean(['online' => true, 'players' => 3]), [])['max_players'] === null
    && GameKind::settle(CounterPlugins::clean(['online' => true, 'players' => 3, 'max' => 8]), ['MAX_PLAYERS' => '6'])['max_players'] === 8, 'no maximum: the egg\'s variable, else none');
check(GameKind::settle(['online' => false], ['MAX_PLAYERS' => '6']) === ['online' => false] && GameKind::settle([], ['MAX_PLAYERS' => '6']) === [], 'offline and no response stay as they are');

// The choice per egg: "plugin:<id>" is kept, also while that plugin is not installed, and has no query port.
check(CounterPlugins::isChoice('plugin:universal-query-port') && CounterPlugins::isChoice('plugin:a') && ! CounterPlugins::isChoice('plugin:')
    && ! CounterPlugins::isChoice('plugin:Upper') && ! CounterPlugins::isChoice('plugin:-x') && ! CounterPlugins::isChoice('plugin:'.str_repeat('a', 25))
    && ! CounterPlugins::isChoice('steam') && ! CounterPlugins::isChoice("plugin:a\nb"), 'a counter\'s id: a-z, 0-9 and -, at most 24 characters');
check(PlayerCounts::clean(['protocol' => 'plugin:universal-query-port'])['protocol'] === 'plugin:universal-query-port'
    && PlayerCounts::clean(['protocol' => 'plugin:Not Valid'])['protocol'] === PlayerCounts::AUTOMATIC, 'the choice for a counter is kept; an invalid one is automatic');
check(strlen('plugin:'.str_repeat('a', 24)) <= 32, 'the longest choice fits the protocol column (32)');
check(PlayerCounts::hasPort('steam') && ! PlayerCounts::hasPort('plugin:universal-query-port') && ! PlayerCounts::hasPort(PlayerCounts::AUTOMATIC) && ! PlayerCounts::hasPort(PlayerCounts::OFF), 'only Toolkit\'s own protocols have a query port to choose');

if ($failures !== []) {
    echo "FAIL counter plugins\n - ".implode("\n - ", $failures)."\n";
    exit(1);
}
echo "PASS player counters of other plugins: the answer, the three outcomes and the choice per egg\n";
