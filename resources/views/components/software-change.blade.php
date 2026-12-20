{{-- Server software, closed: what "Change software" is for and the button that opens its three steps. --}}
<div class="tk-software-change" x-show="! changing">
    <span>
        <strong>{{ __('simplify-toolkit::software.change') }}</strong>
        <span>{{ __('simplify-toolkit::software.change_help') }}</span>
    </span>
    <x-filament::button color="gray" icon="tabler-replace" x-on:click="changing = true" data-software-change>
        {{ __('simplify-toolkit::software.change') }}
    </x-filament::button>
</div>
