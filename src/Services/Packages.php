<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Exceptions\Repository\FileExistsException;
use App\Facades\Activity;
use App\Models\Server;
use App\Repositories\Daemon\DaemonFileRepository;
use Illuminate\Support\Facades\Cache;
use Simplify\Toolkit\Models\Package;
use Simplify\Toolkit\Models\ServerChoice;
use Simplify\Toolkit\Services\Sources\Catalog;
use Simplify\Toolkit\Services\Sources\Versions;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * The plugins or mods of one server: what it runs, what is installed, and installing, switching off and removing.
 * Files only change through Wings; removed and replaced files go to a backup folder instead of being deleted.
 */
final class Packages
{
    public const BACKUPS = '.simplify-toolkit-backups';

    public function __construct(private readonly Server $server, private readonly Catalog $catalog) {}

    public static function for(Server $server): self
    {
        return new self($server, new Catalog(Keys::curseForge(user())));
    }

    /**
     * What the server runs. loader and minecraft are '' when neither the egg nor the owner says; the page then asks.
     *
     * @return array{kind: string, loader: string, minecraft: string, directory: string, detected: bool}
     */
    public function context(): array
    {
        $kind = ServerKind::forServer($this->server);
        $choice = ServerChoice::query()->where('server_id', $this->server->id)->first();
        $loader = $kind['loader'];
        $minecraft = $kind['version'];
        if (($loader === '' || $minecraft === '') && $kind['modpack'] !== '') {
            $pack = $this->modpack($kind['modpack']);
            $loader = $loader ?: $pack['loader'];
            $minecraft = $minecraft ?: $pack['minecraft'];
        }
        if ($minecraft === '' && $kind['kind'] === 'plugins' && ! $kind['proxy']) {
            $minecraft = $this->runningVersion();
        }
        $detected = $loader !== '' && $minecraft !== '';
        $loader = $loader ?: (string) $choice?->loader;
        $minecraft = $minecraft ?: (string) $choice?->minecraft;

        return [
            'kind' => $kind['kind'],
            'loader' => $loader,
            'minecraft' => $minecraft,
            'directory' => $kind['kind'] === 'plugins' ? '/plugins' : '/mods',
            'detected' => $detected,
        ];
    }

    /** Saves what the owner chose when the egg does not say. */
    public function choose(string $loader, string $minecraft): void
    {
        abort_unless(in_array($loader, [...ServerKind::MOD_LOADERS, ...ServerKind::PLUGIN_LOADERS, ''], true), 422);
        abort_unless($minecraft === '' || preg_match('/^\d+\.\d+(\.\d+)?$/', $minecraft) === 1, 422);
        ServerChoice::query()->updateOrCreate(['server_id' => $this->server->id], ['loader' => $loader, 'minecraft' => $minecraft]);
    }

    /** Paper and Purpur set to "latest": the version they really run, from the file Paper writes on start. */
    private function runningVersion(): string
    {
        return (string) Cache::remember('simplify-toolkit.running.'.$this->server->uuid, 300, function (): string {
            try {
                $history = json_decode($this->files()->getContent('/version_history.json', 65536), true);
            } catch (Throwable) {
                return '';
            }

            return preg_match('/\(MC: (\d+\.\d+(?:\.\d+)?)\)/', (string) ($history['currentVersion'] ?? ''), $match) ? $match[1] : '';
        });
    }

