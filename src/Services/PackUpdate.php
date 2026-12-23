<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Enums\SubuserPermission;
use App\Models\Backup;
use App\Models\Server;
use App\Models\User;
use App\Repositories\Daemon\DaemonServerRepository;
use App\Services\Servers\ReinstallServerService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Simplify\Toolkit\Models\PackUpdateState;
use Simplify\Toolkit\Models\ServerChoice;
use Throwable;

/**
 * Update pack: a modpack server gets another version of the pack it runs, in one go. The server stops, a backup is
 * made, the pack is reinstalled with the chosen version and, when asked, the server starts again. Each step waits
 * for Wings, so the steps run one at a time: right away when someone presses Update, then from Pelican's scheduler
 * every minute and when Wings reports a finished installation. No queue worker is needed. The person who started
 * it gets the outcome in the bell. If the backup fails, nothing changes and a server that was on starts again.
 *
 * The state is kept in the database per server (PackUpdateState): stage stopping → backup → installing → starting → done (or failed).
 */
final class PackUpdate
{
    private const ENDED = ['done', 'failed'];

    /** Seconds the outcome stays on the page. */
    private const KEEP = 86400;

    /** Seconds before a server that does not stop is killed, and before a stuck step gives up. */
    public const STOP_KILL = 180;

    public const STOP_GIVE_UP = 600;

    public const STEP_GIVE_UP = 3600;

    /** For the tests: replace the pack site (source), Wings' answers (state), its power actions, the backup and the reinstall. */
    public static ?Closure $source = null;

    public static ?Closure $install = null;

    public static ?Closure $state = null;

    public static ?Closure $power = null;

    public static ?Closure $backup = null;

    /** @return array<string, mixed>|null */
    public static function current(Server $server): ?array
    {
        $state = PackUpdateState::query()->where('server_id', $server->id)->first()?->state;
        if ($state === null || (in_array($state['stage'], self::ENDED, true) && time() - (int) $state['since'] > self::KEEP)) {
            return null;
        }

        return $state;
    }

    public static function running(Server $server): bool
    {
        $state = self::current($server);

        return $state !== null && ! in_array($state['stage'], self::ENDED, true);
    }

    /**
     * The pack a modpack server runs, its versions (newest first) and the newest, or null when it runs no pack that
     * a pack site knows.
     *
     * @return array{key: string, title: string, installed: ?string, installed_label: ?string, versions: array<string, string>, newest: ?string}|null
     */
    public static function pack(Server $server): ?array
    {
        if (self::$source !== null) {
            return (self::$source)($server);
        }
        $modpack = ServerKind::forServer($server)['modpack'];
        if (! isset(PackVersions::VARIABLE[$modpack])) {
            return null;
        }
        $variables = self::variables($server);
        $key = $modpack === 'curseforge' ? (Keys::get(Keys::CURSEFORGE, null) ?? '') : '';
        $cache = self::cacheKey($modpack, $variables, $key);
        $versions = Cache::remember($cache, 1800, fn () => PackVersions::of($modpack, $variables, $key));
        if ($versions !== []) {
            // For the card and the menu, which never ask the pack site themselves (known()).
            Cache::put($cache.'.known', $versions, 86400);
        }
        $info = Modpack::of($server);
        if ($versions === [] || $info === null) {
            return null;
        }
        $installed = ($variables[PackVersions::VARIABLE[$modpack]] ?? '') !== '' ? $variables[PackVersions::VARIABLE[$modpack]] : null;

        return [
            'key' => $modpack,
            'title' => $info['name'],
            'installed' => $installed,
            'installed_label' => $installed !== null ? ($versions[$installed] ?? ($info['version'] !== '' ? $info['version'] : $installed)) : null,
            'versions' => $versions,
            'newest' => (string) array_key_first($versions),
        ];
    }

    /** Whether this server runs a pack from a site Toolkit knows; from the database only, for the menu. */
    public static function isPack(Server $server): bool
    {
        $modpack = ServerKind::forServer($server)['modpack'];

        return isset(PackVersions::VARIABLE[$modpack]) && (self::variables($server)[ServerSoftware::PACK_VARIABLE[$modpack]] ?? '') !== '';
    }

