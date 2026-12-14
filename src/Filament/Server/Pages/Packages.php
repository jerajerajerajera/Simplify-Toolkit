<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Filament\Server\Pages;

use App\Enums\SubuserPermission;
use App\Models\Server;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Simplify\Toolkit\Filament\Server\Actions\RestartActions;
use Simplify\Toolkit\Services\Keys;
use Simplify\Toolkit\Services\Packages as ServerPackages;
use Simplify\Toolkit\Services\RestartReminder;
use Simplify\Toolkit\Services\ServerKind;
use Simplify\Toolkit\Services\Sources\Catalog;
use Simplify\Toolkit\Services\StartCheck;
use Simplify\Toolkit\Services\ToolkitProblems;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Plugins (Paper, Spigot, Velocity …) or mods (Fabric, Forge …) of a Minecraft server: search the sites on the left,
 * the installed files on the right.
 */
final class Packages extends Page implements HasActions
{
    use InteractsWithActions;

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-puzzle';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'plugins';

    protected string $view = 'simplify-toolkit::pages.packages';

    /** Update all and Update selected: an arrow up in a circle, as on the core's Plugins page and Egg Updates. */
    public const BATCH_ICON = 'tabler-circle-arrow-up';

    public string $query = '';

    /** @var list<array<string, mixed>> */
    public array $results = [];

    /** @var list<string> sites that did not answer the last search */
    public array $offline = [];

    public bool $searched = false;

    /** The one site to search, or '' for all of them. */
    public string $site = '';

    /** How many results are shown; "Show more" adds a page. */
    public int $shown = 10;

    /** @var list<array<string, mixed>> */
    public array $installed = [];

    /** @var array{kind: string, loader: string, minecraft: string, directory: string, detected: bool} */
    public array $context = ['kind' => '', 'loader' => '', 'minecraft' => '', 'directory' => '', 'detected' => false];

    /** @var array{name: string, version: string, url: string, icon: string}|null the modpack the server runs */
    public ?array $modpack = null;

    /** A modpack's own mods are folded into one row; this shows them one by one. */
    public bool $showPack = false;

    public bool $unreachable = false;

    /** The id for Explain's button after that error, when Explain is installed. */
    public ?string $unreachableProblem = null;

    /** @var list<string> files ticked in the installed list, for Update selected */
    public array $chosen = [];

    /** A plugin installed here waits for its first start; the page then checks the log now and then. */
    public bool $watching = false;

    /** False until load() ran: the page opens at once with its boxes, Wings and the plugin sites are asked right after. */
    public bool $loaded = false;

    public static function canAccess(): bool
    {
        $server = Filament::getTenant();

        return $server instanceof Server
            && (bool) user()?->can(SubuserPermission::FileRead, $server)
            && ServerKind::forServer($server)['kind'] !== '';
    }

    public static function getNavigationLabel(): string
    {
        $server = Filament::getTenant();
        $kind = $server instanceof Server ? ServerKind::forServer($server)['kind'] : 'plugins';

        return __('simplify-toolkit::packages.'.($kind === 'mods' ? 'mods' : 'plugins'));
    }

    public function getTitle(): string
    {
        return self::getNavigationLabel();
    }

    /**
     * The filter in the title bar: the software and version the search is for, to choose them when Toolkit could not
     * tell them from the server itself (Plugins page head, T2).
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->chooseAction()->color('gray')
                ->label(fn () => $this->ready() ? $this->target() : __('simplify-toolkit::packages.choose'))
                ->visible(fn () => $this->loaded && ! $this->context['detected'] && ($this->can(SubuserPermission::StartupUpdate) || $this->can(SubuserPermission::FileUpdate))),
            RestartActions::group(),
        ];
    }

    /** "Paper 1.21.1": the software and Minecraft version the search is for. */
    public function target(): string
    {
        return ucfirst($this->context['loader']).' '.$this->context['minecraft'];
    }

    /** The subtitle of the page: "Paper 1.21.1 · Modrinth, Hangar, SpigotMC, CurseForge", once that is known. */
    public function subtitle(): ?string
    {
        if (! $this->loaded || ! $this->ready()) {
            return null;
        }
        $sites = $this->sites();

        return $this->target().($sites !== [] ? ' · '.implode(', ', $sites) : '');
    }

