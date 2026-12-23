{{-- Update pack (Server software on a modpack server): the pack, the newest version and one button; while it runs,
     the steps. The button opens the Filament action (updatePack), so the confirmation is Filament's own modal. --}}
@php
    $t = fn (string $key, array $replace = []) => __('simplify-toolkit::modpack.'.$key, $replace);
    $newer = $pack !== null && \Simplify\Toolkit\Services\PackUpdate::newer($pack);
    $newestLabel = $pack !== null && $pack['newest'] !== null ? ($pack['versions'][$pack['newest']] ?? $pack['newest']) : null;
    $server = \Filament\Facades\Filament::getTenant();
    $reminds = ! $newer || ! $server instanceof \App\Models\Server || \Simplify\Toolkit\Services\PackUpdate::reminds($server);
    $stages = ['stopping', 'backup', 'installing', 'starting'];
    $stage = $progress['stage'] ?? null;
    $recent = $progress !== null && time() - (int) ($progress['since'] ?? 0) < 900;
    // TK-B29: backups full or off: the update makes one extra backup above the limit, and says so.
    $room = $server instanceof \App\Models\Server && ! $running ? \Simplify\Toolkit\Services\BackupRoom::state($server) : 'ok';
    $extra = $room === 'ok' || \Simplify\Toolkit\Services\BackupRoom::canMake($server);
@endphp
<div class="tk-pack-root" @if ($running) wire:poll.5s @endif>
    <section class="tk-pack" data-pack-update aria-label="{{ $pack['title'] ?? '' }}">
        <span class="tk-pack-icon" aria-hidden="true"><x-filament::icon icon="tabler-packages" /></span>
        <div class="tk-pack-text">
            <strong>{{ $pack['title'] ?? '' }}</strong>
            @if ($running)
                <span>{{ $t('running', ['version' => $progress['label']]) }}</span>
            @elseif ($newer)
                <span>{{ $t('installed', ['version' => $pack['installed_label']]) }} · <b class="tk-pack-new">{{ $t('newer', ['version' => $newestLabel]) }}</b></span>
            @elseif ($pack['installed_label'] ?? null)
                <span>{{ $t('installed', ['version' => $pack['installed_label']]) }} · {{ $t('up_to_date') }}</span>
            @endif
        </div>
        @unless ($running)
            @if ($newer)
                <x-filament::button color="gray" :icon="$reminds ? 'tabler-bell-off' : 'tabler-bell'" wire:click="remind({{ $reminds ? 'false' : 'true' }})" wire:loading.attr="disabled">{{ $t($reminds ? 'remind_off' : 'remind_on') }}</x-filament::button>
            @endif
            <x-filament::button :color="$newer && $reminds ? 'primary' : 'gray'" icon="tabler-refresh" wire:click="{{ $action->getLivewireClickHandler() }}" wire:loading.attr="disabled" :disabled="$action->isDisabled() || ! $extra">
                @if ($room !== 'ok')
                    {{ $newer ? __('simplify-toolkit::backup.backup_update_to', ['version' => $newestLabel]) : __('simplify-toolkit::backup.backup_update') }}
                @else
                    {{ $newer ? $t('update_to', ['version' => $newestLabel]) : $t('update_pack') }}
                @endif
            </x-filament::button>
        @endunless
    </section>
    @if ($running)
        <ol class="tk-pack-steps" aria-live="polite">
            @foreach ($stages as $index => $name)
                @php
                    $at = array_search($stage, $stages, true);
                    $state = $at === false ? 'done' : ($index < $at ? 'done' : ($index === $at ? 'now' : 'next'));
                @endphp
                @continue($name === 'starting' && ! ($progress['restart'] ?? true))
                <li data-state="{{ $state }}">
                    <x-filament::icon :icon="$state === 'done' ? 'tabler-circle-check' : ($state === 'now' ? 'tabler-loader-2' : 'tabler-circle')" />
                    <span>{{ $t('step_'.$name, ['version' => $progress['label']]) }}</span>
                </li>
            @endforeach
        </ol>
        <p class="tk-pack-help">{{ $t('leave') }}</p>
    @elseif ($stage === 'done' && $recent)
        <p class="tk-pack-help tk-pack-ok" role="status">{{ $t('done', ['pack' => $progress['title'], 'version' => $progress['label']]) }}</p>
    @elseif ($stage === 'failed' && $recent)
        <p class="tk-pack-help tk-pack-failed" role="status">{{ $t('failed.'.($progress['reason'] ?? 'error'), ['pack' => $progress['title']]) }}</p>
    @else
        <p class="tk-pack-help">{{ $t('help') }}</p>
    @endif
    @if (! $running && ! $reminds)
        <p class="tk-pack-help" role="status">{{ $t('reminders_off') }}</p>
    @endif
    @if ($room !== 'ok')
        @include('simplify-toolkit::components.backup-room', ['server' => $server, 'for' => 'update'])
    @endif
</div>
