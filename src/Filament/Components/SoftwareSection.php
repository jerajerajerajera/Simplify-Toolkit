<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Filament\Components;

use App\Enums\SubuserPermission;
use App\Exceptions\Service\Backup\TooManyBackupsException;
use App\Models\Server;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Simplify\Toolkit\Services\BackupRoom;
use Simplify\Toolkit\Services\ConfirmName;
use Simplify\Toolkit\Services\PackUpdate;
use Simplify\Toolkit\Services\ServerSoftware;
use Throwable;

/**
 * Server software on Toolkit's Settings page of a Minecraft server: other software, version or modpack, from the eggs
 * that are on the panel. Three steps (choose, backup, confirm) that end with a button of their own, "Change to …",
 * because it reinstalls the server: it never goes along with the page's Save (V71). Where a recent backup is missing,
 * Create backup sits right next to that message. Its state is the page's $software (ServerSettings::softwareForm).
 */
final class SoftwareSection
{
    private const ICONS = ['vanilla' => 'tabler-cube', 'plugins' => 'tabler-plug', 'mods' => 'tabler-puzzle', 'modpack' => 'tabler-packages'];

    public static function shown(Server $server): bool
    {
        return ServerSoftware::canUse($server) && ! PackUpdate::running($server);
    }

    /** The section on the Settings page: what runs now, and the steps once "Change software" is pressed. */
    public static function make(Server $server, Closure $steps): Section
    {
        return Section::make(self::t('title'))
            ->description(fn () => self::t('now', ['software' => ServerSoftware::now($server)]))
            ->icon('tabler-replace')
            ->schema([View::make('simplify-toolkit::components.software-change')->viewData(['steps' => $steps])]);
    }

