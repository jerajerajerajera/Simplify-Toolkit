<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Exceptions\Service\Backup\TooManyBackupsException;
use App\Models\Backup;
use App\Models\Server;
use App\Services\Backups\InitiateBackupService;

/**
 * Room for the backup that Update pack and Change software need (TK-B29). A server whose backups are full, or off (a
 * backup limit of 0, often on a server moved from Pterodactyl), still gets that one backup: one extra, above its
 * limit. The limit itself never changes, and never more than one backup above it.
 */
final class BackupRoom
{
    /** ok (room for one more), off (the backup limit is 0) or full (the limit is reached). */
    public static function state(Server $server): string
    {
        $limit = (int) $server->backup_limit;
        if ($limit <= 0) {
            return 'off';
        }

        return self::used($server) < $limit ? 'ok' : 'full';
    }

    /** The backups that count against the limit: the ones that worked and the ones being made, as Pelican counts. */
    public static function used(Server $server): int
    {
        return $server->backups()->where(fn ($query) => $query->whereNull('completed_at')->orWhere('is_successful', true))->count();
    }

    /** Whether the backup can be made: within the limit, or as the one extra above it. */
    public static function canMake(Server $server): bool
    {
        return self::used($server) <= max(0, (int) $server->backup_limit);
    }

    /**
     * Makes the backup, as the one extra when the limit is reached. Pelican checks the limit on the model it gets, so
     * only that copy has one more for this call; the server's own limit stays as it is.
     *
     * @throws TooManyBackupsException when the server has its extra backup already
     */
    public static function make(Server $server, string $name): Backup
    {
        if (! self::canMake($server)) {
            throw new TooManyBackupsException((int) $server->backup_limit);
        }
        $copy = clone $server;
        $copy->backup_limit = max((int) $server->backup_limit, self::used($server) + 1);

        return app(InitiateBackupService::class)->handle($copy, $name);
    }

    /**
     * Why the backup is an extra one, or why none can be made; empty when there is room. $for is update (Update pack)
     * or software (Change software).
     */
    public static function message(Server $server, string $for = 'update'): string
    {
        $state = self::state($server);
        if ($state === 'ok') {
            return '';
        }
        $replace = ['used' => self::used($server), 'limit' => (int) $server->backup_limit];
        if (! self::canMake($server)) {
            return __('simplify-toolkit::backup.over', $replace);
        }

        return __("simplify-toolkit::backup.$state", $replace).' '.__("simplify-toolkit::backup.extra_$for", $replace);
    }
}