    /**
     * The version an update would install ("1.8.4"), or null without one. Only from what is known already: the Modpack
     * page and the scheduler ask the pack site (refreshAll), a card or a menu never does. Null too while the reminders
     * of this server are off (remind()).
     */
    public static function known(Server $server): ?string
    {
        $version = self::knownVersion($server);

        return $version !== null && self::reminds($server) ? $version : null;
    }

    /** Whether the card and the menu say that a new version is out; the Modpack page always does. */
    public static function reminds(Server $server): bool
    {
        // Null without a row, or before the column is there: reminders are on.
        return ServerChoice::query()->where('server_id', $server->id)->first()?->pack_reminders !== false;
    }

    /** Someone who may update the pack turns the reminders of this server off (a new version can break a world) or on. */
    public static function remind(Server $server, bool $on): void
    {
        abort_unless(self::canUse($server), 403);
        ServerChoice::query()->updateOrCreate(['server_id' => $server->id], ['pack_reminders' => $on]);
    }

    private static function knownVersion(Server $server): ?string
    {
        if (self::$source !== null) {
            $pack = (self::$source)($server);

            return $pack !== null && self::newer($pack) ? (string) $pack['versions'][$pack['newest']] : null;
        }
        $modpack = ServerKind::forServer($server)['modpack'];
        if (! isset(PackVersions::VARIABLE[$modpack])) {
            return null;
        }
        $variables = self::variables($server);
        $versions = Cache::get(self::cacheKey($modpack, $variables, $modpack === 'curseforge' ? (Keys::get(Keys::CURSEFORGE, null) ?? '') : '').'.known');
        if (! is_array($versions) || $versions === []) {
            return null;
        }
        $newest = (string) array_key_first($versions);
        $installed = $variables[PackVersions::VARIABLE[$modpack]] ?? '';

        return self::newer(['newest' => $newest, 'installed' => $installed !== '' ? $installed : null, 'versions' => $versions]) ? (string) $versions[$newest] : null;
    }

    /** Every hour, from the scheduler: which packs have a new version, so cards and menus know without asking. */
    public static function refreshAll(): int
    {
        $asked = 0;
        foreach (Server::query()->with(['egg', 'variables'])->whereNull('status')->lazyById(50) as $server) {
            if (! self::isPack($server)) {
                continue;
            }
            try {
                self::pack($server);
            } catch (Throwable $exception) {
                report($exception);
            }
            $asked++;
        }

        return $asked;
    }

    /** @param  array<string, string>  $variables */
    private static function cacheKey(string $modpack, array $variables, string $key): string
    {
        return 'simplify-toolkit.pack-versions.'.md5($modpack.($variables['PROJECT_ID'] ?? '').($variables['FTB_MODPACK_ID'] ?? '').$key);
    }

    /** Who may update the pack: reinstall and make backups on this server. */
    public static function canUse(Server $server): bool
    {
        $user = user();

        return $user !== null && $user->can(SubuserPermission::SettingsReinstall, $server) && $user->can(SubuserPermission::BackupCreate, $server);
    }

    /** @return array<string, string> */
    private static function variables(Server $server): array
    {
        $variables = [];
        foreach ($server->variables as $variable) {
            $variables[$variable->env_variable] = (string) ($variable->server_value ?? $variable->default_value);
        }

        return $variables;
    }

    /** Whether a newer version than the installed one is out (the list is newest first). */
    public static function newer(array $pack): bool
    {
        return $pack['newest'] !== null && $pack['installed'] !== null && (string) $pack['newest'] !== (string) $pack['installed']
            && array_search((string) $pack['installed'], array_map('strval', array_keys($pack['versions'])), true) !== false;
    }