    /** @return list<Component> */
    public static function steps(Server $server): array
    {
        $step = fn (int $number, string $key) => Text::make(new HtmlString('<span class="tk-step"><b>'.$number.'</b>'.e(self::t('steps.'.$key)).'</span>'))->columnSpanFull();

        return [Group::make([
            $step(1, 'choose'),
            ToggleButtons::make('type')
                ->hiddenLabel()
                ->options(fn () => self::types($server))
                ->icons(self::ICONS)
                ->inline()
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set, ?string $state) use ($server): void {
                    $fill = ServerSoftware::fill($server);
                    $eggs = ServerSoftware::eggs()[(string) $state] ?? [];
                    $set('egg', $state === $fill['type'] ? $fill['egg'] : (string) (array_key_first($eggs) ?? ''));
                    $set('pack', $state === $fill['type'] ? $fill['pack'] : '');
                    $set('pack_version', $state === $fill['type'] ? $fill['pack_version'] : '');
                })
                ->columnSpanFull(),
            Select::make('egg')
                ->label(self::t('egg'))
                ->helperText(self::t('egg_help'))
                ->options(fn (Get $get) => ServerSoftware::eggs()[(string) $get('type')] ?? [])
                ->native(false)
                ->selectablePlaceholder(false)
                ->required()
                ->live(),
            Select::make('version')
                ->label(self::t('version'))
                ->options(fn () => ServerSoftware::releases())
                ->searchable()
                ->native(false)
                ->visible(fn (Get $get) => $get('type') !== 'modpack')
                ->required(fn (Get $get) => $get('type') !== 'modpack')
                ->live(),
            TextInput::make('pack')
                ->label(self::t('pack'))
                ->helperText(self::t('pack_help'))
                ->placeholder('fabulously-optimized')
                ->maxLength(200)
                ->visible(fn (Get $get) => $get('type') === 'modpack')
                ->required(fn (Get $get) => $get('type') === 'modpack')
                ->live(debounce: 600),
            Select::make('pack_version')
                ->label(self::t('pack_version'))
                ->options(fn (Get $get) => ServerSoftware::packVersions(ServerSoftware::site((int) $get('egg')), (string) $get('pack')))
                ->placeholder(self::t('pack_newest'))
                ->native(false)
                ->visible(fn (Get $get) => $get('type') === 'modpack')
                ->live(),
            $step(2, 'backup'),
            ...self::backupNeeded($server),
            $step(3, 'confirm'),
            TextInput::make('confirm')
                ->label(self::t('confirm', ['name' => $server->name]))
                ->helperText(self::t('warning'))
                ->placeholder($server->name)
                ->autocomplete('off')
                ->live(debounce: 300)
                ->columnSpanFull(),
            Actions::make([
                // By its name, never "Save": this one reinstalls the server.
                Action::make('changeSoftware')
                    ->button()
                    ->label(fn (Get $get) => self::t('change_to', ['software' => ServerSoftware::describe([
                        'type' => $get('type'), 'egg' => $get('egg'), 'version' => $get('version'), 'pack' => $get('pack'),
                    ])]))
                    ->icon('tabler-replace')
                    ->disabled(fn (Get $get) => ! ConfirmName::matches((string) $server->name, (string) $get('confirm')))
                    ->action('changeSoftware'),
            ])->columnSpanFull(),
        ])->columns(['default' => 1, 'md' => 2])->extraAttributes(['class' => 'tk-software-steps'])];
    }

    /**
     * Reinstalls with the chosen software, checked first: the server name typed, the server stopped and a recent
     * backup. Errors are on software.<field>.
     *
     * @param  array<string, mixed>  $state
     */
    public static function change(Server $server, array $state): bool
    {
        if (! ServerSoftware::canUse($server)) {
            return false;
        }
        if (! ConfirmName::matches((string) $server->name, (string) ($state['confirm'] ?? ''))) {
            throw ValidationException::withMessages(['software.confirm' => self::t('wrong_name')]);
        }
        $startup = ServerSoftware::startup($state, ServerSoftware::current($server)['environment']);
        if (is_string($startup)) {
            throw ValidationException::withMessages(['software.'.$startup => self::t('invalid.'.$startup)]);
        }
        $blocked = ServerSoftware::blocked($server);
        if ($blocked !== null) {
            Notification::make()->title(self::t('blocked.'.$blocked))->warning()->send();

            return false;
        }
        try {
            ServerSoftware::apply($server, $startup);
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title(self::t('failed'))->danger()->send();

            return false;
        }
        Notification::make()->title(self::t('installing'))->success()->send();

        return true;
    }

    /**
     * The types with an egg on the panel, and the server's own.
     *
     * @return array<string, string>
     */
    private static function types(Server $server): array
    {
        $eggs = ServerSoftware::eggs();
        $own = ServerSoftware::type($server);
        $types = [];
        foreach (ServerSoftware::TYPES as $type) {
            if ($eggs[$type] !== [] || $type === $own) {
                $types[$type] = self::t('types.'.$type);
            }
        }

        return $types;
    }

    /** @return list<Actions> step 2: a recent backup, the one being made, or Create backup (or why none can be made) */
    private static function backupNeeded(Server $server): array
    {
        if (! user()?->can(SubuserPermission::BackupCreate, $server)) {
            return [];
        }

        return [Actions::make([
            Action::make('toolkitCreateBackup')
                ->view('simplify-toolkit::components.backup-needed')
                ->viewData(fn (): array => ['state' => ServerSoftware::backupState($server), 'server' => $server])
                ->disabled(fn () => ServerSoftware::backupState($server) === 'running')
                ->action(function () use ($server): void {
                    try {
                        // TK-B29: full or off, this is the one extra backup; the limit stays.
                        BackupRoom::make($server, self::t('backup_name'));
                    } catch (TooManyBackupsException) {
                        Notification::make()->warning()->title(BackupRoom::message($server->refresh(), 'software'))->send();

                        return;
                    } catch (Throwable $exception) {
                        report($exception);
                        Notification::make()->danger()->title(self::t('backup.failed'))->send();

                        return;
                    }
                    Notification::make()->success()->title(self::t('backup.started'))->send();
                }),
        ])->columnSpanFull()];
    }

    /** @param  array<string, string>  $replace */
    private static function t(string $key, array $replace = []): string
    {
        return __('simplify-toolkit::software.'.$key, $replace);
    }
}
