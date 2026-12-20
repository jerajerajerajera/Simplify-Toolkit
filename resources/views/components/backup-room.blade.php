{{-- No room for a backup (TK-B29): why (backups off, or full), and for an administrator the button that allows one more.
     $server, $click (the button's wire:click) and $make (the button makes the backup too). --}}
@php
    $room = \Simplify\Toolkit\Services\BackupRoom::state($server);
    $admin = \Simplify\Toolkit\Services\BackupRoom::canAllow();
    $label = 'simplify-toolkit::backup.'.($room === 'off' ? 'allow' : 'allow_more').($make ? '_make' : '');
@endphp
@if ($room !== 'ok')
    <div class="tk-backup-needed" data-backup-room="{{ $room }}">
        <x-filament::icon icon="tabler-database-off" class="tk-backup-needed-icon" />
        <span>{{ \Simplify\Toolkit\Services\BackupRoom::message($server) }}</span>
        @if ($admin)
            <x-filament::button color="gray" icon="tabler-database-plus" wire:click="{{ $click }}" wire:loading.attr="disabled">
                {{ __($label) }}
            </x-filament::button>
        @endif
    </div>
@endif
