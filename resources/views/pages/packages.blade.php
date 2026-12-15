<x-filament-panels::page>
    @once
        <style>@include('simplify-toolkit::assets.pages-css')</style>
    @endonce
    @php
        $mods = $context['kind'] === 'mods';
        $sites = ['modrinth' => 'Modrinth', 'hangar' => 'Hangar', 'spigot' => 'SpigotMC', 'curseforge' => 'CurseForge'];
    @endphp

    @if ($unreachable)
        <p class="tk-note is-danger">{{ __('simplify-toolkit::packages.unreachable') }}
            {{-- Explain's button (Simplify's ADDONS.md, Errors); nothing without Explain. --}}
            @if ($unreachableProblem)
                {{ \Filament\Support\Facades\FilamentView::renderHook('simplify::problem.actions', scopes: ['simplify-problem', 'simplify-problem:'.$unreachableProblem]) }}
            @endif
        </p>
    @endif

    <div class="tk-columns" wire:init="load">
        {{-- With Simplify the first box holds the page's title and subtitle, the filter and restart at its right (ADDONS.md,
             "Page head"); without it Pelican shows the title above and this box searches. --}}
        <x-filament::section :heading="class_exists('Simplify\\Core\\Addons\\Addon') ? $this->getTitle() : __('simplify-toolkit::packages.find')" :description="$this->subtitle()">
            @if (! $loaded)
                {{-- The boxes stand at once; these rows hold the place of the results until load() is back. --}}
                <ul class="tk-list tk-skeleton" aria-busy="true">
                    @for ($row = 0; $row < 6; $row++)
                        <li class="tk-row"><span class="tk-thumb"></span><div class="tk-body"><span class="tk-line is-title"></span><span class="tk-line"></span><span class="tk-line is-short"></span></div></li>
                    @endfor
                </ul>
            @elseif (! $this->ready())
                <div class="tk-stack">
                    <p class="tk-note">{{ __('simplify-toolkit::packages.unknown_software') }}</p>
                    @if ($this->chooseAction->isVisible())
                        {{ $this->chooseAction }}
                    @endif
                </div>
            @else
                <div class="tk-search">
                    <x-filament::input.wrapper prefix-icon="tabler-search">
                        <x-filament::input type="search" wire:model.live.debounce.400ms="query" :placeholder="__('simplify-toolkit::packages.search_placeholder')" />
                    </x-filament::input.wrapper>
                    @php $choices = $this->sites(); @endphp
                    @if (count($choices) > 1)
                        <div class="tk-sites" role="group" aria-label="{{ __('simplify-toolkit::packages.site') }}">
                            @foreach (['' => __('simplify-toolkit::packages.all_sites'), ...$choices] as $id => $label)
                                <button type="button" class="tk-site" aria-pressed="{{ $site === $id ? 'true' : 'false' }}" wire:click="$set('site', @js($id))">{{ $label }}</button>
                            @endforeach
                        </div>
                    @endif
                    @if ($offline)
                        <p class="tk-note is-warn">{{ __('simplify-toolkit::packages.offline', ['sites' => implode(', ', $offline)]) }}</p>
                    @endif
                </div>

                @if (trim($query) === '' && $results)
                    <p class="tk-note">{{ __('simplify-toolkit::packages.popular_'.($context['kind'] === 'plugins' ? 'plugins' : 'mods'), ['target' => ucfirst($context['loader']).' '.$context['minecraft']]) }}</p>
                @endif
                <ul class="tk-list" wire:loading.class="tk-busy" wire:target="query">
                    @forelse (array_slice($results, 0, $shown) as $card)
                        <li class="tk-row" wire:key="card-{{ $card['key'] }}">
                            @if ($card['icon'])
                                <img src="{{ $card['icon'] }}" alt="" loading="lazy" class="tk-thumb">
                            @else
                                <span class="tk-thumb is-empty"><x-filament::icon icon="tabler-puzzle" /></span>
                            @endif
                            <div class="tk-body">
                                <div class="tk-head">
                                    <a href="{{ $card['page'] }}" target="_blank" rel="noopener" class="tk-title">{{ $card['title'] }}</a>
                                    <x-filament::badge size="sm" color="gray">{{ $card['label'] }}</x-filament::badge>
                                    @unless ($card['fits'])
                                        <x-filament::badge size="sm" color="warning">{{ __('simplify-toolkit::packages.other_version') }}</x-filament::badge>
                                    @endunless
                                </div>
                                <p class="tk-text">{{ $card['description'] }}</p>
                                <p class="tk-meta">
                                    @if ($card['author']){{ $card['author'] }} · @endif{{ __('simplify-toolkit::packages.downloads', ['count' => \Illuminate\Support\Number::abbreviate($card['downloads'])]) }}
                                    @foreach ($card['also'] as $also)
                                        · <a href="{{ $also['page'] }}" target="_blank" rel="noopener">{{ __('simplify-toolkit::packages.also_on', ['site' => $also['label']]) }}</a>
                                    @endforeach
                                </p>
                            </div>
                            <div class="tk-actions">
                                @if ($this->isInstalled($card))
                                    <x-filament::badge color="success" icon="tabler-check">{{ __('simplify-toolkit::packages.is_installed') }}</x-filament::badge>
                                @else
                                    @if ($this->installAction->isVisible())
                                        {{ ($this->installAction)(['key' => $card['key'], 'fits' => $card['fits']]) }}
                                    @endif
                                @endif
                            </div>
                        </li>
                    @empty
                        @if ($searched)
                            <li class="tk-empty">{{ __('simplify-toolkit::packages.nothing_found') }}</li>
                        @endif
                    @endforelse
                </ul>
                @if (count($results) > $shown)
                    <div class="tk-more">
                        <x-filament::button color="gray" size="sm" wire:click="showMore">{{ __('simplify-toolkit::packages.show_more') }}</x-filament::button>
                    </div>
                @endif
            @endif
        </x-filament::section>

        <div class="tk-side">
            <div @if ($watching) wire:poll.15s="checkStart" @endif>
                <x-filament::section :heading="__('simplify-toolkit::packages.'.($mods ? 'installed_mods' : 'installed_plugins'))" :description="__('simplify-toolkit::packages.restart_help')">
                    {{-- Update all, or Update selected while a row is ticked, in the card's head (P-8). Filament draws a hidden
                         action as a grey button that does nothing (Pelican 1.0.0), so each is only drawn when it shows (TK-B26). --}}
                    @if ($loaded)
                        <x-slot name="afterHeader">
                            @if ($this->updateSelectedAction->isVisible())
                                {{ ($this->updateSelectedAction)->size('sm') }}
                            @endif
                            @if ($this->updateAllAction->isVisible())
                                {{ ($this->updateAllAction)->size('sm') }}
                            @endif
                        </x-slot>
                    @endif
                    @if (! $loaded)
                        <ul class="tk-list tk-skeleton" aria-busy="true">
                            @for ($row = 0; $row < 4; $row++)
                                <li class="tk-row is-compact"><div class="tk-body"><span class="tk-line is-title"></span><span class="tk-line is-short"></span></div></li>
                            @endfor
                        </ul>
                    @else
                    @php
                        // A modpack's own mods fold into one row; mods added here and mods switched off stay visible.
                        $folded = $modpack !== null && ! $showPack;
                        $own = array_values(array_filter($installed, fn (array $item) => $item['source'] !== ''));
                        $packCount = count($installed) - count($own);
                        $rows = $folded ? array_values(array_filter($installed, fn (array $item) => $item['source'] !== '' || $item['off_reason'] !== '')) : $installed;
                        // Plain buttons with the same look as Filament's icon buttons: a Filament action per row made a
                        // modpack's list slow to render and every tooltip slow to start. Clicking still mounts the action.
                        $icons = [];
                        foreach (['tabler-refresh', 'tabler-player-pause', 'tabler-player-play', 'tabler-trash', 'tabler-chevron-down', 'tabler-chevron-up', 'tabler-packages'] as $name) {
                            $icons[$name] = svg($name, 'fi-icon')->toHtml();
                        }
                    @endphp
                    <ul class="tk-list">
                        @if ($modpack !== null)
                            <li class="tk-row is-compact is-pack" wire:key="modpack">
                                @if ($modpack['icon'])
                                    <img src="{{ $modpack['icon'] }}" alt="" loading="lazy" class="tk-thumb">
                                @else
                                    <span class="tk-thumb is-empty">{!! $icons['tabler-packages'] !!}</span>
                                @endif
                                <div class="tk-body">
                                    @php $packName = $modpack['name'] ?: __('simplify-toolkit::packages.modpack'); @endphp
                                    @if ($modpack['url'])
                                        <a href="{{ $modpack['url'] }}" target="_blank" rel="noopener" class="tk-title" style="display: block">{{ $packName }}</a>
                                    @else
                                        <p class="tk-title">{{ $packName }}</p>
                                    @endif
                                    <p class="tk-meta is-one-line">
                                        {{ __('simplify-toolkit::packages.installed_modpack') }}
                                        @if ($modpack['version']) · {{ $modpack['version'] }} @endif
                                        · {{ trans_choice('simplify-toolkit::packages.pack_mods', $packCount, ['count' => $packCount]) }}
                                    </p>
                                </div>
                                @if ($packCount > 0)
                                    @php $packLabel = __('simplify-toolkit::packages.'.($showPack ? 'hide_pack_mods' : 'show_pack_mods')); @endphp
                                    <div class="tk-actions">
                                        <button type="button" class="tk-icon-btn" title="{{ $packLabel }}" aria-label="{{ $packLabel }}" aria-expanded="{{ $showPack ? 'true' : 'false' }}" wire:click="$toggle('showPack')">
                                            {!! $icons[$showPack ? 'tabler-chevron-up' : 'tabler-chevron-down'] !!}
                                        </button>
                                    </div>
                                @endif
                            </li>
                        @endif
                        @forelse ($rows as $item)
                            <li @class(['tk-row is-compact', 'is-off' => ! $item['enabled']]) wire:key="file-{{ $item['file'] }}">
                                @if ($canUpdate && $item['key'] !== '')
                                    <input type="checkbox" class="fi-checkbox-input tk-tick" value="{{ $item['file'] }}" wire:model.live="chosen"
                                        aria-label="{{ __('simplify-toolkit::packages.select', ['name' => $item['title']]) }}">
                                @elseif ($canUpdate)
                                    <span class="tk-tick" aria-hidden="true"></span>
                                @endif
                                <div class="tk-body">
                                    @if ($item['page'])
                                        <a href="{{ $item['page'] }}" target="_blank" rel="noopener" class="tk-title" style="display: block">{{ $item['title'] }}</a>
                                    @else
                                        <p class="tk-title">{{ $item['title'] }}</p>
                                    @endif
                                    <p class="tk-meta is-one-line">
                                        {{ $item['version'] ?: $item['file'] }}
                                        · {{ $item['source'] ? ($sites[$item['source']] ?? $item['source']) : __('simplify-toolkit::packages.'.($modpack !== null ? 'from_pack' : 'by_hand')) }}
                                        @unless ($item['enabled'])
                                            · {{ __('simplify-toolkit::packages.off') }}
                                        @endunless
                                        @if ($item['watched'])
                                            · {{ __('simplify-toolkit::packages.watched') }}
                                        @endif
                                    </p>
                                    @if ($item['off_reason'])
                                        <p class="tk-warn">{{ __('simplify-toolkit::packages.off_after_start') }}: {{ $item['off_reason'] }}</p>
                                        @if ($item['package_id'] ?? null)
                                            {{-- Simplify Explain's question button for this error; nothing without Explain. --}}
                                            @php $problemId = \Simplify\Toolkit\Services\ToolkitProblems::pluginOffId((int) $item['package_id']); @endphp
                                            {{ \Filament\Support\Facades\FilamentView::renderHook('simplify::problem.actions', scopes: ['simplify-problem', 'simplify-problem:'.$problemId]) }}
                                        @endif
                                    @endif
                                </div>
                                <div class="tk-actions">
                                    @if ($item['off_reason'])
                                        {{ ($this->offLogAction)(['file' => $item['file']]) }}
                                    @endif
                                    @if ($canUpdate && $item['key'] !== '')
                                        <button type="button" class="tk-icon-btn" title="{{ __('simplify-toolkit::packages.update') }}" aria-label="{{ __('simplify-toolkit::packages.update') }}"
                                            wire:click="mountAction('update', {{ \Illuminate\Support\Js::from(['file' => $item['file'], 'title' => $item['title']]) }})">
                                            {!! $icons['tabler-refresh'] !!}
                                        </button>
                                    @endif
                                    @if ($canToggle)
                                        @php $toggleLabel = __('simplify-toolkit::packages.'.($item['enabled'] ? 'switch_off' : 'switch_on')); @endphp
                                        <button type="button" class="tk-icon-btn" title="{{ $toggleLabel }}" aria-label="{{ $toggleLabel }}"
                                            wire:click="mountAction('toggle', {{ \Illuminate\Support\Js::from(['file' => $item['file'], 'enabled' => $item['enabled']]) }})">
                                            {!! $icons[$item['enabled'] ? 'tabler-player-pause' : 'tabler-player-play'] !!}
                                        </button>
                                    @endif
                                    @if ($canRemove)
                                        <button type="button" class="tk-icon-btn is-danger" title="{{ __('simplify-toolkit::packages.remove') }}" aria-label="{{ __('simplify-toolkit::packages.remove') }}"
                                            wire:click="mountAction('remove', {{ \Illuminate\Support\Js::from(['file' => $item['file']]) }})">
                                            {!! $icons['tabler-trash'] !!}
                                        </button>
                                    @endif
                                </div>
                            </li>
                        @empty
                            @if ($modpack === null)
                                <li class="tk-empty">{{ __('simplify-toolkit::packages.'.($mods ? 'no_mods' : 'no_plugins')) }}</li>
                            @endif
                        @endforelse
                    </ul>
                    @endif
                </x-filament::section>
            </div>

            <x-filament::section :heading="__('simplify-toolkit::settings.own_key')" :description="__('simplify-toolkit::settings.'.(\Simplify\Toolkit\Services\Keys::has(\Simplify\Toolkit\Services\Keys::CURSEFORGE, user()) ? 'own_key_saved' : 'own_key_help'))">
                {{-- The button sits in the card's head, like the buttons of Simplify's own cards. --}}
                <x-slot name="afterHeader">
                    {{ ($this->ownKeyAction)->size('sm') }}
                </x-slot>
            </x-filament::section>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
