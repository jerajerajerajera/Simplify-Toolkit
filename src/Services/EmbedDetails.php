<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Models\Server;
use Throwable;

/**
 * What Simplify Toolkit adds to a server in Simplify Embed's public server list (the event "simplify.embed.server"):
 * for Minecraft software, version and modpack always, and players and MOTD while it runs; for another game its
 * players while it runs (Bedrock, FiveM, Steam games and games with a remote console; see GameKind).
 */
final class EmbedDetails
{
    /** @return array<string, mixed> */
    public static function for(Server $server, bool $running): array
    {
        try {
            if (! ServerKind::forServer($server)['minecraft']) {
                $status = $running ? (GameStatus::chosen($server) ?? GameStatus::get($server)) : [];

                return $status === [] ? [] : ['players' => $status['players'], 'max_players' => $status['max_players'] ?? null];
            }
            $software = Software::of($server);
            $details = array_filter([
                'game' => 'Minecraft',
                'software' => $software['name'],
                'version' => $software['version'],
            ]);
            $pack = Modpack::of($server);
            if ($pack !== null) {
                $details['modpack'] = array_filter($pack);
                if ($pack['icon'] !== '') {
                    $details['icon'] = $pack['icon'];
                }
            }
            // GoMint and Waterdog PE are Bedrock servers with Minecraft's EULA: GameStatus asks them the Bedrock way.
            $status = $running ? (GameStatus::chosen($server) ?? (GameKind::forServer($server) === GameKind::JAVA ? StatusPing::get($server) : GameStatus::get($server))) : [];
            if ($status !== []) {
                $details += ['players' => $status['players'], 'max_players' => $status['max_players'], 'motd' => $status['motd'] ?? ''];
                // The running server knows its version best, also when the egg says "latest".
                if ($status['version'] !== '' && preg_match('/\d+\.\d+(\.\d+)?/', $status['version'], $match) === 1) {
                    $details['version'] = $match[0];
                }
            }

            return $details;
        } catch (Throwable $error) {
            report($error);

            return [];
        }
    }
}
