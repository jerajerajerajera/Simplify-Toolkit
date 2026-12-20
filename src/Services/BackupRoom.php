<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Models\Server;

/**
 * Whether a server can make one more backup, and why not (TK-B29). A server moved from Pterodactyl often has a backup
 * limit of 0: backups are off there, which is not the same as "full", and only an administrator can change it.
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

    /** Whether the person may raise a server's backup limit: an administrator of the panel. */
    public static function canAllow(): bool
    {
        return (bool) user()?->isRootAdmin();
    }

    /**
     * Why no backup can be made, for a message: with what to do when the person cannot raise the limit (an
     * administrator gets a button instead). Empty when there is room.
     */
    public static function message(Server $server): string
    {
        $state = self::state($server);
        if ($state === 'ok') {
            return '';
        }
        $text = __("simplify-toolkit::backup.$state.message", ['used' => self::used($server), 'limit' => (int) $server->backup_limit]);

        return self::canAllow() ? $text : $text.' '.__("simplify-toolkit::backup.$state.other");
    }

    /** Raises the limit so one more backup fits; nothing when it fits already. Only for those who canAllow(). */
    public static function allowOne(Server $server): void
    {
        abort_unless(self::canAllow(), 403);
        $used = self::used($server);
        if ((int) $server->backup_limit <= $used) {
            $server->forceFill(['backup_limit' => $used + 1])->save();
        }
    }
}
