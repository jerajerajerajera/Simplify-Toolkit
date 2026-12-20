{{-- Step 2 of Change software: other software needs a successful backup from the last 30 minutes. Shows the one there,
     the one being made, or the button to make one; without room for one, why (TK-B29). --}}
@php
    $room = \Simplify\Toolkit\Services\BackupRoom::state($server);
@endphp
@if ($state === 'ok')
    <div class="tk-backup-ok" data-backup-needed="ok">
        <x-filament::icon icon="tabler-circle-check" class="tk-backup-needed-icon" />
        <span>{{ __('simplify-toolkit::software.backup.ok') }}</span>
    </div>
@elseif ($state === 'running')
    <div class="tk-backup-needed" data-backup-needed="running" wire:poll.5s>
        <x-filament::icon icon="tabler-loader-2" class="tk-backup-needed-icon" />
        <span>{{ __('simplify-toolkit::software.backup.running') }}</span>
    </div>
@else
    {{-- Backups full or off: Create backup makes the one extra above the limit, and says so (TK-B29). --}}
    <div class="tk-backup-needed" data-backup-needed="none" @if ($room !== 'ok') data-backup-room="{{ \Simplify\Toolkit\Services\BackupRoom::canMake($server) ? 'extra' : 'over' }}" @endif>
        <x-filament::icon icon="tabler-database-exclamation" class="tk-backup-needed-icon" />
        <span>{{ $room === 'ok' ? __('simplify-toolkit::software.blocked.backup') : \Simplify\Toolkit\Services\BackupRoom::message($server, 'software') }}</span>
        @if ($room === 'ok' || \Simplify\Toolkit\Services\BackupRoom::canMake($server))
        <x-filament::button color="gray" icon="tabler-database-plus" wire:click="{{ $action->getLivewireClickHandler() }}" wire:loading.attr="disabled" :disabled="$action->isDisabled()">
            {{ __('simplify-toolkit::software.backup.create') }}
        </x-filament::button>
        @endif
    </div>
@endif
