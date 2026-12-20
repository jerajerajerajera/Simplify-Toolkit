{{-- The backup is the one extra above the server's limit (backups full or off), or none can be made (TK-B29).
     $server and $for (update or software). --}}
@php
    $room = \Simplify\Toolkit\Services\BackupRoom::state($server);
    $extra = \Simplify\Toolkit\Services\BackupRoom::canMake($server);
@endphp
@if ($room !== 'ok')
    <div class="tk-backup-needed" data-backup-room="{{ $extra ? 'extra' : 'over' }}">
        <x-filament::icon :icon="$extra ? 'tabler-database-plus' : 'tabler-database-off'" class="tk-backup-needed-icon" />
        <span>{{ \Simplify\Toolkit\Services\BackupRoom::message($server, $for) }}</span>
    </div>
@endif
