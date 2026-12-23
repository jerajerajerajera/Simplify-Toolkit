# Simplify Toolkit

A [Pelican](https://pelican.dev) plugin with handy tools for your servers: the helping hands that do not belong in
the [Simplify](https://github.com/jerajerajerajera/Simplify) core. New tools are added here over time. Today it has:

## Highlights

- Add Minecraft plugins and mods from Modrinth, Hangar, SpigotMC and CurseForge, and keep them up to date.
- One Settings page per server: name, start command, variables and, on Minecraft, the MOTD, server settings and icon,
  without editing files.
- Players online, whitelist, operators and bans in one place.
- Automatic backups that only ever delete their own backups.
- Player counts on the server cards for Minecraft and many other games.

## All features

### Plugins and mods (Minecraft)

- Plugins for Paper, Purpur, Folia, Spigot, Bukkit, Velocity, Waterfall and BungeeCord; mods for Fabric, Forge,
  NeoForge and Quilt.
- Search Modrinth, Hangar, SpigotMC and CurseForge, one site or all of them, with popular plugins or mods for your
  server's type and version on top.
- See which release fits your server; a release for another version asks first, with Install anyway.
- Update an installed plugin or mod to the newest release, switch it off and on, or remove it. Replaced and removed
  files are moved to a backup folder on the server, never deleted.
- After a start, a plugin that failed to load is switched off, with the reason (and Explain's button with Simplify
  Explain).
- On a modpack server the modpack is one row, with its mods folded under it.
- Your own CurseForge key, or the panel's; keys are tested before they are saved and stored encrypted.

### Settings

- One Settings page per server with its name and description, start command, image and variables. It takes over
  Pelican's Settings and Startup pages, and one Save writes every change.
- On Minecraft: the MOTD with colours and a preview, game mode, difficulty, maximum players, view and simulation
  distance, spawn protection, PvP, hardcore, flight, whitelist, the server icon (upload, or the modpack's icon) and the
  EULA, without editing `server.properties`.
- After a change, also a file saved in Pelican's file manager, the server shows Restart needed with Restart now,
  Restart in a few minutes or Dismiss.
- **Server software** on a Minecraft Java server: other software, another Minecraft version or a modpack, from the eggs
  on the panel. It needs the server stopped, a recent backup (**Create backup** is right there when one is missing) and
  the server's name typed. The server is reinstalled; its worlds and files stay, and if it fails the old settings come
  back. The button says what it does ("Change to Paper 1.21.4"); Save never reinstalls. A copy of the old settings is kept under `storage/app/simplify-toolkit/software/`.
- Other add-ons can add their own sections to this page.

### Modpack

A server with a modpack (Modrinth, CurseForge, FTB) has a page **Modpack** in its menu: the pack, the version it runs and
the newest, with one button. **Update to …** stops the server, makes a backup, installs the version and starts the server
again; the steps show on the page and the outcome comes in the bell. It runs from Pelican's scheduler, so no queue worker
is needed. If the server does not stop or the backup fails, nothing changes. With Simplify, a new version also shows on the
server's card and in the menu; **Don't remind me** turns that off for a server whose pack should stay as it is.

### Players (Minecraft)

- Who is online, the whitelist, operators and bans, with whitelist, OP, kick and ban. Only OP, Kick and Ban ask first.

### Automatic backups

- A backup every so many minutes per server, keeping a set number of recovery points, optionally only when the server
  was used. New servers get the panel's standard schedule. Only these automatic backups are ever deleted.

### Player counts

- Players on Simplify's server cards for Minecraft (Java and Bedrock), Steam games such as Valheim, Enshrouded and
  V Rising, FiveM/RedM, Palworld, ARK: Survival Ascended and Factorio, found by what the egg is.
- Per egg: the protocol and the query port (the game port, the game port plus a number, or an egg variable), or Off.
  With Boy132's Player Counter installed, its count is used.
- Other plugins can bring their own player counter for games Toolkit cannot ask itself. It is used by itself for
  the eggs it knows, and can be chosen or switched off per egg ([for plugin makers](docs/player-count-providers.md)).

### Console

- Quick commands for Minecraft under the console.

It works on its own, and shows up inside Simplify when both are installed.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/plugins-desktop-dark.png">
  <img src="docs/screenshots/plugins-desktop-light.png" alt="The Plugins page of Simplify Toolkit" width="720">
</picture>

## With Simplify

With [Simplify](https://github.com/jerajerajerajera/Simplify) installed, a running Minecraft server shows its
players, MOTD, version and server icon on its card and page, and its software, version, modpack and players in the
server list on your website (event `simplify.embed.server`). Automatic backups is a tab of Backups & tasks in the
server menu, and Toolkit also shows up in Simplify's add-on list. From Simplify 2.0 (add-on API 9) Pelican's Settings
and Startup leave the server menu, since Toolkit's Settings page holds them. From Simplify 2.0 (add-on API 8) the panel's
CurseForge key and automatic backups are Toolkit's section of Simplify settings › Add-ons; Toolkit's own settings page
then leaves the menu. From add-on API 19 they stand at their subject in the Admin menu: Servers › Defaults for new servers,
Servers › Player counts and Connections › CurseForge & Steam.

With [Simplify Explain](https://github.com/jerajerajerajera/Simplify-Explain) installed, a plugin that was switched
off after a start gets Explain's question button next to the reason (render hook `simplify::problem.actions`, id
`simplify-toolkit:plugin-off:<id>`). Explain then reads the console lines saved at that start, on the panel; only
users who may read the server's files get the button.

## For other Simplify add-ons

Four parts are meant to be used by other add-ons, behind `class_exists()`, and keep their signature:

- `Simplify\Toolkit\Filament\Components\MotdEditor::make('motd')->serverName(string|Closure)->iconUrl(string|Closure|null)`:
  the MOTD editor of the Settings page as a Filament field. Its state is the MOTD with `§` codes, at most 512
  characters, as `server.properties` holds it. CSS and JavaScript come with the field.
- Sections on a server's Settings page: tag an object `simplify.server-settings-sections`
  (`Simplify\Toolkit\Services\SettingsSections::TAG`) with `serverSettingsKey(): string`,
  `serverSettingsSections(Server $server): array` (a list of Filament `Section`s, each with a heading and an icon; `[]`
  when they do not apply), `serverSettingsFill(Server $server): array`, `serverSettingsSave(Server $server, array
  $state): bool` and, optionally, `serverSettingsVariables(Server $server): array` (egg variables the sections handle,
  left out of Startup). The sections' state is at `data.sections.<key>`; Save calls `serverSettingsSave` only when it
  changed; `false` keeps the changes unsaved, and a `ValidationException` with keys `data.sections.<key>.<field>` shows its message at that field. The page shows one of five parts at a time (General, Game, Software,
  Resources, Advanced); a section picks its part with `->extraAttributes(['data-tk-part' => 'resources'])`. Without
  one, Server Maker's sections go under Resources and those of other add-ons under Advanced.
- `Simplify\Toolkit\Services\AutomaticBackups::save(?Server $server, array $values)` with `enabled`, `every_minutes`
  (30 to 10080), `keep` (1 to 100) and `only_when_used`, all required and validated; `null` for the panel's own row.
  `AutomaticBackups::panel()` gives the panel's values, which new servers get on their own.
- `Simplify\Toolkit\Services\Keys::curseForge(?User $user = null): string`: the CurseForge API key to use, the
  user's own key before the panel's, or `''` without one. Both are tested with CurseForge before they are saved.
  `Keys::get(Keys::CURSEFORGE, ?User $user): ?string` gives only that person's own key, `null` without one (without
  a user: the panel's key).

## For themes and custom CSS

Toolkit's stable classes are in **`resources/theme-hooks.json`**, in the shape of Simplify's list (Simplify's
`ADDONS.md`, "Stable classes and tokens"). With Simplify 2.0 (add-on API 17) `ToolkitAddon::themeHooks()` hands them to
Simplify, so the Themes add-on lists them next to Simplify's own. Every class starts with `tk-`; a state is an `is-…`
class next to it (`.tk-row.is-off`).

A name in that list is a promise: it is never renamed or removed without notice. The old name keeps working next to the
new one for at least one release, is listed under `deprecated` and named in the CHANGELOG; only a new major version
removes it. `tests/theme-hooks.php` fails when a listed class is missing from the markup, or leaves the list without a
deprecation (`tests/theme-hooks.names` holds every name ever promised). Everything not in the list, such as the order of
elements or a `span` inside a row, can change in any release: style a part by its class, never by its place.

Buttons, fields and chips take their corners and button height from Simplify's part tokens (`--ps-radius-btn`,
`--ps-radius-field`, `--ps-radius-badge`, `--ps-btn-h`), so a theme that changes those reaches Toolkit too.

## For other plugins: player counters

Any Pelican plugin can count the players of a game Toolkit cannot ask itself and hand the result to Toolkit, without
depending on Toolkit. Tag one object `simplify.toolkit.player-counts`
(`Simplify\Toolkit\Services\CounterPlugins::TAG`) with `id(): string`, `label(): string`,
`supports(Server $server): bool` (no network request) and `count(Server $server): array`. The answer holds `online`
(bool), `players` (int), `max` (int or null), and optionally `names` and `version`: `online` false when the game says
it is offline, `[]` when there was no valid response. Toolkit keeps the answer, cleans it, and lets an admin choose
the counter or switch it off per egg. Names are accepted and shown nowhere yet.

The full description with an example is in [docs/player-count-providers.md](docs/player-count-providers.md). The tag,
the methods and the keys of the answer keep their meaning.

## Install

Install Simplify Toolkit from the [Pelican Hub](https://pelican.dev). Updates come from the Hub only.

## What it sends where

Server files (`server.properties`, `eula.txt`, `server-icon.png`, the `plugins` and `mods` folders) are read and
written through Wings, like Pelican's own file manager. Outside services, only when you use the feature:

| Service | When | What is sent |
| --- | --- | --- |
| `api.modrinth.com` | Plugins or Mods page: searching, installing; "Use the modpack's icon"; the version of a Modrinth modpack; its versions for Update pack and Server software | the search text, loader and Minecraft version; project and version ids |
| `hangar.papermc.io` | Plugins page on Paper, Purpur, Folia, Velocity and Waterfall | the search text, platform and version; the plugin's name |
| `api.spiget.org` (SpigotMC) | Plugins page on Paper, Spigot, Bukkit and BungeeCord | the search text; the resource id |
| `api.curseforge.com` | Plugins or Mods page, only when a CurseForge API key is set; Simplify Embed's server list and Update pack for a CurseForge modpack, only with the panel's key | the search text, loader and version; the project and file id; the key |
| `api.feed-the-beast.com` and its image host | "Use the modpack's icon"; the name, version and versions (Update pack) of an FTB modpack | the modpack's id |
| `piston-meta.mojang.com` | Server software: the list of Minecraft versions (cached six hours) | nothing but the request |

The player count comes from the Minecraft server itself: the panel asks the server's own port what every Minecraft
client asks it for the server list, at most every 30 seconds. For other Steam games (Valheim, Enshrouded, V Rising,
Counter-Strike, …) the panel asks Steam's server query (A2S_INFO) on the query port the egg names, the port after the
game's port or the game's port itself. Palworld does not answer that query: its players come from its remote console
(`ShowPlayers`, with the egg's admin password), only while the remote console is on. Players of a Palworld server are
counted only when its remote console port is one of the server's own ports. The same holds for the port of its REST
API: the admin password never goes to a port that is not the server's. The admin password is the egg's
`ADMIN_PASSWORD` (or another variable named for it, such as `SRV_ADMIN_PW`), else `AdminPassword` in the server's own
`Pal/Saved/Config/*/PalWorldSettings.ini`, read through Wings at most every ten minutes. Nothing leaves the panel and the game servers;
a game that does not answer is asked again after two minutes.
Which count fits is read from the egg: its Steam app id, tags, features and variables, and its name last. Bedrock
servers are asked Bedrock's own ping and FiveM and RedM their `/dynamic.json`, both on the game's port. ARK: Survival
Ascended (`ListPlayers`) and Factorio (`/players online count`, only while the egg's `RCON_ENABLED` is on) are asked on
their remote console with the password from the egg (`ARK_ADMIN_PASSWORD`, `RCON_PASSWORD`), under the same rules as
Palworld: only on `RCON_PORT` when that port is the server's own, only on the node itself, never on an alias, and the
password is never shown, stored or logged. Where a game's answer is known to be wrong, Toolkit corrects it: Valheim
with crossplay shows no count, and the most players comes from the egg's variable when the answer has none.
Under Simplify › Toolkit › Player counts an admin can choose per egg the protocol (Minecraft Java or Bedrock, Steam,
FiveM/RedM, Palworld's REST API or remote console, or Off) and the query port (the game port, the game port plus a
number, or an egg variable). With Boy132's [Player Counter](https://pelican.dev/plugins/player-counter) installed,
an egg that has a game query there takes its count from Player Counter.
A player counter that another plugin registers is called inside the panel with the server it should count; Toolkit
gives it no password or other secret, and what that plugin sends where is described by that plugin.

Installing a plugin or mod asks Wings to download the file itself, only from `cdn.modrinth.com`,
`hangarcdn.papermc.io`, `api.spiget.org`, `edge.forgecdn.net` or `mediafilez.forgecdn.net`. A plugin that the site
only offers as a link to another website is not installed; the page links to the site instead.
Replaced and removed files are moved to `.simplify-toolkit-backups` on the server, never deleted. After installing a
plugin, the Plugins page reads `logs/latest.log` of the next start and switches the plugin off (`.jar.disabled`) when
it failed to load.

CurseForge only answers apps with an API key. An admin can save one for the whole panel under Simplify → Toolkit,
and every user can save their own from the Plugins or Mods page; a user's own key goes first. Keys are tested
with CurseForge before they are saved, stored encrypted with the panel's `APP_KEY`, and never shown again.

## Development

- `bash tests/run.sh` runs the checks that need no panel, including `tests/hub-check.py`.
- `pint` formats the code (Laravel preset).
- `python3 scripts/build-package.py` builds the zip for the Hub.

## License

Source available, see [LICENSE.md](LICENSE.md). Copyright (c) 2026 Jeroen (jerajerajerajera).
