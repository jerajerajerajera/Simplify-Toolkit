<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * What was chosen for one server: the mod loader and Minecraft version, when its egg does not say, and whether a new
 * version of its modpack is shown on the card and in the menu.
 *
 * @property int $server_id
 * @property string $loader
 * @property string $minecraft
 * @property bool $pack_reminders
 */
final class ServerChoice extends Model
{
    protected $table = 'simplify_toolkit_servers';

    protected $guarded = ['id'];

    protected $casts = ['pack_reminders' => 'boolean'];
}
