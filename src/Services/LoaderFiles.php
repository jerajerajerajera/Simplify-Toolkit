<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Services;

use App\Models\Server;
use App\Repositories\Daemon\DaemonFileRepository;
use Closure;
use Throwable;

/**
 * The mod loader's start files of a Forge or NeoForge pack. The FTB egg's install script links unix_args.txt from
 * libraries/net/neoforged/neoforge/<version>/, but leaves the old version there when a pack is updated: with two
 * versions the link fails without an error, the install still ends as finished, and the server cannot start
 * ("Unable to access jarfile start-server.jar"). So before a pack is installed again, the old loader goes; the
 * installer puts the new one back. After the installation, startFileMissing() says whether the start file is there.
 */
final class LoaderFiles
{
    /** What goes before a pack is installed again: the loader's libraries and the link to them. */
    public const OLD = ['unix_args.txt', 'libraries/net/neoforged/neoforge', 'libraries/net/minecraftforge/forge'];

    /** @var Closure|null tests only: (Server, string action, list<string> files): list<string> instead of Wings */
    public static ?Closure $files = null;

    /** Removes the old loader files; nothing when Wings cannot be reached (the install then finds them as before). */
    public static function clear(Server $server): void
    {
        try {
            if (self::$files !== null) {
                (self::$files)($server, 'delete', self::OLD);

                return;
            }
            app(DaemonFileRepository::class)->setServer($server)->deleteFiles('/', self::OLD);
        } catch (Throwable $error) {
            report($error);
        }
    }

    /**
     * Whether a server that starts from unix_args.txt or start-server.jar has neither. False when its command uses
     * other files, or when Wings cannot be asked.
     */
    public static function startFileMissing(Server $server): bool
    {
        $command = (string) $server->startup;
        if (! str_contains($command, 'unix_args.txt') && ! str_contains($command, 'start-server.jar')) {
            return false;
        }
        try {
            $names = self::$files !== null
                ? (array) (self::$files)($server, 'list', [])
                : array_map(fn ($file) => (string) ($file['name'] ?? ''), app(DaemonFileRepository::class)->setServer($server)->getDirectory('/'));
        } catch (Throwable $error) {
            report($error);

            return false;
        }

        return ! in_array('unix_args.txt', $names, true) && ! in_array('start-server.jar', $names, true);
    }
}
