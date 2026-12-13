# Player counters from other plugins

Simplify Toolkit shows how many players are on a server: on Simplify's server cards, on the server page and in
Simplify Embed's server list. It counts Minecraft, Steam games, FiveM/RedM and a few more by itself. For every other
game, another Pelican plugin can do the counting and hand the result to Toolkit. This page is for the makers of such a
plugin.

You register one object with four methods. Your plugin needs no code of Toolkit and no `composer` dependency on it, so
it keeps working on a panel without Toolkit or Simplify.

## What Toolkit does with your counter

- For a server Toolkit cannot count itself, the first registered counter whose `supports()` says yes is used. The
  admin does not have to choose anything.
- Under Simplify › Toolkit › Player counts the admin sees your counter by its label. Per egg they can choose it (also
  for an egg Toolkit could count itself), choose another protocol, or switch the count off.
- Order: Boy132's Player Counter for an egg that has a game query there, then the admin's choice for the egg, then
  Toolkit's own count, then a registered counter.
- Toolkit keeps your answer for 30 seconds and "no valid response" for 2 minutes, so `count()` is not called on every
  page view. You do not need a cache of your own for Toolkit.
- Every error your object throws is caught and reported to the panel's log; the server then shows no count.

## Register

Tag your object in the container, in the `register()` method of your plugin's service provider:

```php
$this->app->singleton(MyPlayerCounter::class);
$this->app->tag([MyPlayerCounter::class], 'simplify.toolkit.player-counts');
```

The tag is a plain string. Without Toolkit nothing reads it and nothing happens.

## The four methods

| Method | Returns | What it is |
| --- | --- | --- |
| `id()` | `string` | A fixed name of your own: `a-z`, `0-9` and `-`, starting with a letter or digit, at most 24 characters. Toolkit stores the admin's choice under it, so never change it. |
| `label()` | `string` | The name admins see, for example `Universal Query Port`. At most 60 characters. |
| `supports(Server $server)` | `bool` | Whether you can count this server. Decide it from the server's own data (egg, variables, your own configuration). **No network request**: Toolkit calls this for the settings page and for every server it cannot count itself. |
| `count(Server $server)` | `array` | The answer, see below. This is where you ask the game. |

`$server` is Pelican's `App\Models\Server`. Toolkit gives you only that model: no password, token or other secret.
What your counter needs to reach the game it reads itself.

An object that misses one of the four methods, or whose `id()` does not fit the pattern, is ignored. Of two counters
with the same id the first one counts.

## The answer of `count()`

| Key | Type | Required | What it is |
| --- | --- | --- | --- |
| `online` | `bool` | yes | `true`: the game answered. `false`: the game was asked and says it is offline. |
| `players` | `int` | when online | Players online now, 0 to 99999. A real integer, not `"3"`. |
| `max` | `int` or `null` | no | The most players. `null` (or left out) when the game does not tell. |
| `names` | list of `string` | no | The players' names, when the game gives them. At most 100 names of 64 characters are kept. |
| `version` | `string` | no | The game's version, at most 60 characters. |

### The three outcomes

| You return | Meaning | What Toolkit does |
| --- | --- | --- |
| `['online' => true, 'players' => 3, ...]` | The game answered. | Shows the count. Asks again after 30 seconds. |
| `['online' => false]` | The game was reached and says it is offline. | Shows no count. Asks again after 30 seconds. |
| `[]` | No valid response: a timeout, a refused connection, an answer you could not read. | Shows no count. Asks again after 2 minutes, so a game that never answers does not slow the panel down. |

An exception, an answer without a boolean `online`, or `online => true` without a valid `players` is treated as `[]`.

### No maximum

When `max` is `null`, left out or `0`, Toolkit takes the most players from the egg's own variable (`MAX_PLAYERS`,
`MAXPLAYERS`, `SERVER_MAX_PLAYERS` and the like) when there is one. Otherwise the card shows the count without a
maximum.

