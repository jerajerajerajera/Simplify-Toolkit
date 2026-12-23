<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * How far Update pack is on a server; one row per server, also for a while after it ended.
 *
 * @property int $server_id
 * @property string $stage
 * @property array<string, mixed> $state
 */
final class PackUpdateState extends Model
{
    protected $table = 'simplify_toolkit_pack_updates';

    protected $guarded = ['id'];

    protected $casts = ['state' => 'array'];
}