    /** Starts the update; errors are on data.version. */
    public static function begin(Server $server, User $user, string $version, bool $restart): void
    {
        abort_unless(self::canUse($server), 403);
        $t = fn (string $key, array $replace = []) => __('simplify-toolkit::modpack.'.$key, $replace);
        if (self::running($server)) {
            throw ValidationException::withMessages(['version' => $t('busy')]);
        }
        if ($server->status !== null || ! $server->installed_at) {
            throw ValidationException::withMessages(['version' => $t('installing')]);
        }
        $pack = self::pack($server);
        if ($pack === null || ! array_key_exists($version, $pack['versions'])) {
            throw ValidationException::withMessages(['version' => $t('no_version')]);
        }
        if (! BackupRoom::canMake($server)) {
            throw ValidationException::withMessages(['version' => BackupRoom::message($server)]);
        }
        self::save([
            'server_id' => (int) $server->id,
            'user_id' => (int) $user->id,
            'pack' => $pack['key'],
            'title' => $pack['title'],
            'version' => $version,
            'label' => $pack['versions'][$version],
            'restart' => $restart,
            'stage' => 'stopping',
            'since' => time(),
            'stop_sent' => null,
            'backup_id' => null,
        ]);
        self::advance($server);
    }

    /** Every running update one step further; for the scheduler. */
    public static function advanceAll(): int
    {
        $moved = 0;
        foreach (PackUpdateState::query()->whereNotIn('stage', self::ENDED)->pluck('server_id') as $id) {
            $server = Server::query()->find((int) $id);
            if ($server === null) {
                continue;
            }
            self::advance($server);
            $moved++;
        }

        return $moved;
    }

    /** One step, as far as Wings allows now. Never throws: a problem ends the update with a message in the bell. */
    public static function advance(Server $server): void
    {
        // One at a time: the scheduler, Wings' report and the open page can all move it.
        $lock = Cache::lock('simplify-toolkit.pack-update-lock.'.(int) $server->id, 120);
        if (! $lock->get()) {
            return;
        }
        try {
            self::steps($server);
        } finally {
            $lock->release();
        }
    }

    private static function steps(Server $server): void
    {
        for ($steps = 0; $steps < 8; $steps++) {
            $state = self::current($server);
            if ($state === null || ! self::running($server)) {
                return;
            }
            try {
                $next = self::step($server->fresh() ?? $server, $state);
            } catch (Throwable $exception) {
                report($exception);
                self::fail($server, $state, 'error', $exception);

                return;
            }
            if ($next === null) {
                return;
            }
            self::save($next);
        }
    }

    /**
     * The next state, or null to wait for Wings.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>|null
     */
    private static function step(Server $server, array $state): ?array
    {
        $waited = time() - (int) $state['since'];
        switch ($state['stage']) {
            case 'stopping':
                if (self::status($server) === 'offline') {
                    return [...$state, 'stage' => 'backup', 'since' => time()];
                }
                if ($state['stop_sent'] === null) {
                    self::power($server, 'stop');

                    return [...$state, 'stop_sent' => time()];
                }
                if ($waited > self::STOP_GIVE_UP) {
                    self::fail($server, $state, 'stop');

                    return null;
                }
                if ($waited > self::STOP_KILL && empty($state['killed'])) {
                    self::power($server, 'kill');

                    return [...$state, 'killed' => true];
                }

                return null;
            case 'backup':
                if ($state['backup_id'] === null) {
                    $backup = self::$backup !== null
                        ? (self::$backup)($server, $state)
                        : BackupRoom::make($server, __('simplify-toolkit::modpack.backup_name', ['version' => $state['label']]));

                    return [...$state, 'backup_id' => (int) $backup->id];
                }
                $backup = Backup::query()->find((int) $state['backup_id']);
                if ($backup === null || ($backup->completed_at !== null && ! $backup->is_successful)) {
                    self::fail($server, $state, 'backup');

                    return null;
                }
                if ($backup->completed_at === null) {
                    if ($waited > self::STEP_GIVE_UP) {
                        self::fail($server, $state, 'backup');
                    }

                    return null;
                }

                return [...$state, 'stage' => 'installing', 'since' => time()];
            case 'installing':
                // The old loader goes first, so the installer can link the new one (LoaderFiles).
                LoaderFiles::clear($server);
                $apply = self::$install ?? fn (Server $server, array $state) => self::reinstall($server, PackVersions::VARIABLE[$state['pack']], (string) $state['version']);
                $apply($server, $state);

                return [...$state, 'stage' => 'starting', 'since' => time()];
            case 'starting':
                $server = $server->fresh() ?? $server;
                $status = $server->status instanceof BackedEnum ? $server->status->value : $server->status;
                if ($status === 'install_failed' || $status === 'reinstall_failed') {
                    self::fail($server, $state, 'install');

                    return null;
                }
                if ($status !== null) {
                    if ($waited > self::STEP_GIVE_UP) {
                        self::fail($server, $state, 'install');
                    }

                    return null;
                }
                // An install script can end as finished without the file the server starts from.
                if (LoaderFiles::startFileMissing($server)) {
                    self::fail($server, $state, 'start_file');

                    return null;
                }
                if ($state['restart']) {
                    self::power($server, 'start');
                }

                return [...$state, 'stage' => 'finish'];
            case 'finish':
                self::notify($state, Notification::make()->success()->title(__('simplify-toolkit::modpack.done', ['pack' => $state['title'], 'version' => $state['label']])));

                return [...$state, 'stage' => 'done', 'since' => time()];
        }

        return null;
    }

