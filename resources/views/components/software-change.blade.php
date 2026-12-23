{{-- Server software: what "Change software" is for and the button that opens its three steps. The steps are a form of
     their own (ServerSettings::softwareForm), which ends with its own button instead of the page's Save (V71). --}}
<div x-data="{ changing: false }">
    <div class="tk-software-change" x-show="! changing">
        <span>
            <strong>{{ __('simplify-toolkit::software.change') }}</strong>
            <span>{{ __('simplify-toolkit::software.change_help') }}</span>
        </span>
        <x-filament::button color="gray" icon="tabler-replace" x-on:click="changing = true" data-software-change>
            {{ __('simplify-toolkit::software.change') }}
        </x-filament::button>
    </div>
    {{-- Enter in one of its fields must not submit the settings around it. --}}
    <div x-show="changing" x-cloak x-on:keydown.enter="$event.target.matches('input') && $event.preventDefault()">
        {{ $steps() }}
    </div>
</div>
