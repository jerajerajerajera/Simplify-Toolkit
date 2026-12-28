# Changelog

## Unreleased

## 2.0.0-rc.12

- Fixed: on a phone, the row of quick commands under a Minecraft console was missing on Pelican 1.0.1. Its buttons also work again after going back to the console with the browser's back button.

## 2.0.0-rc.11

### Changed
- With the newest Simplify, its settings are one page in the Admin menu, Settings › Plugins › Toolkit:
  automatic backups, the CurseForge key and, folded, player counts.
- Changed: with the newest Simplify, a server's Settings shows its parts (General, Game, Software …) as words on one line with
  Save at the end, and the two columns of Plugins and Players keep room on both sides of their line.

## 2.0.0-rc.10

### New
- **Modpack** has its own page in the server menu, only on a server with a modpack. It shows the installed version, the
  newest one and Update pack (which was under Settings). With Simplify the server's card and the menu show it when a new
  version is out.
- **Don't remind me** on that page, for a pack you want to keep as it is because a new version could break your world:
  the card and the menu then say nothing about new versions of that server's pack. The page itself still shows them.

### Changed
- Settings › Software: the button that reinstalls the server says what it does, "Change to Paper 1.21.4", and is no
  longer Save. Save on that page never reinstalls anything.
- With the newest Simplify, Toolkit's settings stand at their subject in the Admin menu: automatic backups under Defaults
  for new servers, player counts under Servers, and the CurseForge key under Connections. Automatic backups that are
  paused by the host say so.

### Fixed
- Update pack: when the backup failed, the server stayed off although "Nothing changed". A server that was on and had
  to start afterwards is started again. How far an update is, is now kept in the database, so clearing the panel's
  cache halfway no longer leaves the server off (TK-B30).
- Installing a new version of a plugin or mod first moved the old file away and then downloaded the new one, so a
  failed download left the server without that plugin. The download now comes first and the files are swapped after
  it; when something fails, the old file stays in use (TK-B31).
- Automatic backups no longer stands loose in the menu of a server that is suspended, installing or being restored
  (TK-B32), and the line that says they are paused points to the Toolkit settings, where the switch is (TK-B33).

## 2.0.0-rc.9

### Fixed
- Update pack on an FTB (NeoForge) pack: the server did not start after the update ("Unable to access jarfile
  start-server.jar"), while the bell said it was updated. The egg's install script left the old NeoForge next to the
  new one and then could not link `unix_args.txt`. The old loader files now go before the pack is installed again, and
  an installation that leaves no start file is reported in the bell instead of started (TK-B28).
- Update pack and Change software could not make their backup when the server's backups were full (for example 3 of
  3) or off (a backup limit of 0, often on a server moved from Pterodactyl), and said "delete an old backup". The
  update now makes one extra backup above the limit, and says so; the limit itself stays as it is, and never more than
  one backup goes above it. The button reads **Backup and update to …** (TK-B29).

### Changed
- **Settings** of a server is simpler: five parts (General, Game, Software, Resources, Advanced) instead of seven
  sections on one long page, and one part is shown at a time. SFTP details are folded away under General. Software
  has Update pack and **Change software** together; Change software opens in three steps (Choose, Backup, Confirm).
  Resources holds Server Maker's Performance and the limits; Advanced holds Startup and notifications. Other add-ons
  can place a section with `data-tk-part` (README).

### Added
- **Server software** on the Settings page of a Minecraft server, also without Simplify Server Maker: switch to other
  software, another Minecraft version or a modpack. Only software that is on the panel (its eggs) is offered. It needs
  the server stopped, a successful backup from the last 30 minutes and the server's name typed; where the backup is
  missing, **Create backup** sits right next to that message. If the reinstall fails, the old settings come back.
  Simplify Server Maker leaves its own Server software out once this Toolkit is installed.

## 2.0.0-rc.8

- Added: **Update pack** under a modpack server's Settings (Modrinth, CurseForge and FTB). It shows the pack, the version it runs and the newest version, with one button "Update to …". It stops the server, makes a backup, installs the version and starts the server again, with the steps on the page and the outcome in the bell; no server name to type. Another version can be picked in the confirmation. If the server does not stop or the backup fails, nothing changes. Works with and without Simplify Server Maker. Thanks to Jeroen for the idea.

## 2.0.0-rc.7

