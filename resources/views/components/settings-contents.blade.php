{{-- The parts of the Settings page: a list beside them on a wide screen, a row of chips above them on a phone. One part
     is shown at a time; an item switches to its part. --}}
<nav class="tk-settings-contents" aria-label="{{ __('simplify-toolkit::toolkit.settings_page.sections') }}">
    @foreach ($parts as $item)
        <a href="#part-{{ $item['id'] }}" data-tk-part-link="{{ $item['id'] }}" x-on:click.prevent="show(@js($item['id']))"
           x-bind:class="{ 'is-open': part === @js($item['id']) }" x-bind:aria-current="part === @js($item['id']) ? 'true' : null">
            <x-filament::icon :icon="$item['icon']" class="tk-settings-icon" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