    /**
     * The loader and Minecraft version of a modpack, from its site (Modrinth) or its files (FTB).
     *
     * @return array{loader: string, minecraft: string}
     */
    private function modpack(string $modpack): array
    {
        return Cache::remember('simplify-toolkit.modpack.'.$this->server->uuid, 3600, function () use ($modpack): array {
            $variables = $this->variables();
            if ($modpack === 'modrinth' && preg_match('/^\w{1,64}$/', $variables['VERSION_ID'] ?? '') === 1) {
                $version = Web::json('https://api.modrinth.com/v2/version/'.$variables['VERSION_ID']) ?? [];
                $loader = (string) (array_values(array_intersect(ServerKind::MOD_LOADERS, (array) ($version['loaders'] ?? [])))[0] ?? '');

                return ['loader' => $loader, 'minecraft' => (string) ($version['game_versions'][0] ?? '')];
            }
            if ($modpack === 'ftb') {
                foreach (['neoforge' => '/libraries/net/neoforged/neoforge', 'forge' => '/libraries/net/minecraftforge/forge', 'fabric' => '/.fabric'] as $loader => $path) {
                    try {
                        if ($this->files()->getDirectory($path)) {
                            return ['loader' => $loader, 'minecraft' => ''];
                        }
                    } catch (Throwable) {
                    }
                }
            }

            return ['loader' => '', 'minecraft' => ''];
        });
    }

    /**
     * The modpack this server runs: from the egg (Modrinth, FTB, CurseForge) or, for a pack put on by hand, from the
     * pack file in the server's main folder. null when it runs no modpack.
     *
     * @return array{name: string, version: string, url: string, icon: string}|null
     */
    public function installedModpack(): ?array
    {
        $pack = Modpack::of($this->server);
        if ($pack !== null) {
            return $pack;
        }
        // [] = no pack file; Cache::remember does not keep null.
        $file = Cache::remember('simplify-toolkit.pack-file.'.$this->server->uuid, 600, fn (): array => $this->packFile());
        if ($file !== []) {
            return $file;
        }
        if (ServerKind::forServer($this->server)['modpack'] === '') {
            return null;
        }
        $id = $this->variables()['PROJECT_ID'] ?? '';

        return [
            'name' => '',
            'version' => '',
            'url' => preg_match('/^\d{1,10}$/', $id) === 1 ? 'https://www.curseforge.com/projects/'.$id : '',
            'icon' => '',
        ];
    }

    /**
     * Name and version from modrinth.index.json (Modrinth) or manifest.json (CurseForge) in the main folder.
     *
     * @return array{name: string, version: string, url: string, icon: string}|array{}
     */
    private function packFile(): array
    {
        try {
            $names = array_column($this->files()->getDirectory('/'), 'name');
            foreach (['modrinth.index.json' => 'versionId', 'manifest.json' => 'version'] as $file => $versionKey) {
                if (! in_array($file, $names, true)) {
                    continue;
                }
                $index = json_decode($this->files()->getContent('/'.$file, 2097152), true);
                if (! is_array($index) || ($file === 'manifest.json' && ($index['manifestType'] ?? '') !== 'minecraftModpack')) {
                    continue;
                }

                return [
                    'name' => mb_substr((string) ($index['name'] ?? ''), 0, 80),
                    'version' => mb_substr((string) ($index[$versionKey] ?? ''), 0, 40),
                    'url' => '',
                    'icon' => '',
                ];
            }
        } catch (Throwable) {
        }

        return [];
    }

    /** @return array<string, string> */
    private function variables(): array
    {
        $variables = [];
        foreach ($this->server->variables as $variable) {
            $variables[$variable->env_variable] = (string) ($variable->server_value ?? $variable->default_value);
        }

        return $variables;
    }