    public function server(): Server
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return $server;
    }

    private function packages(): ServerPackages
    {
        return ServerPackages::for($this->server());
    }

    private function can(SubuserPermission $permission): bool
    {
        return (bool) user()?->can($permission, $this->server());
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    /** Called by the page itself (wire:init) once it is on screen. */
    public function load(): void
    {
        $this->checkStart();
        if ($this->ready()) {
            $this->search();
        }
        $this->loaded = true;
    }

    /** Whether the loader and Minecraft version are known, so searching and installing can work. */
    public function ready(): bool
    {
        return $this->context['loader'] !== '' && $this->context['minecraft'] !== '';
    }

    public function refresh(): void
    {
        try {
            $packages = $this->packages();
            $this->context = $packages->context();
            $this->installed = $packages->installed($this->context);
            $this->modpack = $this->context['kind'] === 'mods' ? $packages->installedModpack() : null;
            $this->watching = StartCheck::watching($this->server());
            $this->unreachable = false;
            $this->unreachableProblem = null;
        } catch (Throwable $error) {
            report($error);
            $this->unreachable = true;
            // Once per failure, not on every reload while the server stays unreachable.
            $this->unreachableProblem ??= ToolkitProblems::remember(__('simplify-toolkit::packages.unreachable'), $this->server());
        }
    }

    /** Switches off plugins that failed on the last start, and says so. Polled while a plugin is watched. */
    public function checkStart(): void
    {
        foreach (StartCheck::run($this->server()) as $off) {
            Notification::make()->title(__('simplify-toolkit::packages.switched_off_after_start', ['name' => $off['title']]))
                ->body($off['reason'])->warning()->persistent()->send();
        }
        $this->refresh();
    }

    public function search(): void
    {
        if (! $this->ready()) {
            return;
        }
        $found = $this->catalog()->search($this->query, $this->context['kind'], $this->context['loader'], $this->context['minecraft'], $this->site);
        $this->results = $found['items'];
        $this->shown = 10;
        $this->offline = $found['offline'];
        $this->searched = true;
    }

    public function showMore(): void
    {
        $this->shown += 10;
    }

    public function updatedQuery(): void
    {
        $this->search();
    }

    public function updatedSite(): void
    {
        if (! array_key_exists($this->site, $this->sites())) {
            $this->site = '';
        }
        $this->search();
    }

    /**
     * The sites this server's software can install from, by id: the choice above the results.
     *
     * @return array<string, string>
     */
    public function sites(): array
    {
        $sites = [];
        foreach ($this->catalog()->sourcesFor($this->context['kind'], $this->context['loader']) as $source) {
            $sites[$source->id()] = $source->label();
        }

        return $sites;
    }

    private function catalog(): Catalog
    {
        return new Catalog(Keys::curseForge(user()));
    }

    /**
     * Who may switch off and remove, asked once for the whole list instead of once per row: with a modpack of 200
     * mods that was 400 permission checks and 400 Filament buttons with tooltips on every render.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'canUpdate' => $this->can(SubuserPermission::FileCreate) && $this->ready(),
            'canToggle' => $this->can(SubuserPermission::FileUpdate),
            'canRemove' => $this->can(SubuserPermission::FileDelete),
        ];
    }

    /** True when the plugin on this card is installed already, by its key or one of the other sites' keys. */
    public function isInstalled(array $card): bool
    {
        $keys = array_filter(array_column($this->installed, 'key'));

        return in_array($card['key'], $keys, true) || array_intersect(array_column($card['also'], 'key'), $keys) !== [];
    }

    /** Runs a change and reports a refusal as a notification instead of an error page. A change returning false did nothing. */
    private function attempt(callable $change, string $done): void
    {
        try {
            if ($change() !== false) {
                RestartReminder::mark($this->server());
                Notification::make()->title($done)->body(__('simplify-toolkit::packages.restart_help'))->success()->send();
            }
        } catch (HttpException $refused) {
            Notification::make()->title(__('simplify-toolkit::packages.not_done'))->body($refused->getMessage())->danger()->send();
        } catch (Throwable $error) {
            report($error);
            Notification::make()->title(__('simplify-toolkit::packages.not_done'))->body(__('simplify-toolkit::packages.unreachable'))->danger()->send();
        }
        $this->refresh();
    }

    public function installAction(): Action
    {
        return Action::make('install')
            ->label(fn (array $arguments) => __('simplify-toolkit::packages.'.(($arguments['fits'] ?? true) ? 'install' : 'install_anyway')))
            ->icon('tabler-download')->size('sm')->button()
            ->color(fn (array $arguments) => ($arguments['fits'] ?? true) ? 'primary' : 'gray')
            ->visible(fn () => $this->can(SubuserPermission::FileCreate) && $this->ready())
            // A release that is not made for this version may still work; installing it is the owner's choice. Only
            // that release asks first: a heading or description on its own already opens the window (TK-B5).
            ->requiresConfirmation(fn (array $arguments) => ! ($arguments['fits'] ?? true))
            ->modalHeading(fn (array $arguments) => ($arguments['fits'] ?? true) ? null : __('simplify-toolkit::packages.install_anyway'))
            ->modalDescription(fn (array $arguments) => ($arguments['fits'] ?? true) ? null : __('simplify-toolkit::packages.not_for_version', ['version' => $this->context['minecraft']]))
            ->modalSubmitActionLabel(__('simplify-toolkit::packages.install_anyway'))
            ->action(function (array $arguments): void {
                $card = collect($this->results)->firstWhere('key', $arguments['key'] ?? '') ?? [];
                $this->attempt(
                    fn () => $this->packages()->install((string) ($arguments['key'] ?? ''), ! ($arguments['fits'] ?? true), $card),
                    __('simplify-toolkit::packages.installed_title', ['name' => $card['title'] ?? '']),
                );
            });
    }

    public function updateAction(): Action
    {
        return Action::make('update')
            ->iconButton()->color('gray')->icon('tabler-refresh')
            ->tooltip(__('simplify-toolkit::packages.update'))
            ->visible(fn () => $this->can(SubuserPermission::FileCreate) && $this->ready())
            ->action(fn (array $arguments) => $this->update($arguments, false));
    }

    /** Update all, in the head of the installed list: from two plugins or mods that came from a site, nothing ticked. */
    public function updateAllAction(): Action
    {
        return Action::make('updateAll')
            ->label(__('simplify-toolkit::packages.update_all'))
            ->icon(self::BATCH_ICON)->color('gray')->button()
            ->visible(fn () => $this->can(SubuserPermission::FileCreate) && $this->ready() && count($this->tracked()) > 1 && $this->chosen === [])
            ->requiresConfirmation()
            ->modalIcon(self::BATCH_ICON)
            ->modalHeading(__('simplify-toolkit::packages.update_many_heading'))
            ->modalDescription(__('simplify-toolkit::packages.update_many_help'))
            ->modalSubmitActionLabel(__('simplify-toolkit::packages.update'))
            ->action(fn () => $this->updateMany($this->tracked()));
    }

    /** Update selected: in the place of Update all while a plugin or mod is ticked. */
    public function updateSelectedAction(): Action
    {
        return Action::make('updateSelected')
            ->label(fn () => __('simplify-toolkit::packages.update_selected', ['count' => count($this->chosen)]))
            ->icon(self::BATCH_ICON)->color('primary')->button()
            ->visible(fn () => $this->can(SubuserPermission::FileCreate) && $this->ready() && $this->chosen !== [])
            ->requiresConfirmation()
            ->modalIcon(self::BATCH_ICON)
            ->modalHeading(__('simplify-toolkit::packages.update_many_heading'))
            ->modalDescription(__('simplify-toolkit::packages.update_many_help'))
            ->modalSubmitActionLabel(__('simplify-toolkit::packages.update'))
            ->action(fn () => $this->updateMany(array_values(array_intersect($this->chosen, $this->tracked()))));
    }

    /** @return list<string> the installed files that came from a site, so they can be updated */
    private function tracked(): array
    {
        return array_values(array_map(fn (array $item) => (string) $item['file'], array_filter($this->installed, fn (array $item) => ($item['key'] ?? '') !== '')));
    }

    /** @param  list<string>  $files */
    private function updateMany(array $files): void
    {
        abort_unless($this->can(SubuserPermission::FileCreate), 403);
        $this->chosen = [];
        try {
            $result = $this->packages()->updateMany($files);
        } catch (HttpException $refused) {
            Notification::make()->title(__('simplify-toolkit::packages.not_done'))->body($refused->getMessage())->danger()->send();
            $this->refresh();

            return;
        } catch (Throwable $error) {
            report($error);
            Notification::make()->title(__('simplify-toolkit::packages.not_done'))->body(__('simplify-toolkit::packages.unreachable'))->danger()->send();
            $this->refresh();

            return;
        }
        $lines = [];
        if ($result['skipped'] !== []) {
            $lines[] = __('simplify-toolkit::packages.skipped_many', ['names' => implode(', ', $result['skipped'])]);
        }
        if ($result['failed'] !== []) {
            $lines[] = __('simplify-toolkit::packages.failed_many', ['names' => implode(', ', $result['failed'])]);
        }
        if ($result['updated'] !== []) {
            RestartReminder::mark($this->server());
            $lines[] = __('simplify-toolkit::packages.restart_help');
        }
        Notification::make()
            ->title(match (true) {
                $result['updated'] !== [] => __('simplify-toolkit::packages.updated_many', ['count' => count($result['updated'])]),
                $lines !== [] => __('simplify-toolkit::packages.none_updated'),
                default => __('simplify-toolkit::packages.all_current'),
            })
            ->body(implode(' ', $lines) ?: null)
            ->status($result['failed'] !== [] ? 'warning' : 'success')
            ->send();
        $this->refresh();
    }

    /** Asked when the newest release is not made for this Minecraft version, as when installing. */
    public function updateAnywayAction(): Action
    {
        return Action::make('updateAnyway')
            ->requiresConfirmation()->color('gray')
            ->visible(fn () => $this->can(SubuserPermission::FileCreate) && $this->ready())
            ->modalHeading(__('simplify-toolkit::packages.update_anyway'))
            ->modalDescription(fn () => __('simplify-toolkit::packages.not_for_version', ['version' => $this->context['minecraft']]))
            ->modalSubmitActionLabel(__('simplify-toolkit::packages.update_anyway'))
            ->action(fn (array $arguments) => $this->update($arguments, true));
    }

    /** @param  array<string, mixed>  $arguments  file and title of the installed row */
    private function update(array $arguments, bool $anyway): void
    {
        $name = (string) ($arguments['title'] ?? '');
        $this->attempt(function () use ($arguments, $anyway, $name): bool {
            try {
                if ($this->packages()->update((string) ($arguments['file'] ?? ''), $anyway) !== null) {
                    return true;
                }
                Notification::make()->title(__('simplify-toolkit::packages.up_to_date', ['name' => $name]))->success()->send();
            } catch (HttpException $refused) {
                throw_unless($refused->getStatusCode() === 409 && ! $anyway, $refused);
                $this->replaceMountedAction('updateAnyway', $arguments);
            }

            return false;
        }, __('simplify-toolkit::packages.installed_title', ['name' => $name]));
    }

    public function toggleAction(): Action
    {
        return Action::make('toggle')
            ->iconButton()->color('gray')
            ->icon(fn (array $arguments) => ($arguments['enabled'] ?? true) ? 'tabler-player-pause' : 'tabler-player-play')
            ->tooltip(fn (array $arguments) => __('simplify-toolkit::packages.'.(($arguments['enabled'] ?? true) ? 'switch_off' : 'switch_on')))
            ->visible(fn () => $this->can(SubuserPermission::FileUpdate))
            ->action(fn (array $arguments) => $this->attempt(
                fn () => $this->packages()->toggle((string) ($arguments['file'] ?? ''), ! ($arguments['enabled'] ?? true)),
                __('simplify-toolkit::packages.'.(($arguments['enabled'] ?? true) ? 'switched_off' : 'switched_on')),
            ));
    }

    public function removeAction(): Action
    {
        return Action::make('remove')
            ->iconButton()->color('danger')->icon('tabler-trash')
            ->tooltip(__('simplify-toolkit::packages.remove'))
            ->visible(fn () => $this->can(SubuserPermission::FileDelete))
            ->requiresConfirmation()
            ->modalHeading(__('simplify-toolkit::packages.remove'))
            ->modalDescription(__('simplify-toolkit::packages.remove_help'))
            ->action(fn (array $arguments) => $this->attempt(
                fn () => $this->packages()->remove((string) ($arguments['file'] ?? '')),
                __('simplify-toolkit::packages.removed'),
            ));
    }

    /** A user's own CurseForge key, in its own card: CurseForge results for whoever has one, also when the panel has none. */
    public function ownKeyAction(): Action
    {
        return Action::make('ownKey')
            ->label(__('simplify-toolkit::settings.own_key'))->icon('tabler-key')->color('gray')->button()
            ->modalDescription(fn () => __('simplify-toolkit::settings.'.(Keys::has(Keys::CURSEFORGE, user()) ? 'own_key_saved' : 'own_key_help')))
            ->schema([
                TextInput::make('key')->label(__('simplify-toolkit::settings.key'))->password()->autocomplete('new-password')->required()->maxLength(200),
            ])
            ->modalSubmitActionLabel(__('simplify-toolkit::settings.save'))
            ->extraModalFooterActions(fn () => Keys::has(Keys::CURSEFORGE, user()) ? [
                Action::make('forgetOwnKey')->label(__('simplify-toolkit::settings.remove'))->color('danger')->cancelParentActions()
                    ->action(function (): void {
                        Keys::forget(Keys::CURSEFORGE, user());
                        Notification::make()->title(__('simplify-toolkit::settings.removed'))->success()->send();
                        $this->search();
                    }),
            ] : [])
            ->action(function (array $data): void {
                $key = trim((string) $data['key']);
                if (! Keys::curseForgeWorks($key)) {
                    Notification::make()->title(__('simplify-toolkit::settings.key_refused'))->danger()->send();

                    return;
                }
                Keys::save(Keys::CURSEFORGE, user(), $key);
                Notification::make()->title(__('simplify-toolkit::settings.key_works'))->success()->send();
                $this->search();
            });
    }

    /** The log lines of a plugin that was switched off after a start. */
    public function offLogAction(): Action
    {
        return Action::make('offLog')
            ->iconButton()->color('warning')->icon('tabler-alert-triangle')
            ->tooltip(__('simplify-toolkit::packages.show_log'))
            ->modalHeading(__('simplify-toolkit::packages.show_log'))
            ->modalContent(fn (array $arguments) => view('simplify-toolkit::components.log-lines', [
                'lines' => $this->packages()->offLines((string) ($arguments['file'] ?? '')),
            ]))
            ->modalSubmitAction(false)->modalCancelActionLabel(__('simplify-toolkit::packages.close'));
    }

    /** Asks for the loader and Minecraft version when the egg does not tell them. */
    public function chooseAction(): Action
    {
        $loaders = $this->context['kind'] === 'plugins' ? ServerKind::PLUGIN_LOADERS : ServerKind::MOD_LOADERS;

        return Action::make('choose')
            ->label(__('simplify-toolkit::packages.choose'))->icon('tabler-adjustments')->button()
            ->visible(fn () => $this->can(SubuserPermission::StartupUpdate) || $this->can(SubuserPermission::FileUpdate))
            ->fillForm(fn () => ['loader' => $this->context['loader'], 'minecraft' => $this->context['minecraft']])
            ->schema([
                Select::make('loader')->label(__('simplify-toolkit::packages.loader'))->required()
                    ->options(array_combine($loaders, array_map('ucfirst', $loaders))),
                TextInput::make('minecraft')->label(__('simplify-toolkit::packages.minecraft'))->required()
                    ->placeholder('1.21.4')->regex('/^\d+\.\d+(\.\d+)?$/'),
            ])
            ->action(function (array $data): void {
                $this->packages()->choose((string) $data['loader'], (string) $data['minecraft']);
                $this->refresh();
                $this->search();
            });
    }
}
