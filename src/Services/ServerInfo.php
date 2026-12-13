<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Models\Server;
use Throwable;

/**
 * What Simplify 1.1 and later show on a server's card and page (Addon::serverInfo). For Minecraft: players, MOTD,
 * version and icon from the status ping, with the modpack's icon when the server sends none. For another game:
 * players and version from the count that fits its egg (GameStatus, GameKind).
 */
final class ServerInfo
{
    /** @return array{players?: int, max_players?: int, motd?: string, version?: string, icon?: string} */
    public static function for(Server $server): array
    {
        try {
            // The count the admin chose for the egg, or Player Counter's (Simplify › Toolkit › Player counts).
            $chosen = GameStatus::chosen($server);
            if ($chosen !== null) {
                return self::from($chosen, null);
            }
            if (GameKind::forServer($server) !== GameKind::JAVA) {
                // Bedrock, FiveM, a Steam game or a game with a remote console: GameStatus knows which to ask.
                return self::from(GameStatus::get($server), null);
            }
            $status = StatusPing::get($server);
            $modpack = ($status['favicon'] ?? '') === '' && ServerKind::forServer($server)['minecraft'];

            return self::from($status, $modpack ? (Modpack::of($server)['icon'] ?? null) : null);
        } catch (Throwable $error) {
            report($error);

            return [];
        }
    }

    /**
     * @param  array{players?: int, max_players?: int, version?: string, motd?: string, favicon?: string}  $status
     * @return array{players?: int, max_players?: int, motd?: string, version?: string, icon?: string}
     */
    public static function from(array $status, ?string $modpackIcon): array
    {
        if ($status === []) {
            return [];
        }
        $icon = ($status['favicon'] ?? '') !== '' ? $status['favicon'] : (string) $modpackIcon;

        return array_filter([
            'players' => $status['players'] ?? null,
            'max_players' => $status['max_players'] ?? null,
            'motd' => $status['motd'] ?? '',
            'version' => $status['version'] ?? '',
            'icon' => str_starts_with($icon, 'data:image/png;base64,') || str_starts_with($icon, 'https://') ? $icon : '',
        ], fn ($value) => $value !== null && $value !== '');
    }
}