    /**
     * The .jar files in the plugins or mods folder, with what Simplify Toolkit knows about the ones it installed.
     *
     * @return list<array<string, mixed>>
     */
    public function installed(?array $context = null): array
    {
        // The page passes the context it just read, so Wings is not asked twice.
        $context ??= $this->context();
        $tracked = Package::query()->where('server_id', $this->server->id)->get()->keyBy('filename');
        $items = [];
        foreach ($this->files()->getDirectory($context['directory']) as $file) {
            $name = (string) ($file['name'] ?? '');
            if (! ($file['file'] ?? true) || preg_match('/\.jar(\.disabled)?$/i', $name) !== 1) {
                continue;
            }
            $base = (string) preg_replace('/\.disabled$/i', '', $name);
            /** @var Package|null $package */
            $package = $tracked[$base] ?? null;
            [$title, $version] = Versions::fromFilename($name);
            $items[] = [
                'file' => $name,
                'enabled' => ! str_ends_with(strtolower($name), '.disabled'),
                'title' => $package->title ?? $title,
                'version' => $package?->version ?: $version,
                'source' => $package->source ?? '',
                'key' => $package->key ?? '',
                'icon' => $package->icon ?? '',
                'page' => $package->page ?? '',
                'size' => (int) ($file['size'] ?? 0),
                'off_reason' => $package->off_reason ?? '',
                'package_id' => $package?->id,
                'watched' => $package?->watch_since !== null,
            ];
        }
        usort($items, fn (array $a, array $b) => strcasecmp($a['title'], $b['title']));

        return $items;
    }

    /**
     * Downloads the chosen release into the plugins or mods folder. A version of the same plugin installed before is
     * moved to the backup folder once the download is there, so a failed download leaves it in use.
     *
     * @param  array<string, mixed>  $card  title, icon and page from the search result
     * @return array<string, mixed> the release that was installed
     */
    public function install(string $key, bool $anyway, array $card = []): array
    {
        $context = $this->context();
        abort_unless(Catalog::parseKey($key) !== null, 422, __('simplify-toolkit::packages.unknown'));
        abort_if($context['loader'] === '' || $context['minecraft'] === '', 422, __('simplify-toolkit::packages.choose_first'));
        $release = $this->catalog->releases([$key], $context['kind'], $context['loader'], $context['minecraft'])[$key] ?? null;
        abort_unless(is_array($release), 422, __('simplify-toolkit::packages.unknown'));
        abort_unless($release['installable'], 422, __('simplify-toolkit::sources.'.$release['reason'], ['site' => $release['label']]));
        abort_unless($release['fits'] || $anyway, 409, __('simplify-toolkit::packages.not_for_version', ['version' => $context['minecraft']]));
        $missing = $this->missingDependencies($release['needs']);
        abort_if($missing !== [], 422, __('simplify-toolkit::packages.needs', ['names' => implode(', ', $missing)]));

        $old = Package::query()->where('server_id', $this->server->id)->where('key', $key)->first();
        $this->download($release['url'], $context['directory'], $release['filename'], $old?->filename);
        Activity::event('server:file.pull')->subject($this->server)
            ->property('directory', $context['directory'])->property('url', $release['url'])->log();
        Package::query()->updateOrCreate(['server_id' => $this->server->id, 'key' => $key], [
            'source' => $release['source'],
            'directory' => $context['directory'],
            'filename' => $release['filename'],
            'title' => mb_substr((string) ($card['title'] ?? $old->title ?? Versions::fromFilename($release['filename'])[0]), 0, 100),
            'version' => $release['version'],
            'version_id' => $release['version_id'],
            'icon' => Web::https($card['icon'] ?? null) ?? ($old->icon ?? ''),
            'page' => Web::https($card['page'] ?? null) ?? Web::https($release['page']) ?? ($old->page ?? ''),
            'fits' => $release['fits'],
            // Watched until the next start: a plugin that fails to load then is switched off (StartCheck).
            'watch_since' => $context['kind'] === 'plugins' ? now() : null,
            'off_reason' => '',
            'off_lines' => null,
        ]);

        return $release;
    }

    /**
     * Installs the newest release of a plugin installed here before, as 0.7.0's Update did; null when it has that one.
     *
     * @return array<string, mixed>|null the release that was installed
     */
    public function update(string $file, bool $anyway): ?array
    {
        $base = (string) preg_replace('/\.disabled$/i', '', self::checkName($file));
        $package = Package::query()->where('server_id', $this->server->id)->where('filename', $base)->first();
        abort_if($package === null, 404, __('simplify-toolkit::packages.unknown'));
        $context = $this->context();
        $release = $this->catalog->releases([$package->key], $context['kind'], $context['loader'], $context['minecraft'])[$package->key] ?? null;
        if (is_array($release) && $release['version_id'] !== '' && $release['version_id'] === $package->version_id) {
            return null;
        }

        return $this->install($package->key, $anyway, ['title' => $package->title, 'icon' => $package->icon, 'page' => $package->page]);
    }