- Fixed: on a server's Settings page, the list of sections (Server Information, Minecraft, Startup, Server software…) did nothing when clicked. Each item now jumps to its section, and a link to a section opens there. Thanks to Jeroen for the report.
- Fixed: on the Plugins and Mods page, Update all and Update selected no longer show as grey buttons that do nothing when they do not apply (Pelican 1.0.0). They only show when they work, and then with their hover.

## 2.0.0-rc.6

- For custom CSS and themes: every CSS class of Toolkit now starts with `tk-` (was `sm-`), one prefix per plugin. Toolkit's buttons, fields and chips take their corners and button height from Simplify's part tokens (`--ps-radius-btn`, `--ps-radius-field`, `--ps-radius-badge`, `--ps-btn-h`), so a theme reaches them too; with Simplify's own look nothing changes. Toolkit's stable classes are listed in `resources/theme-hooks.json`, and with Simplify 2.0 (add-on API 17) the Themes add-on lists them next to Simplify's own; a listed name is never renamed or removed without notice (README, "For themes and custom CSS"). Deprecated: `sm-quick-commands`, use `tk-quick-commands`; the quick commands row keeps the old class next to the new one until 3.0.0, for older Simplify versions.
- Faster player counts after a start: when a game did not answer while the server was still starting, Toolkit asks again as soon as the server runs, and in the first five minutes after the start it asks again after 30 seconds instead of two minutes. Thanks to Markus for the idea.
- Plugins & mods: tick plugins or mods and choose Update selected, or Update all in the head of the installed list. Each gets its newest release for the server's version, one after another; one that is only made for another version is skipped and named (its own Update still asks first).
- Fixed: a server that is off or was never started no longer shows "Restart needed" and "Restart now" after a change; it loads the change when it starts.
- Without Simplify, Toolkit's settings pages now show "Changes made" with Discard and Save too, and ask before you leave with unsaved changes.

## 2.0.0-rc.5

