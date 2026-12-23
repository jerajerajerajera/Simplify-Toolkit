<?php

declare(strict_types=1);

namespace Simplify\Toolkit;

use App\Filament\Server\Pages\Settings as PelicanSettings;
use App\Filament\Server\Pages\Startup as PelicanStartup;
use App\Models\Server;
use App\Models\User;
use Closure;
use Filament\Forms\Components\TextInput;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\Button;
use Simplify\Core\Filament\Admin\Pages\Settings;
use Simplify\Toolkit\Filament\Admin\Pages\ToolkitSettings;
use Simplify\Toolkit\Filament\Server\Pages\Backups;
use Simplify\Toolkit\Filament\Server\Pages\ModpackPage;
use Simplify\Toolkit\Filament\Server\Pages\ServerSettings;
use Simplify\Toolkit\Livewire\CurseForgeConnection;
use Simplify\Toolkit\Livewire\ToolkitSettingsForm;
use Simplify\Toolkit\Services\Keys;
use Simplify\Toolkit\Services\Modpack;
use Simplify\Toolkit\Services\PackUpdate;
use Simplify\Toolkit\Services\RestartReminder;
use Simplify\Toolkit\Services\ServerInfo;
use Simplify\Toolkit\Services\Software;

/**
 * How Simplify Toolkit shows up inside Simplify, when Simplify is installed. Simplify only loads this class itself.
 */
final class ToolkitAddon extends Addon
{
    public function id(): string
    {
        return 'simplify-toolkit';
    }

    public function name(): string
    {
        return 'Toolkit';
    }

    public function description(): string
    {
        return __('simplify-toolkit::toolkit.addon.description');
    }

    public function icon(): string
    {
        return 'tabler-cube';
    }

    public function settingsUrl(): ?string
    {
        if (! ToolkitSettings::canAccess()) {
            return null;
        }

        // With Simplify's settings sections (add-on API 8): Toolkit's own section, opened.
        return method_exists(Settings::class, 'addonUrl') ? Settings::addonUrl($this->id()) : ToolkitSettings::getUrl(panel: 'admin');
    }

    /**
     * The CurseForge key and automatic backups as a section of Simplify settings › Add-ons (add-on API 8).
     *
     * @return class-string<ToolkitSettingsForm>
     */
    public function settingsForm(): string
    {
        return ToolkitSettingsForm::class;
    }

    /**
     * Toolkit's stable classes for themes and custom CSS (add-on API 17): the blocks of resources/theme-hooks.json.
     * What is listed there is kept; a name only goes with a deprecation (tests/theme-hooks.php).
     *
     * @return list<array<string, mixed>>
     */
    public function themeHooks(): array
    {
        $hooks = json_decode((string) @file_get_contents(dirname(__DIR__).'/resources/theme-hooks.json'), true);
        $blocks = is_array($hooks) && is_array($hooks['blocks'] ?? null) ? $hooks['blocks'] : [];

        return array_values(array_filter($blocks, 'is_array'));
    }

    /**
     * Automatic backups as a tab in Simplify's "Backups & tasks", between Backups and Schedules (add-on API 9).
     *
     * @return array<string, list<class-string>>
     */
    public function serverTabs(): array
    {
        return ['backups' => [Backups::class]];
    }

    /**
     * Pelican's Settings and Startup are sections of Toolkit's Settings page, so Simplify leaves them out of the menu
     * (add-on API 9). Their addresses lead to that page (RedirectReplacedPages).
     *
     * @return list<class-string>
     */
    public function replacedServerPages(): array
    {
        return ServerSettings::canAccess() ? [PelicanSettings::class, PelicanStartup::class] : [];
    }

    /**
     * Where Toolkit's settings are in the Admin menu, by what someone looks for (add-on API 19, V71). Lines that more
     * add-ons fill (new-servers, game-sites) are one line, with each add-on's part below the other.
     *
     * @return list<array{group: string, key: string, label: string, part: string}>
     */
    public function adminPages(): array
    {
        if (! ToolkitSettings::canAccess()) {
            return [];
        }

        return [
            ['group' => 'servers', 'key' => 'new-servers', 'label' => '', 'part' => 'backups'],
            ['group' => 'servers', 'key' => 'player-counts', 'label' => __('simplify-toolkit::counts.title'), 'part' => 'players'],
            ['group' => 'connections', 'key' => 'game-sites', 'label' => 'CurseForge', 'part' => 'keys'],
        ];
    }

    /** The modpack and its version instead of the egg's name, in the server's head and on its card (add-on API 19). */
    public function serverSoftware(Server $server): ?string
    {
        return Modpack::label($server) ?: null;
    }

    /** "Update to 1.8.4" on the card of a modpack server opens its Modpack page (add-on API 19). */
    public function tileLinks(Server $server): array
    {
        $version = PackUpdate::isPack($server) && PackUpdate::canUse($server) ? PackUpdate::known($server) : null;

        return $version === null ? [] : [new Button(
            __('simplify-toolkit::modpack.update_to', ['version' => $version]),
            ModpackPage::getUrl(panel: 'server', tenant: $server),
        )];
    }

    /** "Paper 1.21.4" on Minecraft tiles, and "Restart needed" after a change here; from the database and cache only. */
    public function tileBadges(Server $server): array
    {
        $label = Modpack::label($server) ?: Software::label($server);

        return [...($label !== '' ? [$label] : []), ...(RestartReminder::get($server) !== null ? [__('simplify-toolkit::restart.needed')] : [])];
    }

    /** Players, MOTD, version and icon of a running Minecraft server, and players of another Steam game (API 2). */
    public function serverInfo(Server $server): array
    {
        return ServerInfo::for($server);
    }

    /** The CurseForge row on Simplify's Connections page (add-on API 6): the person's own key, before the panel's. */
    public function connections(User $user): array
    {
        return [CurseForgeConnection::class];
    }

    /** In Simplify's setup (Simplify 1.3+, add-on API 3): the panel's CurseForge key, checked with CurseForge first. */
    public function setupFields(): array
    {
        if (! user()?->can('update settings')) {
            return [];
        }
        $saved = Keys::has(Keys::CURSEFORGE, null);

        return [
            TextInput::make('curseforge')->label('CurseForge: '.__('simplify-toolkit::settings.'.($saved ? 'new_key' : 'key')))
                ->helperText(__('simplify-toolkit::settings.'.($saved ? 'key_saved' : 'no_key')).' '.__('simplify-toolkit::settings.curseforge_help').' console.curseforge.com')
                ->password()->autocomplete('new-password')->maxLength(200)
                ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                    if (trim((string) $value) !== '' && ! Keys::curseForgeWorks(trim((string) $value))) {
                        $fail(__('simplify-toolkit::settings.key_refused'));
                    }
                }),
        ];
    }

    /** An empty key keeps the saved one; a key is only saved when CurseForge accepts it. */
    public function saveSetup(array $state): void
    {
        $key = trim((string) ($state['curseforge'] ?? ''));
        if ($key !== '' && user()?->can('update settings') && Keys::curseForgeWorks($key)) {
            Keys::save(Keys::CURSEFORGE, null, $key);
        }
    }
}