    /**
     * Update all and Update selected (Jeroen 14-12): the newest release for each chosen plugin or mod, one after another.
     * A release that is only made for another version is skipped (its own Update asks first); one that cannot be
     * installed is named. The sites are asked once per 24 files instead of once per file.
     *
     * @param  list<string>  $files
     * @return array{updated: list<string>, current: int, skipped: list<string>, failed: list<string>}
     */
    public function updateMany(array $files): array
    {
        $bases = array_values(array_unique(array_map(fn ($file) => (string) preg_replace('/\.disabled$/i', '', self::checkName((string) $file)), $files)));
        $result = ['updated' => [], 'current' => 0, 'skipped' => [], 'failed' => []];
        $packages = Package::query()->where('server_id', $this->server->id)->whereIn('filename', $bases)->get();
        if ($packages->isEmpty()) {
            return $result;
        }
        $context = $this->context();
        abort_if($context['loader'] === '' || $context['minecraft'] === '', 422, __('simplify-toolkit::packages.choose_first'));
        $releases = [];
        foreach (array_chunk($packages->pluck('key')->unique()->values()->all(), 24) as $keys) {
            $releases += $this->catalog->releases($keys, $context['kind'], $context['loader'], $context['minecraft']);
        }
        foreach ($packages as $package) {
            $name = (string) $package->title;
            $plan = self::plan($releases[$package->key] ?? null, (string) $package->version_id);
            if ($plan === 'current') {
                $result['current']++;

                continue;
            }
            if ($plan !== 'update') {
                $result[$plan][] = $name;

                continue;
            }
            try {
                $this->install($package->key, false, ['title' => $package->title, 'icon' => $package->icon, 'page' => $package->page]);
                $result['updated'][] = $name;
            } catch (HttpException $refused) {
                $result[$refused->getStatusCode() === 409 ? 'skipped' : 'failed'][] = $name;
            } catch (Throwable $error) {
                report($error);
                $result['failed'][] = $name;
            }
        }

        return $result;
    }

    /**
     * What Update all does with one installed file: 'current' (has the newest), 'update', 'skipped' (newest is for
     * another version) or 'failed' (no release, or one that cannot be installed from here).
     *
     * @param  array<string, mixed>|null  $release
     */
    public static function plan(?array $release, string $versionId): string
    {
        if (! is_array($release) || ! ($release['installable'] ?? false)) {
            return 'failed';
        }
        if (($release['version_id'] ?? '') !== '' && $release['version_id'] === $versionId) {
            return 'current';
        }

        return ($release['fits'] ?? false) ? 'update' : 'skipped';
    }

    /**
     * Required Modrinth projects that are not installed yet, by name.
     *
     * @param  list<string>  $needs
     * @return list<string>
     */
    private function missingDependencies(array $needs): array
    {
        $installed = Package::query()->where('server_id', $this->server->id)->pluck('key')->all();
        $missing = array_values(array_filter($needs, fn (string $id) => ! in_array('modrinth:'.$id, $installed, true)));
        if ($missing === []) {
            return [];
        }
        $projects = Web::json('https://api.modrinth.com/v2/projects?'.http_build_query(['ids' => json_encode($missing)])) ?? [];
        $names = array_column(array_filter($projects, 'is_array'), 'title', 'id');

        return array_map(fn (string $id) => (string) ($names[$id] ?? $id), $missing);
    }

