<?php

// Server software without a panel: which eggs a server can switch to, the pack a person types, Java and its image,
// and the server name typed to confirm.
declare(strict_types=1);

require __DIR__.'/../src/Services/ServerKind.php';
require __DIR__.'/../src/Services/PackVersions.php';
require __DIR__.'/../src/Services/ServerSoftware.php';
require __DIR__.'/../src/Services/ConfirmName.php';

use Simplify\Toolkit\Services\ConfirmName;
use Simplify\Toolkit\Services\ServerSoftware;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    if (! $ok) {
        $failures[] = $what;
    }
}
function type(string $egg, array $features = ['eula'], array $variables = []): ?string
{
    return ServerSoftware::typeOf($egg, $features, $variables);
}

// Types: only Minecraft Java eggs a server's files fit.
check(type('Vanilla Minecraft') === 'vanilla', 'Vanilla Minecraft is vanilla');
check(type('Paper') === 'plugins' && type('Purpur') === 'plugins', 'Paper and Purpur have plugins');
check(type('NeoForge') === 'mods' && type('Fabric') === 'mods' && type('Forge Enhanced', [], ['MC_VERSION' => '1.20.1']) === 'mods', 'loaders have mods');
check(type('Modrinth Modpack') === 'modpack' && type('CurseForge Generic') === 'modpack' && type('Feed The Beast') === 'modpack', 'pack eggs are modpacks');
check(type('Velocity') === null && type('BungeeCord') === null, 'proxies cannot switch: they have other files');
check(type('Bedrock Dedicated') === null, 'Bedrock cannot switch');
check(type('Technic Generic') === null && type('SpongeVanilla') === null, 'Technic and SpongeVanilla are left out');
check(type('Terraria Vanilla', [], []) === null && type('Arma Reforger', [], ['SRCDS_APPID' => '1874900']) === null, 'other games are never Minecraft');

// The pack a person types.
check(ServerSoftware::packId('modrinth', 'https://modrinth.com/modpack/fabulously-optimized') === 'fabulously-optimized', 'a Modrinth link gives the slug');
check(ServerSoftware::packId('modrinth', ' 1KVo5zza ') === '1KVo5zza', 'a Modrinth id is kept');
check(ServerSoftware::packId('ftb', 'https://www.feed-the-beast.com/modpacks/135-ftb-evolution-2') === '135', 'an FTB link gives the id');
check(ServerSoftware::packId('ftb', '135') === '135' && ServerSoftware::packId('curseforge', '925200') === '925200', 'FTB and CurseForge take a number');
check(ServerSoftware::packId('curseforge', 'all-the-mods-10') === null, 'CurseForge needs the number: its slug is not its id');
check(ServerSoftware::packId('modrinth', '../etc/passwd') === null && ServerSoftware::packId('modrinth', '') === null, 'nothing else goes into a request');

// Versions, Java and images.
check(ServerSoftware::validVersion('1.21.4') && ServerSoftware::validVersion('1.8') && ! ServerSoftware::validVersion('latest') && ! ServerSoftware::validVersion('1.21;rm'), 'only release numbers');
check(ServerSoftware::java('1.21.4', 'plugins') === 21 && ServerSoftware::java('1.20.4', 'mods') === 17 && ServerSoftware::java('1.12.2', 'vanilla') === 8, 'Java per release');
$images = ['Java 8' => 'ghcr.io/parkervcp/yolks:java_8', 'Java 17' => 'ghcr.io/parkervcp/yolks:java_17', 'Java 21' => 'ghcr.io/parkervcp/yolks:java_21'];
check(ServerSoftware::image($images, 21) === 'ghcr.io/parkervcp/yolks:java_21', 'the image for Java 21');
check(ServerSoftware::image($images, 11) === 'ghcr.io/parkervcp/yolks:java_8' && ServerSoftware::image($images, null) === 'ghcr.io/parkervcp/yolks:java_8', 'the first image when none fits');
check(ServerSoftware::image(['Temurin 25' => 'example/jre-25'], 25) === 'example/jre-25' && ServerSoftware::image([], 21) === '', 'jre tags; no image is empty');

// The server name typed to confirm (SM-B25).
check(ConfirmName::matches('Survival World ', 'survival  world') && ! ConfirmName::matches('Survival', '') && ! ConfirmName::matches('Survival', 'Creative'), 'the name as people see it');

if ($failures !== []) {
    echo 'FAIL server-software: '.implode('; ', $failures).PHP_EOL;
    exit(1);
}
echo 'PASS server-software'.PHP_EOL;