    private static function status(Server $server): string
    {
        if (self::$state !== null) {
            return (string) (self::$state)($server);
        }
        try {
            return (string) $server->retrieveStatus()->value;
        } catch (Throwable) {
            return 'unknown';
        }
    }

    private static function power(Server $server, string $action): void
    {
        if (self::$power !== null) {
            (self::$power)($server, $action);

            return;
        }
        app(DaemonServerRepository::class)->setServer($server)->power($action)->throw();
    }

    /** @param  array<string, mixed>  $state */
    private static function fail(Server $server, array $state, string $reason, ?Throwable $exception = null): void
    {
        $exception = self::startAgain($server, $state) ?? $exception;
        $notification = Notification::make()->danger()
            ->title(__('simplify-toolkit::modpack.failed.'.$reason, ['pack' => $state['title']]))
            ->body($exception !== null ? mb_substr($exception->getMessage(), 0, 300) : null);
        // The console says what went wrong, with Simplify Explain's button there when it is installed.
        try {
            $notification->actions([Action::make('console')->label(__('simplify-toolkit::modpack.open_console'))
                ->url('/server/'.$server->uuid_short)->markAsRead()]);
        } catch (Throwable) {
        }
        self::notify($state, $notification);
        self::save([...$state, 'stage' => 'failed', 'reason' => $reason, 'since' => time()]);
    }

    /**
     * An update that ends before the installation changed nothing, so a server it stopped goes on again when it had to
     * start afterwards. Gives what went wrong when it does not start.
     *
     * @param  array<string, mixed>  $state
     */
    private static function startAgain(Server $server, array $state): ?Throwable
    {
        if ($state['stage'] !== 'backup' || ! $state['restart'] || $state['stop_sent'] === null) {
            return null;
        }
        try {
            self::power($server, 'start');
        } catch (Throwable $exception) {
            report($exception);

            return $exception;
        }

        return null;
    }

    /** The egg's version variable gets the version; the old one comes back when the reinstall cannot start. */
    private static function reinstall(Server $server, string $variable, string $version): void
    {
        $egg = $server->variables()->where('egg_variables.env_variable', $variable)->first();
        if ($egg === null) {
            throw new RuntimeException("The egg has no variable $variable.");
        }
        $old = $server->serverVariables()->where('variable_id', $egg->id)->value('variable_value');
        $server->serverVariables()->updateOrCreate(['variable_id' => $egg->id], ['variable_value' => $version]);
        try {
            app(ReinstallServerService::class)->handle($server->fresh());
        } catch (Throwable $exception) {
            $server->serverVariables()->updateOrCreate(['variable_id' => $egg->id], ['variable_value' => (string) ($old ?? $egg->default_value)]);
            throw $exception;
        }
    }

    /** @param  array<string, mixed>  $state */
    private static function notify(array $state, Notification $notification): void
    {
        $user = User::query()->find((int) $state['user_id']);
        if ($user !== null) {
            $notification->sendToDatabase($user);
        }
    }

    /** @param  array<string, mixed>  $state */
    private static function save(array $state): void
    {
        PackUpdateState::query()->updateOrCreate(['server_id' => (int) $state['server_id']], ['stage' => $state['stage'], 'state' => $state]);
    }
}
