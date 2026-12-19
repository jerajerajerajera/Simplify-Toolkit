{{-- Other software needs a successful backup from the last 30 minutes: the button to make one, right next to it. --}}
<div class="tk-backup-needed" data-backup-needed @if ($running) wire:poll.5s @endif>
    <x-filament::icon icon="tabler-database-exclamation" class="tk-backup-needed-icon" />
    <span>{{ $running ? __('simplify-toolkit::software.backup.running') : __('simplify-toolkit::software.blocked.backup') }}</span>
    @unless ($running)
        <x-filament::button color="gray" icon="tabler-database-plus" wire:click="{{ $action->getLivewireClickHandler() }}" wire:loading.attr="disabled" :disabled="$action->isDisabled()">
            {{ __('simplify-toolkit::software.backup.create') }}
        </x-filament::button>
    @endunless
</div>
