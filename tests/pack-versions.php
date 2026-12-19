<?php

// Update pack's version lists without a panel: newest first, releases only for FTB, at most PackVersions::LIMIT.
declare(strict_types=1);

require __DIR__.'/../src/Services/Web.php';
require __DIR__.'/../src/Services/PackVersions.php';

use Simplify\Toolkit\Services\PackVersions;
use Simplify\Toolkit\Services\Web;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}

$asked = [];
Web::$transport = function (string $url, array $headers) use (&$asked): ?string {
    $asked[] = [$url, $headers['x-api-key'] ?? null];

    return match ($url) {
        'https://api.modrinth.com/v2/project/fabulously-optimized/version' => json_encode([
            ['id' => 'Old1', 'version_number' => '6.3.0', 'date_published' => '2025-01-01T00:00:00Z'],
            ['id' => 'New1', 'version_number' => '6.4.0', 'date_published' => '2025-03-01T00:00:00Z'],
            ['id' => '../x', 'version_number' => 'bad id'],
        ]),
        'https://api.feed-the-beast.com/v1/modpacks/public/modpack/135' => json_encode(['versions' => [
            ['id' => 100577, 'name' => '1.5.1', 'type' => 'release', 'updated' => 1760000000],
            ['id' => 100686, 'name' => '1.13.1', 'type' => 'release', 'updated' => 1797613802],
            ['id' => 100690, 'name' => '1.14.0-beta', 'type' => 'beta', 'updated' => 1797700000],
        ]]),
        'https://api.curseforge.com/v1/mods/925200/files?pageSize=50' => json_encode(['data' => [
            ['id' => 6113000, 'displayName' => 'ATM10-2.40', 'fileDate' => '2025-01-10T00:00:00Z'],
            ['id' => 6200000, 'displayName' => 'ATM10-2.41', 'fileDate' => '2025-02-10T00:00:00Z'],
        ]]),
        default => null,
    };
};

check(PackVersions::of('modrinth', ['PROJECT_ID' => 'fabulously-optimized']) === ['New1' => '6.4.0', 'Old1' => '6.3.0'], 'Modrinth: newest first, a bad id left out');
check(PackVersions::of('ftb', ['FTB_MODPACK_ID' => '135']) === ['100686' => '1.13.1', '100577' => '1.5.1'], 'FTB: newest first, betas left out');
check(PackVersions::of('curseforge', ['PROJECT_ID' => '925200'], 'cf-key') === ['6200000' => 'ATM10-2.41', '6113000' => 'ATM10-2.40'], 'CurseForge: newest first');
check(end($asked) === ['https://api.curseforge.com/v1/mods/925200/files?pageSize=50', 'cf-key'], 'CurseForge: asked with the key');
$count = count($asked);
check(PackVersions::of('curseforge', ['PROJECT_ID' => '925200']) === [] && count($asked) === $count, 'CurseForge without a key: nothing asked');
check(PackVersions::of('ftb', ['FTB_MODPACK_ID' => '../1']) === [] && count($asked) === $count, 'a bad pack id: nothing asked');
check(PackVersions::of('technic', []) === [], 'an unknown pack site: no versions');
check(PackVersions::VARIABLE['ftb'] === 'FTB_MODPACK_VERSION_ID' && PackVersions::VARIABLE['modrinth'] === 'VERSION_ID', 'the version variable per site');

if ($failures) {
    echo 'FAIL '.implode("\nFAIL ", $failures)."\n";
    exit(1);
}
echo "PASS Update pack's version lists\n";
