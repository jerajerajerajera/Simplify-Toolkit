<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Enums\SubuserPermission;
use App\Models\Egg;
use App\Models\EggVariable;
use App\Models\Server;
use App\Models\ServerVariable;
use App\Services\Servers\ReinstallServerService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Other Minecraft Java software, version or modpack for an existing server: only eggs that are on the panel, only
 * while the server is stopped and right after a successful backup. The server is reinstalled with the other egg; its
 * worlds and files stay. The old startup settings are kept on the panel's disk and put back when the reinstall fails.
 * Server Maker shows its own Server software only while Toolkit has no such class (Simplify Server Maker's Toolkit::has).
 */
final class ServerSoftware
{
    /** The types a server can switch between; Bedrock and proxies have other files. */
    public const TYPES = ['vanilla', 'plugins', 'mods', 'modpack'];

    /** The egg variables that hold the Minecraft version, in the order they are looked for. */
    public const VERSION_VARIABLES = ['MINECRAFT_VERSION', 'MC_VERSION', 'VANILLA_VERSION'];

    /** The egg variables that hold the pack, per pack site; the version is in PackVersions::VARIABLE. */
    public const PACK_VARIABLE = ['modrinth' => 'PROJECT_ID', 'curseforge' => 'PROJECT_ID', 'ftb' => 'FTB_MODPACK_ID'];

    /** Minecraft releases offered when Mojang cannot be asked. */
    private const RELEASES = ['1.21.10', '1.21.8', '1.21.4', '1.21.1', '1.20.6', '1.20.4', '1.20.1', '1.19.4', '1.18.2', '1.16.5', '1.12.2'];

    private const MANIFEST = 'https://piston-meta.mojang.com/mc/game/version_manifest_v2.json';

    /** @var (callable(Server): string)|null tests only: the power state instead of asking Wings */
    public static $state = null;

    /** @var (callable(Server): void)|null tests only: what a reinstall does instead of asking Wings */
    public static $reinstall = null;

    /**
     * The type of a Minecraft Java egg, or null for anything else (Bedrock, proxies, other games, Sponge, Technic).
     *
     * @param  list<string>  $features
     * @param  array<string, string>  $variables
     */
    public static function typeOf(string $eggName, array $features, array $variables): ?string
    {
        $kind = ServerKind::of($eggName, $features, $variables);
        if (! $kind['minecraft'] || $kind['proxy']) {
            return null;
        }
        if ($kind['modpack'] !== '') {
            return isset(self::PACK_VARIABLE[$kind['modpack']]) ? 'modpack' : null;
        }
        if ($kind['kind'] === 'plugins' || $kind['kind'] === 'mods') {
            return $kind['kind'];
        }
        $name = strtolower($eggName);
        if ($kind['loader'] === '' && preg_match('/sponge|technic|tekkit|forge/', $name) !== 1 && preg_match('/vanilla|minecraft/', $name) === 1) {
            return 'vanilla';
        }

        return null;
    }

    /**
     * The Minecraft Java eggs on the panel by type: id => name.
     *
     * @return array<string, array<int, string>>
     */
    public static function eggs(): array
    {
        $eggs = array_fill_keys(self::TYPES, []);
        foreach (Egg::query()->with('variables')->orderBy('name')->get() as $egg) {
            $type = self::typeOf((string) $egg->name, (array) ($egg->features ?? []), self::defaults($egg));
            if ($type !== null) {
                $eggs[$type][(int) $egg->id] = (string) $egg->name;
            }
        }

        return $eggs;
    }

    /** The owner or an administrator, with the permission to reinstall, on a Minecraft Java server. */
    public static function canUse(Server $server): bool
    {
        $user = user();

        return $user !== null
            && ($user->isRootAdmin() || (int) $server->owner_id === (int) $user->id)
            && $user->can(SubuserPermission::SettingsReinstall, $server)
            && self::type($server) !== null;
    }

    public static function type(Server $server): ?string
    {
        return self::typeOf((string) $server->egg->name, (array) ($server->egg->features ?? []), self::variables($server));
    }

    /** What the server runs now, such as "Paper 1.21.4". */
    public static function now(Server $server): string
    {
        return trim($server->egg->name.' '.self::version(self::variables($server)));
    }

    /**
     * The choices as the server runs them now; the form starts here.
     *
     * @return array{type: string, egg: string, version: string, pack: string, pack_version: string, confirm: string}
     */
    public static function fill(Server $server): array
    {
        $variables = self::variables($server);
        $site = ServerKind::forServer($server)['modpack'];

        return [
            'type' => (string) self::type($server),
            'egg' => (string) $server->egg_id,
            'version' => self::version($variables) ?? (string) array_key_first(self::releases()),
            'pack' => isset(self::PACK_VARIABLE[$site]) ? (string) ($variables[self::PACK_VARIABLE[$site]] ?? '') : '',
            'pack_version' => isset(PackVersions::VARIABLE[$site]) ? (string) ($variables[PackVersions::VARIABLE[$site]] ?? '') : '',
            'confirm' => '',
        ];
    }

    /**
     * Whether the choices differ from what the server runs, or the name was typed to reinstall the same. As text: a
     * select sends a number back for a number id (FTB, CurseForge), the server keeps text (SM-B27).
     *
     * @param  array<string, mixed>  $state
     */
    public static function changed(Server $server, array $state): bool
    {
        $fill = self::fill($server);
        $type = (string) ($state['type'] ?? '');
        $keys = $type === 'modpack' ? ['type', 'egg', 'pack', 'pack_version'] : ['type', 'egg', 'version'];
        foreach ($keys as $key) {
            if (trim((string) ($state[$key] ?? '')) !== trim((string) $fill[$key])) {
                return true;
            }
        }

        return trim((string) ($state['confirm'] ?? '')) !== '';
    }

    /**
     * What a choice installs, for the button that does it: "Paper 1.21.4", or a modpack's egg and pack.
     *
     * @param  array<string, mixed>  $state
     */
    public static function describe(array $state): string
    {
        $type = (string) ($state['type'] ?? '');
        $name = self::eggs()[$type][(int) ($state['egg'] ?? 0)] ?? '';

        return $type === 'modpack' ? ((string) ($state['pack'] ?? '') !== '' ? trim((string) $state['pack']) : $name) : trim($name.' '.($state['version'] ?? ''));
    }

    /** Why the software cannot be changed now (a key under software.blocked), or null. */
    public static function blocked(Server $server): ?string
    {
        if ($server->status !== null || ! $server->installed_at) {
            return 'installing';
        }
        try {
            $state = self::$state !== null ? (self::$state)($server) : (string) $server->retrieveStatus()->value;
        } catch (Throwable) {
            $state = 'unknown';
        }
        if ($state !== 'offline') {
            return 'running';
        }

        return self::backupState($server) === 'ok' ? null : 'backup';
    }

    /** ok (a successful backup from the last 30 minutes), running (one is being made) or none. */
    public static function backupState(Server $server): string
    {
        $recent = $server->backups()->where('created_at', '>=', now()->subMinutes(30));
        if ((clone $recent)->where('is_successful', true)->whereNotNull('completed_at')->exists()) {
            return 'ok';
        }

        return (clone $recent)->whereNull('completed_at')->exists() ? 'running' : 'none';
    }

    /**
     * The pack a person typed: its id, or the link to its page. Modrinth takes a slug or id, CurseForge and FTB a
     * number. Null when it is neither.
     */
    public static function packId(string $site, string $typed): ?string
    {
        $typed = trim($typed);
        if ($site === 'modrinth') {
            if (preg_match('~modrinth\.com/modpack/([\w-]{1,64})~i', $typed, $match) === 1) {
                return $match[1];
            }

            return preg_match('/^[\w-]{1,64}$/', $typed) === 1 ? $typed : null;
        }
        if ($site === 'ftb' && preg_match('~feed-the-beast\.com/modpacks?/(\d{1,10})~i', $typed, $match) === 1) {
            return $match[1];
        }

        return in_array($site, ['ftb', 'curseforge'], true) && preg_match('/^\d{1,10}$/', $typed) === 1 ? $typed : null;
    }

    /** The pack site of a modpack egg: modrinth, curseforge, ftb or ''. */
    public static function site(int $eggId): string
    {
        $egg = Egg::query()->with('variables')->find($eggId);

        return $egg === null ? '' : ServerKind::of((string) $egg->name, (array) ($egg->features ?? []), self::defaults($egg))['modpack'];
    }

    /**
     * The versions of a pack, newest first (id => name); [] when the site does not answer or the pack is not known.
     *
     * @return array<string, string>
     */
    public static function packVersions(string $site, string $pack): array
    {
        $id = self::packId($site, $pack);
        if ($id === null || ! isset(self::PACK_VARIABLE[$site])) {
            return [];
        }
        $key = $site === 'curseforge' ? (Keys::get(Keys::CURSEFORGE, null) ?? '') : '';
        try {
            return Cache::remember('simplify-toolkit.pack-versions.'.md5($site.$id.$key), 1800,
                fn () => PackVersions::of($site, [self::PACK_VARIABLE[$site] => $id], $key));
        } catch (Throwable $error) {
            report($error);

            return [];
        }
    }

    /**
     * Minecraft releases, newest first, from Mojang's public version list; cached six hours, a failed lookup ten
     * minutes, so an unreachable Mojang never slows the page down twice.
     *
     * @return array<string, string>
     */
    public static function releases(): array
    {
        $cached = Cache::get('simplify-toolkit.mojang-releases');
        if (! is_array($cached)) {
            $ids = [];
            try {
                foreach ((array) ((Web::json(self::MANIFEST) ?? [])['versions'] ?? []) as $version) {
                    if (is_array($version) && ($version['type'] ?? '') === 'release' && is_string($version['id'] ?? null) && self::validVersion($version['id'])) {
                        $ids[] = $version['id'];
                    }
                }
            } catch (Throwable) {
                $ids = [];
            }
            $cached = array_slice($ids, 0, 80);
            Cache::put('simplify-toolkit.mojang-releases', $cached, $cached === [] ? 600 : 21600);
        }
        $list = $cached !== [] ? $cached : self::RELEASES;

        return array_combine($list, $list);
    }

    public static function validVersion(string $version): bool
    {
        return preg_match('/^\d{1,3}(\.\d{1,3}){1,3}$/', $version) === 1;
    }

    /** Java for a Minecraft release. Paper asks for newer Java than Vanilla does. */
    public static function java(string $minecraft, string $type): int
    {
        if (version_compare($minecraft, '26.1', '>=')) {
            return 25;
        }
        if ($type === 'plugins') {
            return match (true) {
                version_compare($minecraft, '1.20', '>=') => 21,
                version_compare($minecraft, '1.17', '>=') => 17,
                version_compare($minecraft, '1.16.5', '>=') => 16,
                version_compare($minecraft, '1.12', '>=') => 11,
                default => 8,
            };
        }

        return match (true) {
            version_compare($minecraft, '1.20.5', '>=') => 21,
            version_compare($minecraft, '1.18', '>=') => 17,
            version_compare($minecraft, '1.17', '>=') => 16,
            default => 8,
        };
    }

    /**
     * The egg's image for a Java version, matched on the image tag first (java_21) and the label second; the first
     * image when none fits.
     *
     * @param  array<string, mixed>  $images  label => image
     */
    public static function image(array $images, ?int $java): string
    {
        $images = array_filter($images, 'is_string');
        if ($java !== null) {
            $pattern = '/(?:java|jdk|jre)[-_ ]?(\d+)(?=$|[^0-9])/i';
            foreach ($images as $label => $image) {
                if (preg_match($pattern, $image, $match) === 1 ? (int) $match[1] === $java
                    : (preg_match($pattern, (string) $label, $match) === 1 && (int) $match[1] === $java)) {
                    return $image;
                }
            }
        }

        return (string) (reset($images) ?: '');
    }

    /**
     * The startup for the choices: the egg's own defaults with the chosen version or pack, its startup command and
     * the image for the Java it needs. A variable the egg leaves empty keeps the server's own value (Paper's User
     * Agent, CurseForge's API key).
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, string>  $own  the server's values now
     * @return array{egg_id: int, image: string, startup: string, environment: array<string, string>}|string
     *                                                                                                       the startup, or the field that is wrong
     */
    public static function startup(array $state, array $own): array|string
    {
        $type = (string) ($state['type'] ?? '');
        $egg = Egg::query()->with('variables')->find((int) ($state['egg'] ?? 0));
        if ($egg === null || ! in_array($type, self::TYPES, true) || self::typeOf((string) $egg->name, (array) ($egg->features ?? []), self::defaults($egg)) !== $type) {
            return 'egg';
        }
        $environment = [];
        foreach (self::defaults($egg) as $name => $default) {
            $environment[$name] = $default === '' && ($own[$name] ?? '') !== '' ? $own[$name] : $default;
        }
        $java = null;
        if ($type === 'modpack') {
            $site = ServerKind::of((string) $egg->name, (array) ($egg->features ?? []), self::defaults($egg))['modpack'];
            $pack = self::packId($site, (string) ($state['pack'] ?? ''));
            if ($pack === null) {
                return 'pack';
            }
            $version = trim((string) ($state['pack_version'] ?? ''));
            if ($version !== '' && preg_match('/^[\w.-]{1,128}$/', $version) !== 1) {
                return 'pack_version';
            }
            $environment[self::PACK_VARIABLE[$site]] = $pack;
            $environment[PackVersions::VARIABLE[$site]] = $version;
        } else {
            $version = trim((string) ($state['version'] ?? ''));
            if (! self::validVersion($version)) {
                return 'version';
            }
            foreach (self::VERSION_VARIABLES as $name) {
                if (array_key_exists($name, $environment)) {
                    $environment[$name] = $version;
                }
            }
            $java = self::java($version, $type);
        }
        $image = self::image((array) ($egg->docker_images ?? []), $java);
        if ($image === '') {
            return 'egg';
        }

        // Pelican keeps an egg's start commands as a list (label => command); the first is its default.
        $commands = (array) ($egg->startup_commands ?? []);
        $command = (string) (reset($commands) ?: '');

        return ['egg_id' => (int) $egg->id, 'image' => $image, 'startup' => $command, 'environment' => $environment];
    }

    /** @return array{egg_id: int, image: string, startup: string, environment: array<string, string>} */
    public static function current(Server $server): array
    {
        return [
            'egg_id' => (int) $server->egg_id,
            'image' => (string) $server->image,
            'startup' => (string) $server->startup,
            'environment' => self::variables($server),
        ];
    }

    /**
     * Writes the new startup and reinstalls; the old one is kept on disk first and written back when it fails.
     *
     * @param  array{egg_id: int, image: string, startup: string, environment: array<string, string>}  $startup
     */
    public static function apply(Server $server, array $startup): void
    {
        $old = self::current($server);
        Storage::disk('local')->put(
            'simplify-toolkit/software/'.$server->uuid.'/'.now()->format('Ymd-His').'.json',
            json_encode($old, JSON_THROW_ON_ERROR),
        );
        self::write($server, $startup);
        // A pack installs its own loader; an old one next to it stops the start file from being linked (LoaderFiles).
        $egg = Egg::query()->with('variables')->find($startup['egg_id']);
        if ($egg !== null && self::typeOf((string) $egg->name, (array) ($egg->features ?? []), self::defaults($egg)) === 'modpack') {
            LoaderFiles::clear($server);
        }
        try {
            self::$reinstall !== null ? (self::$reinstall)($server->fresh()) : app(ReinstallServerService::class)->handle($server->fresh());
        } catch (Throwable $exception) {
            self::write($server->fresh(), $old);
            throw $exception;
        }
    }

    /**
     * The egg, image, startup command and variables as one change. Variables the egg does not have are left out.
     *
     * @param  array{egg_id: int, image: string, startup: string, environment: array<string, string>}  $startup
     */
    private static function write(Server $server, array $startup): void
    {
        DB::transaction(function () use ($server, $startup): void {
            $server->forceFill([
                'egg_id' => $startup['egg_id'],
                'image' => $startup['image'],
                'startup' => $startup['startup'],
                'skip_scripts' => false,
            ])->save();
            ServerVariable::query()->where('server_id', $server->id)->delete();
            foreach (EggVariable::query()->where('egg_id', $startup['egg_id'])->get() as $variable) {
                ServerVariable::query()->create([
                    'server_id' => $server->id,
                    'variable_id' => $variable->id,
                    'variable_value' => (string) ($startup['environment'][$variable->env_variable] ?? $variable->default_value ?? ''),
                ]);
            }
        });
    }

    /** @param  array<string, string>  $variables */
    private static function version(array $variables): ?string
    {
        foreach (self::VERSION_VARIABLES as $name) {
            if (self::validVersion(trim((string) ($variables[$name] ?? '')))) {
                return trim($variables[$name]);
            }
        }

        return null;
    }

    /** @return array<string, string> */
    private static function variables(Server $server): array
    {
        $values = ServerVariable::query()->where('server_id', $server->id)->pluck('variable_value', 'variable_id');
        $variables = [];
        foreach (EggVariable::query()->where('egg_id', $server->egg_id)->get() as $variable) {
            $variables[(string) $variable->env_variable] = (string) ($values[$variable->id] ?? $variable->default_value ?? '');
        }

        return $variables;
    }

    /** @return array<string, string> */
    private static function defaults(Egg $egg): array
    {
        $defaults = [];
        foreach ($egg->variables as $variable) {
            $defaults[(string) $variable->env_variable] = (string) ($variable->default_value ?? '');
        }

        return $defaults;
    }
}