- New: other plugins can bring a player counter for games Toolkit cannot ask itself. Such a counter is used by itself for the eggs it knows; under Player counts an admin can choose it or switch it off per egg. A count without a most-players number is accepted. Thanks to Markus for the idea.
- For developers: how to register a player counter is in `docs/player-count-providers.md` (tag `simplify.toolkit.player-counts`).
- Player counts work by themselves for more eggs, without a choice per egg: Minecraft Bedrock (also GoMint and Waterdog PE), FiveM and RedM, Minecraft eggs known only by their `minecraft` tag, Purpur with Geyser, and Source or GoldSrc games without a Steam app id in their egg (Garry's Mod - Reworked).
- New: players of ARK: Survival Ascended and Factorio, from the game's remote console with the password from the egg's variables. As with Palworld, the question only goes to the remote console port when that port belongs to the server, and only to the node itself. Factorio is only asked while the egg has its remote console on.
- Fixed: Steam games with their query port in `QPORT` or `UPDATE_PORT` (and Avorion) are found; Steam games with "forge" in their name (Arma Reforger, Citadel: Forged with Fire) are asked Steam's way.
- Fixed: Valheim with crossplay shows no player count instead of a wrong 0. The most players comes from the egg's variable when the game gives none or a wrong one (The Front, Rust above 255, FiveM).
- Faster: the address and port that answered are asked first the next time.
- Fixed: Arma Reforger, Citadel: Forged with Fire, Forgejo and Terraria Vanilla no longer get Toolkit's Minecraft pages; "forge" and "vanilla" in an egg's name only count for Minecraft eggs.
- Fixed: Palworld player counts (REST API and remote console) also find the admin password in another egg variable for it or in the server's own `PalWorldSettings.ini`, not only in `ADMIN_PASSWORD`. Thanks to Markus for the report.
- Hardening: Palworld's admin password only goes to the node itself, never to an allocation's alias. Every player count only asks on a port that belongs to the server.

## 2.0.0-rc.4

- Fixed: a player count chosen in an egg's Edit window under Simplify settings › Add-ons › Toolkit was not saved. Apply now shows "Changes made", and Simplify's Save stores the choice.

## 2.0.0-rc.3

- Changed: updates come from pelican.dev, the Pelican Hub's new address. Panels with the Hub key get beta updates again.
- "The server does not answer" on Players and on Plugins/Mods gets Explain's button when Simplify Explain is installed, like Toolkit's red messages. Without Explain nothing changes.
- For developers: the list of connections between Simplify's plugins (`docs/koppelingen.md`) and its check are in this repository too.

## 2.0.0-rc.1

- First release candidate of 2.0.0.
- Players of a Palworld server are counted only when its remote console port (or the port of its REST API) is one of the server's own ports. Before, the question went, with the admin password, to the port in the egg variable, also when that port was not the server's. A server with another port filled in shows no players until an admin gives that port to the server.
- Hardening: Palworld's player count never sends an admin password that holds line breaks or other control characters to the remote console port. Such a password cannot work in the game either.

## 2.0.0-beta.20

- **Player counts** under Simplify › Toolkit: choose per egg how the server cards count players (Minecraft Java or Bedrock, Steam, FiveM/RedM, Palworld's REST API or remote console, or Off) and on which query port (the game port, the game port plus a number, or an egg variable). An allocation on 0.0.0.0 or a local address is also asked on its alias, unless that is switched off. With Boy132's Player Counter installed, an egg with a game query there takes its count from Player Counter.
- Server cards also show the players of other Steam games, such as Valheim, Enshrouded and V Rising, from Steam's server query; Palworld's from its remote console. A game that does not answer shows no player count.
- The quick commands' row on a phone takes the console's colour from Simplify (`--ps-console-card`), so it follows a theme.
- Thanks to belzebub58 for the ideas behind the player count for other games and the choice per egg.

## 2.0.0-beta.15

- Install no longer asks "Install anyway" for a release that is made for the server's version; only a release for another version asks first, with an "Install anyway" button.
- On the Players page only OP, Kick and Ban ask first. Whitelist, Unwhitelist, DeOP and Unban run at once again, instead of asking with the text of Kick.
- The MOTD editor also works the first time it shows inside another page's step (the Minecraft step of the Server Maker); before, its colours and buttons only worked after a reload.
- On a phone the Plugins (or Mods) page keeps to the width of the screen, so the Install buttons are in view.
- On Pelican 1.0.0-rc.4 the Minecraft part of the Settings page keeps to the width of the content card, on a phone and on a narrow computer screen. Before, the ends of the MOTD buttons and of the fields were cut off.
- The choices in the **Restart needed** menu and the ⋯ menu of the Settings page show their text again, instead of only an icon.
- While the server's files cannot be reached, the MOTD editor is switched off like the other Minecraft fields, and Save says "Not saved" instead of nothing.
- Checks: the panel smoke and the browser check also run on Pelican 1.0.0-rc.4.

## 2.0.0-beta.10

- Released together with Simplify 2.0.0-beta.10, which runs the new code right after an update (no "Unable to find component" error).

## 2.0.0-beta.7

- On a phone, the quick commands of a Minecraft console sit just above the command line again, no longer over the console's title row.
- The Settings page has its title and subtitle in one row with its buttons, the server's panel icon has a label, and nothing on the page scrolls sideways.
- The browser no longer fills a saved panel password into the CurseForge key fields, which marked the page as changed.
- CI opens the Settings page and a Minecraft console in a real browser, on a computer and a phone.

## 2.0.0-beta.6

- Static analysis (PHPStan level 5) finds nothing left in Toolkit's code, so its list of known findings is empty. The live player count no longer asks a server without an allocation for its status.
- All of Toolkit's own styles take Simplify's design tokens (`--ps-*`) when it is installed and Pelican's otherwise, and the layout of the Plugins and Players columns inside Simplify's server page is Toolkit's own now instead of the core's.
- One Settings page per server takes over Pelican's Settings and Startup pages and Toolkit's Minecraft page: the server's name, description and SFTP details, the Minecraft settings, the start command, image and variables, other add-ons' sections (such as Server Maker's) and the limits, with a list of sections beside them (a row of chips on a phone). One Save writes only the parts that changed; Reinstall and Copy server ID are in the ⋯ menu. The addresses of Pelican's Settings and Startup and of the former Minecraft page lead to the right section. With Simplify 2.0 (add-on API 9) Pelican's Settings and Startup leave the server menu; without Simplify the page keeps Pelican's look, with Pelican's backup notification switches as a section.
- Quick commands (list, say, time set day, weather clear, save-all) above the console of a Minecraft server on a phone come from Toolkit now, with or without Simplify, for whoever may send commands.
- The Plugins (or Mods) page has its own name as title and "Paper 1.21.1 · Modrinth, Hangar, SpigotMC, CurseForge" as subtitle; choosing the software and version, when Toolkit cannot tell them from the server, is a filter button in the title bar.
- Checks: every run of the tests also looks for keys, tokens and passwords in the repository (`tests/secrets.sh`), and Dependabot keeps the GitHub Actions of the workflows up to date.
- With Simplify 2.0 (add-on API 9), Toolkit names its automatic backups page as a tab of Backups & tasks itself, so the core no longer needs to know Toolkit's classes.
- Save is a text button "Save" with the floppy icon, last on the right, on every Toolkit page (Minecraft settings, Backups & tasks, Toolkit settings), as on Simplify's own pages.
- Removing Toolkit keeps its data (keys, backup plans, installed plugins), so installing it again finds every setting. CI now updates from 1.3.1 with every setting filled in, removes and installs Toolkit again, and puts the previous release back over it.
- With Simplify 2.0 (add-on API 8), Toolkit's settings (the panel's CurseForge key and automatic backups) are its section of Simplify settings › Add-ons, and Toolkit's own settings page leaves the menu. Without Simplify the page stays, with the same form.
- Automatic backups recognise their own backups in every language, so a change of the panel's language no longer leaves old ones behind, and they keep to the server's backup limit: the extra slot for a new backup is only taken when one of its own goes once it is done.
- With Simplify Explain, a plugin that was switched off after a start gets Explain's question button right after the reason, and Explain reads the console lines saved at that start. This replaces the Explain button in the log lines window.
- Checks: PHPStan (level 5) runs in CI, and the panel smoke also runs with the real Simplify core (main) instead of a stub.

## 2.0.0-beta.5

- The Pelican Hub accepts the repository again: a test no longer uses `eval()`, and the Hub check now also refuses `eval`, `assert` and `create_function`.

## 2.0.0-beta.4

- Version aligned with Simplify 2.0.0-beta.4.

## 2.0.0-beta.3

- Simplify Embed's server list gets a client download for modpacks: the installed version's page on Modrinth, the installed file on CurseForge (with the panel's CurseForge key) and the modpack's page on FTB. CurseForge modpacks also get their name, version and icon.

## 2.0.0-beta.2

- CurseForge is back on Simplify's Connections page (account menu): a row for your own CurseForge key, next to Steam. It saves only a key CurseForge accepts, and Remove is in its ⋯ menu.
- For other add-ons: `Keys::curseForge(?User)` is a stable API (README), so they can use the CurseForge key saved in Toolkit.

## 2.0.0-beta.1

- First version on the Hub.

## 1.4.0

- Minecraft settings, Automatic backups and the admin settings keep their changes until Save: with Simplify a "Changes made" bar offers Discard and Save, and leaving the page asks first. A save that does not reach the server keeps the bar.
- The repository download (the Hub's zip) holds only the plugin: no docs, tests, scripts or workflows.
- Releases: a version with a suffix, like 2.0.0-beta.1, becomes a GitHub pre-release.
- Checks: a change to docs or Markdown only skips the panel smoke; tests and pint still run.

## 1.3.1

- Admin settings: with Simplify installed the page no longer scrolls; only the settings scroll, under the Save button.

## 1.3.0

- Plugins and Mods pages: update a plugin or mod that was added here to its newest release (back from 0.7.0). When the
  newest release is made for another Minecraft version, Toolkit asks first. The old file goes to the backup folder.
- Plugins and Mods pages: search one site (Modrinth, Hangar, SpigotMC or CurseForge) or all of them, as in 0.7.0.
  Only the sites that fit the server show.
- A file saved in Pelican's file manager while a Minecraft server runs gives "File changes saved, restart to load
  them" and the same "Restart needed" reminder as a change on the Minecraft or Plugins page (back from 0.7.0).
- Players page: a player head that cannot be loaded shows the user icon instead of a broken image.
- Plugins and Mods pages on a phone: the button next to a box's title goes under it, so the title keeps its line.

## 1.2.2

- Smaller: the old Minecraft block for under the console is gone. Simplify has not shown it since 1.3.9; the server card and the Minecraft page show the same.

## 1.2.1

- Players page: a long whitelist scrolls inside its own box instead of running over Operators and Banned players.

## 1.2.0

- Players page (back from PelicanSimplify 0.7.0): who is online, the whitelist, operators and bans. Type a name or click
  one in a list, then Whitelist, Unwhitelist, OP, DeOP, Kick, Ban or Unban; OP, kick and ban ask first. Works while the
  server runs.
- Automatic backups (back from 0.7.0): a backup every so many minutes per server, keeping a number of recovery points,
  skipped while the server has not run. Only these automatic backups are ever deleted, and a new one is made before the
  oldest goes. Root admins set them per server; Toolkit's settings pause them for the panel and set what new servers
  get. Plans from 0.7.0 are taken over.
- Restart reminder (back from 0.7.0): after a change on the Minecraft or Plugins page, "Restart needed" shows on the
  server's card and in the page head, with Restart now, in 5 to 60 minutes, or dismiss. It goes away once the server
  has started again.
- A plugin that was switched off after a start: next to its log lines, Simplify Explain's button asks why it did not load.
- Plugins and mods: the list before you search says it shows the popular ones for this server.

## 1.1.6

- Mods page on a modpack server: the modpack is one row in the installed list, with its name, version, the number of
  mods and a link to the modpack. Its mods fold away; the arrow on the row shows them one by one. Mods you added here,
  and mods that were switched off after a start, stay in the list.
- The installed list opens and reacts much faster with many mods: the pause and remove buttons are light buttons with a
  plain tooltip, and who may use them is checked once instead of once per row.
- In Simplify's server page each column scrolls on its own: scrolling the installed list no longer moves the search
  results.

## 1.1.5

- Toolkit settings: Save key, Test and Remove sit in the head of the page instead of a row of buttons inside the form. In
  Simplify's host mode they are in the title bar.
- Plugins/Mods: the button for your own CurseForge key sits in the head of its card.
- Minecraft: the MOTD preview runs edge to edge in its card, instead of a box inside the card.

## 1.1.4

- The Plugins and Mods page opens at once: its boxes stand straight away with placeholder rows, and the search results
  and installed plugins fill in once Wings and the plugin sites have answered. Before, the page only appeared after all
  of that, and the boxes jumped as their content arrived. The server's files are also read once instead of twice.

## 1.1.3

- The Plugins and Mods page follows Simplify's style: the pause, play, log and remove buttons of each installed plugin are
  Simplify icon buttons (a quiet bordered square, accent colour on hover) instead of large coloured icons, and your own
  CurseForge key has its own card under the installed plugins instead of a loose button above the page.

## 1.1.2

- Simplify 1.3's setup now also asks for the panel's CurseForge key, so a new panel is set up in one go. The key is checked with CurseForge before it is saved. On older Simplify versions, or without Simplify, nothing changes.

## 1.1.1

- Toolkit moves to the end of the Simplify group in the admin menu, which is now in A-Z order.

## 1.1.0

- Simplify Mods is now Simplify Toolkit (id `simplify-toolkit`): the place for handy tools that are not in the
  Simplify core. It shows as "Toolkit" in Simplify's add-on list and in the Simplify group of the admin menu.
- Coming from Simplify Mods: install Simplify Toolkit first, then uninstall Simplify Mods. Installed plugins, chosen
  loaders and saved CurseForge keys carry over.
- With Simplify 1.1 or later, a running Minecraft server shows its players, MOTD, version and server icon on its
  card and page in Simplify. Without Simplify, or with Simplify 1.0, nothing changes.

## 1.0.2

- Mods now sits in the Simplify group of Pelican's admin menu, together with the other Simplify add-ons,
  in the same order everywhere. This works with or without the Simplify core.

## 1.0.1

- Shows as "Mods" in Simplify's add-on list and settings, like the other add-ons.

## 1.0.0

- First version as its own plugin. Updates come from the Pelican Hub only.
- Minecraft page on each Java Minecraft server: the MOTD with colours as players see it, game mode, difficulty,
  players, distances, PvP, hardcore, flight and whitelist, without editing server.properties. Other lines in the
  file stay as they were. Accept the Minecraft EULA from the same page.
- Server icon on the same page: upload any picture (the middle square becomes 64 × 64), use the modpack's own icon
  on Modrinth and FTB modpacks, or remove it.
- Plugins page on Paper, Purpur, Folia, Spigot, Velocity and other plugin servers, Mods page on Fabric, Forge,
  NeoForge and Quilt: search Modrinth, Hangar and SpigotMC at once, one card per plugin, and install the newest
  release made for the server's version. A release for another version can be installed after a warning. Switch
  installed plugins off and on, or remove them; replaced and removed files go to a backup folder. When the egg does
  not say which loader or version the server runs, the page asks once.
- CurseForge on the Plugins and Mods pages once a CurseForge API key is saved: by an admin for the whole panel, or by
  a user for themselves. Keys are tested before saving, stored encrypted and never shown again.
- Protection after a start: a plugin installed through Simplify Mods is checked on the server's next start. When the
  log says it failed to load, it is switched off so the start after that is clean, with the log line and the lines
  around it on the Plugins page.
- With Simplify: players online, software, modpack and plugins on the server page, the software on the server tile,
  and a Settings button in the add-on list. With Simplify Embed: software, version, modpack, players and MOTD in the
  public server list.