### Names

Toolkit accepts and cleans the names, and at this moment shows them nowhere. They never appear on a server card or in
the public server list. Showing them on the server page, for people who may see that server, is planned as a later
step that an admin can switch off.

### What Toolkit cleans

Control characters and Minecraft-style colour codes (`§a`) are removed from `version` and `names`, text is cut to the
lengths above, and numbers outside 0 to 99999 make the answer invalid. Send plain text; do not send HTML.

## A complete example

```php
<?php

namespace Acme\Query;

use App\Models\Server;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

final class AcmePlayerCounter
{
    public function id(): string
    {
        return 'acme-query';
    }

    public function label(): string
    {
        return 'Acme Query';
    }

    /** Only data the panel already has: no network request here. */
    public function supports(Server $server): bool
    {
        return in_array('acme-game', (array) $server->egg->tags, true);
    }

    /** @return array{online?: bool, players?: int, max?: int|null, names?: list<string>, version?: string} */
    public function count(Server $server): array
    {
        $allocation = $server->allocation;
        if ($allocation === null) {
            return [];
        }
        try {
            // The game's own status page, on the port that belongs to this server. Keep the timeout short.
            $response = Http::timeout(2)->connectTimeout(1)->get('http://'.$allocation->ip.':'.$allocation->port.'/status');
        } catch (\Throwable) {
            return [];                                  // nobody answered: no valid response
        }
        $status = $response->json();
        if (! $response->successful() || ! is_array($status)) {
            return [];                                  // an answer we cannot read: no valid response
        }
        if (($status['state'] ?? '') !== 'running') {
            return ['online' => false];                 // the game answered and says it is offline
        }

        return [
            'online' => true,
            'players' => (int) ($status['players'] ?? 0),
            'max' => isset($status['slots']) ? (int) $status['slots'] : null,
            'names' => array_values(array_filter((array) ($status['names'] ?? []), 'is_string')),
            'version' => (string) ($status['version'] ?? ''),
        ];
    }
}

final class AcmeQueryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AcmePlayerCounter::class);
        $this->app->tag([AcmePlayerCounter::class], 'simplify.toolkit.player-counts');
    }
}
```

If your plugin already has a result object of its own, `count()` only has to map it to the five keys above.

## Rules for a counter

- **Be quick.** `count()` runs while a page loads. Answer within about 2 seconds, with a timeout on every connection.
- **`supports()` asks nothing over the network** and does not throw.
- **Ask only this server.** Use the ports and addresses that belong to the server you were given, never another
  service on the node.
- **Keep secrets to yourself.** A password or token your counter uses is never put in the answer, an error message or
  a log line.
- **Do not depend on Toolkit.** No `use Simplify\Toolkit\...` in your counter; the tag is all that connects the two.
- **Keep `id()` and the meaning of the keys the same** between versions of your plugin.

## What stays the same

The tag `simplify.toolkit.player-counts`, the four methods and the five keys of the answer are a fixed contract.
Toolkit will not rename or remove them without a new major version; new optional keys may be added, and unknown keys
are ignored.

## Without Toolkit: Simplify's own hook

A plugin that wants to put a player count on Simplify's cards without Toolkit can register as a Simplify add-on and
answer `Addon::serverInfo(Server $server)` with `players` and `max_players` (see `ADDONS.md` in the
[Simplify repository](https://github.com/jerajerajerajera/Simplify)). The counter described on this page is the
simpler way when Toolkit is installed: Toolkit does the caching, the cleaning and the admin's choice per egg.

## Try it

1. Install your plugin and Simplify Toolkit on a test panel.
2. Open Simplify › Toolkit in the admin area and go to Player counts. Your label is named above the table, and eggs
   you support show "From a plugin".
3. Start a server of such an egg and look at its card. Stop the game inside the server, or block its port, to see the
   other two outcomes.
