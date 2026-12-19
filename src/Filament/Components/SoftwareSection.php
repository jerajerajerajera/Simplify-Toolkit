<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Filament\Components;

use App\Enums\SubuserPermission;
use App\Exceptions\Service\Backup\TooManyBackupsException;
use App\Models\Server;
use App\Services\Backups\InitiateBackupService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Validation\ValidationException;
use Simplify\Toolkit\Services\ConfirmName;
use Simplify\Toolkit\Services\PackUpdate;
use Simplify\Toolkit\Services\ServerSoftware;
use Throwable;

/**
 * Server software on Toolkit's Settings page of a Minecraft server: other software, version or modpack, from the eggs
 * that are on the panel. Saved with the page's one Save, after the server name is typed. Where a recent backup is
 * missing, Create backup sits right next to that message. A source of SettingsSections (tag
 * 'simplify.server-settings-sections'), so its state is at data.sections.simplify-toolkit-software.
 */
final class SoftwareSection
{
    public const KEY = 'simplify-toolkit-software';

    private const ICONS = ['vanilla' => 'tabler-cube', 'plugins' => 'tabler-plug', 'mods' => 'tabler-puzzle', 'modpack' => 'tabler-packages'];

    public function serverSettingsKey(): string
    {
        return self::KEY;
    }

    /** @return list<Section> */
    public function serverSettingsSections(Server $server): array
    {
        if (! ServerSoftware::canUse($server) || PackUpdate::running($server)) {
            return [];
        }
        $t = fn (string $key, array $replace = []) => __('simplify-toolkit::software.'.$key, $replace);

        return [Section::make($t('title'))
            ->description(fn () => $t('now', ['software' => ServerSoftware::now($server)]))
            ->icon('tabler-replace')
            ->columns(['default' => 1, 'md' => 2])
            ->schema([
                ToggleButtons::make('type')
                    ->hiddenLabel()
                    ->options(fn () => self::types($server, $t))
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
                    ->label($t('egg'))
                    ->helperText($t('egg_help'))
                    ->options(fn (Get $get) => ServerSoftware::eggs()[(string) $get('type')] ?? [])
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                Select::make('version')
                    ->label($t('version'))
                    ->options(fn () => ServerSoftware::releases())
                    ->searchable()
                    ->native(false)
                    ->visible(fn (Get $get) => $get('type') !== 'modpack')
                    ->required(fn (Get $get) => $get('type') !== 'modpack')
                    ->live(),
                TextInput::make('pack')
                    ->label($t('pack'))
                    ->helperText($t('pack_help'))
                    ->placeholder('fabulously-optimized')
                    ->maxLength(200)
                    ->visible(fn (Get $get) => $get('type') === 'modpack')
                    ->required(fn (Get $get) => $get('type') === 'modpack')
                    ->live(debounce: 600),
                Select::make('pack_version')
                    ->label($t('pack_version'))
                    ->options(fn (Get $get) => ServerSoftware::packVersions(ServerSoftware::site((int) $get('egg')), (string) $get('pack')))
                    ->placeholder($t('pack_newest'))
                    ->native(false)
                    ->visible(fn (Get $get) => $get('type') === 'modpack')
                    ->live(),
                ...self::backupNeeded($server),
                TextInput::make('confirm')
                    ->label($t('confirm', ['name' => $server->name]))
                    ->helperText($t('warning'))
                    ->placeholder($server->name)
                    ->autocomplete('off')
                    ->live(debounce: 300)
                    ->columnSpanFull(),
            ])];
    }

    /** @return array<string, mixed> */
    public function serverSettingsFill(Server $server): array
    {
        return ServerSoftware::canUse($server) ? ServerSoftware::fill($server) : [];
    }

    /**
     * Reinstalls with the chosen software, checked first: the server name typed, the server stopped and a recent
     * backup. Errors are on data.sections.simplify-toolkit-software.<field>.
     *
     * @param  array<string, mixed>  $state
     */
    public function serverSettingsSave(Server $server, array $state): bool
    {
        if (! ServerSoftware::canUse($server) || ! ServerSoftware::changed($server, $state)) {
            return true;
        }
        $t = fn (string $key, array $replace = []) => __('simplify-toolkit::software.'.$key, $replace);
        $field = fn (string $name) => 'data.sections.'.self::KEY.'.'.$name;
        if (! ConfirmName::matches((string) $server->name, (string) ($state['confirm'] ?? ''))) {
            throw ValidationException::withMessages([$field('confirm') => $t('wrong_name')]);
        }
        $startup = ServerSoftware::startup($state, ServerSoftware::current($server)['environment']);
        if (is_string($startup)) {
            throw ValidationException::withMessages([$field($startup) => $t('invalid.'.$startup)]);
        }
        $blocked = ServerSoftware::blocked($server);
        if ($blocked !== null) {
            Notification::make()->title($t('blocked.'.$blocked))->warning()->send();

            return false;
        }
        try {
            ServerSoftware::apply($server, $startup);
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()->title($t('failed'))->danger()->send();

            return false;
        }
        Notification::make()->title($t('installing'))->success()->send();

        return true;
    }

    /**
     * The types with an egg on the panel, and the server's own.
     *
     * @return array<string, string>
     */
    private static function types(Server $server, Closure $t): array
    {
        $eggs = ServerSoftware::eggs();
        $own = ServerSoftware::type($server);
        $types = [];
        foreach (ServerSoftware::TYPES as $type) {
            if ($eggs[$type] !== [] || $type === $own) {
                $types[$type] = $t('types.'.$type);
            }
        }

        return $types;
    }

    /** @return list<Actions> the message with Create backup, while other software is chosen and no recent backup is there */
    private static function backupNeeded(Server $server): array
    {
        if (! user()?->can(SubuserPermission::BackupCreate, $server)) {
            return [];
        }
        $t = fn (string $key, array $replace = []) => __('simplify-toolkit::software.'.$key, $replace);

        return [Actions::make([
            Action::make('toolkitCreateBackup')
                ->view('simplify-toolkit::components.backup-needed')
                ->viewData(fn (): array => ['running' => ServerSoftware::backupState($server) === 'running'])
                ->disabled(fn () => ServerSoftware::backupState($server) === 'running')
                ->action(function () use ($server, $t): void {
                    try {
                        app(InitiateBackupService::class)->handle($server, $t('backup_name'));
                    } catch (TooManyBackupsException) {
                        Notification::make()->warning()->title($t('backup.no_room'))->send();

                        return;
                    } catch (Throwable $exception) {
                        report($exception);
                        Notification::make()->danger()->title($t('backup.failed'))->send();

                        return;
                    }
                    Notification::make()->success()->title($t('backup.started'))->send();
                }),
        ])->visible(function (Get $get) use ($server): bool {
            $state = [];
            foreach (['type', 'egg', 'version', 'pack', 'pack_version', 'confirm'] as $key) {
                $state[$key] = $get($key);
            }

            return ServerSoftware::changed($server, $state) && ServerSoftware::backupState($server) !== 'ok';
        })->columnSpanFull()];
    }
}