    /** Off = renamed to .jar.disabled, which the server skips on start. */
    public function toggle(string $file, bool $on): void
    {
        $directory = ltrim($this->context()['directory'], '/');
        $base = (string) preg_replace('/\.disabled$/i', '', self::checkName($file));
        $target = $on ? $base : $base.'.disabled';
        if ($target === $file) {
            return;
        }
        $this->files()->renameFiles('/', [['from' => $directory.'/'.$file, 'to' => $directory.'/'.$target]])->throw();
        Activity::event('server:file.rename')->subject($this->server)->property('directory', '/'.$directory)
            ->property('files', [['from' => $file, 'to' => $target]])->log();
        // Switched on by hand: watched again on the next start, and the old reason is gone.
        Package::query()->where('server_id', $this->server->id)->where('filename', $base)->update([
            'watch_since' => $on && $directory === 'plugins' ? now() : null, 'off_reason' => '', 'off_lines' => null,
        ]);
    }

    /**
     * The log lines saved when a plugin was switched off after a start.
     *
     * @return list<string>
     */
    public function offLines(string $file): array
    {
        $base = (string) preg_replace('/\.disabled$/i', '', self::checkName($file));

        return (array) (Package::query()->where('server_id', $this->server->id)->where('filename', $base)->value('off_lines') ?? []);
    }

    /** Moves the file to the backup folder and forgets it. */
    public function remove(string $file): void
    {
        $context = $this->context();
        $this->archive($context['directory'], [self::checkName($file)]);
        $base = (string) preg_replace('/\.disabled$/i', '', $file);
        Package::query()->where('server_id', $this->server->id)->where('filename', $base)->delete();
    }

    /**
     * @param  list<string>  $names  files that do not exist are skipped
     * @return list<array{from: string, to: string}> what was moved, from the server's main folder
     */
    private function archive(string $directory, array $names): array
    {
        $existing = array_column($this->files()->getDirectory($directory), 'name');
        $names = array_values(array_intersect($names, $existing));
        if ($names === []) {
            return [];
        }
        try {
            $this->files()->createDirectory(self::BACKUPS, '/')->throw();
        } catch (FileExistsException) {
        }
        $moves = array_map(fn (string $name) => ['from' => ltrim($directory, '/').'/'.$name, 'to' => self::BACKUPS.'/'.date('Ymd-His').'-'.$name], $names);
        $this->files()->renameFiles('/', $moves)->throw();
        Activity::event('server:file.rename')->subject($this->server)->property('directory', '/')->property('files', $moves)->log();

        return $moves;
    }

    /**
     * Downloads next to the plugin under a name the server does not load, then swaps: the old file (and one that has
     * the new name already) to the backup folder, the new one in its place. When a step fails, the old file is back.
     */
    private function download(string $url, string $directory, string $filename, ?string $old): void
    {
        $part = $filename.'.part';
        $moves = [];
        try {
            $this->files()->pull($url, $directory, ['filename' => $part, 'foreground' => true])->throw();
            $names = array_unique(array_filter([$old, $filename]));
            $moves = $this->archive($directory, [...$names, ...array_map(fn (string $name) => $name.'.disabled', $names)]);
            $this->files()->renameFiles($directory, [['from' => $part, 'to' => $filename]])->throw();
        } catch (Throwable $exception) {
            $this->undo($directory, $part, $moves);
            throw $exception;
        }
    }

    /** @param  list<array{from: string, to: string}>  $moves */
    private function undo(string $directory, string $part, array $moves): void
    {
        try {
            if ($moves !== []) {
                $this->files()->renameFiles('/', array_map(fn (array $move) => ['from' => $move['to'], 'to' => $move['from']], $moves))->throw();
            }
            $this->files()->deleteFiles($directory, [$part]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private static function checkName(string $file): string
    {
        abort_unless(preg_match('/^[a-zA-Z0-9._+ -]{1,160}\.jar(\.disabled)?$/', $file) === 1, 422);

        return $file;
    }

    private function files(): DaemonFileRepository
    {
        return app(DaemonFileRepository::class)->setServer($this->server);
    }
}
