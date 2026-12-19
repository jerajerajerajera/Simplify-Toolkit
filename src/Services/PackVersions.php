<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

/**
 * The versions of a modpack, newest first, from the pack's site: id => name. The id is what the egg keeps in its
 * version variable (Modrinth's version id, CurseForge's file id, FTB's version id). Update pack uses these.
 */
final class PackVersions
{
    /** At most this many versions; older ones are seldom wanted and make the list long. */
    public const LIMIT = 30;

    /** The egg variable that holds the installed version, per pack site. */
    public const VARIABLE = ['modrinth' => 'VERSION_ID', 'curseforge' => 'VERSION_ID', 'ftb' => 'FTB_MODPACK_VERSION_ID'];

    /**
     * @param  array<string, string>  $variables  the egg's variables
     * @return array<string, string>
     */
    public static function of(string $modpack, array $variables, string $key = ''): array
    {
        return match ($modpack) {
            'modrinth' => self::modrinth($variables['PROJECT_ID'] ?? ''),
            'ftb' => self::ftb($variables['FTB_MODPACK_ID'] ?? ''),
            'curseforge' => $key !== '' ? self::curseForge($variables['PROJECT_ID'] ?? '', $key) : [],
            default => [],
        };
    }

    /** @return array<string, string> */
    private static function modrinth(string $id): array
    {
        if (preg_match('/^[\w-]{1,64}$/', $id) !== 1) {
            return [];
        }
        $versions = [];
        foreach ((array) (Web::json('https://api.modrinth.com/v2/project/'.rawurlencode($id).'/version') ?? []) as $version) {
            if (is_array($version) && preg_match('/^\w{1,64}$/', (string) ($version['id'] ?? '')) === 1) {
                $versions[(string) $version['id']] = [(string) ($version['date_published'] ?? ''), self::label($version['version_number'] ?? $version['name'] ?? '')];
            }
        }

        return self::newestFirst($versions);
    }

    /** @return array<string, string> */
    private static function ftb(string $id): array
    {
        if (preg_match('/^\d{1,10}$/', $id) !== 1) {
            return [];
        }
        $versions = [];
        foreach ((array) ((Web::json('https://api.feed-the-beast.com/v1/modpacks/public/modpack/'.$id) ?? [])['versions'] ?? []) as $version) {
            // Only releases: FTB lists alpha and beta builds too, which no update should pick by itself.
            if (is_array($version) && preg_match('/^\d{1,12}$/', (string) ($version['id'] ?? '')) === 1 && in_array(strtolower((string) ($version['type'] ?? 'release')), ['release', ''], true)) {
                $versions[(string) $version['id']] = [(string) ($version['updated'] ?? $version['id']), self::label($version['name'] ?? '')];
            }
        }

        return self::newestFirst($versions);
    }

    /** @return array<string, string> */
    private static function curseForge(string $id, string $key): array
    {
        if (preg_match('/^\d{1,10}$/', $id) !== 1) {
            return [];
        }
        $files = (array) ((Web::json('https://api.curseforge.com/v1/mods/'.$id.'/files?pageSize=50', ['x-api-key' => $key]) ?? [])['data'] ?? []);
        $versions = [];
        foreach ($files as $file) {
            if (is_array($file) && preg_match('/^\d{1,12}$/', (string) ($file['id'] ?? '')) === 1) {
                $versions[(string) $file['id']] = [(string) ($file['fileDate'] ?? ''), self::label($file['displayName'] ?? '')];
            }
        }

        return self::newestFirst($versions);
    }

    private static function label(mixed $name): string
    {
        return mb_substr(trim((string) $name), 0, 60);
    }

    /**
     * @param  array<string, array{0: string, 1: string}>  $versions  id => [date or number to sort by, name]
     * @return array<string, string>
     */
    private static function newestFirst(array $versions): array
    {
        uasort($versions, fn (array $a, array $b) => is_numeric($a[0]) && is_numeric($b[0]) ? (float) $b[0] <=> (float) $a[0] : strcmp($b[0], $a[0]));
        $list = [];
        foreach (array_slice($versions, 0, self::LIMIT, true) as $id => [, $name]) {
            $list[(string) $id] = $name !== '' ? $name : (string) $id;
        }

        return $list;
    }
}
