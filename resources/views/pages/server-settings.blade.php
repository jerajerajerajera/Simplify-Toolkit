<x-filament-panels::page>
    @once
        <style>@include('simplify-toolkit::assets.pages-css')</style>
    @endonce
    {{-- data-simplify-unsaved: Simplify shows "Changes made" with Discard and Save, and asks before leaving (ADDONS.md, "Unsaved changes"). --}}
    {{-- Five parts (General, Game, Software, Resources, Advanced), one shown at a time; the list beside them switches.
         An address with #part-… or #settings-… opens that part, and a field with an error opens its part. --}}
    <form wire:submit="save" data-simplify-unsaved="data" class="tk-settings" data-part="{{ $this->parts()[0]['id'] ?? 'general' }}" x-bind:data-part="part" x-data="{
        part: @js($this->parts()[0]['id'] ?? 'general'),
        init() {
            const hash = () => {
                if (location.hash.startsWith('#part-')) this.show(location.hash.slice(6));
                else if (location.hash.startsWith('#settings-')) this.$nextTick(() => this.go(location.hash.slice(1)));
            };
            hash();
            window.addEventListener('hashchange', hash);
            // After Save: a field with an error in another part opens that part (the error is never out of sight).
            Livewire.hook('commit', ({ component, succeed }) => {
                if (component.id === $wire.$id) succeed(() => this.$nextTick(() => this.toError()));
            });
        },
        show(part) {
            if (!document.querySelector(`.tk-settings-body [data-tk-part='${CSS.escape(part)}']`)) return;
            this.part = part;
            history.replaceState(null, '', `#part-${part}`);
            document.querySelector('.tk-settings')?.scrollIntoView({ block: 'nearest' });
        },
        go(id) {
            // TK-B27: by data-tk-section, because Filament's own id wins over ours on a section.
            const section = document.querySelector(`.tk-settings [data-tk-section='${CSS.escape(id)}']`);
            if (!section) return;
            this.part = section.dataset.tkPart || this.part;
            this.$nextTick(() => section.scrollIntoView({ block: 'start' }));
        },
        toError() {
            const errors = [...document.querySelectorAll('.tk-settings-body [data-validation-error]')];
            const parts = errors.map((error) => error.closest('[data-tk-part]')?.dataset.tkPart).filter(Boolean);
            if (parts.length && !parts.includes(this.part)) this.part = parts[0];
        },
    }">
        {{ $this->form }}
    </form>
    {{-- Without Simplify: the same "Changes made" bar and the question before leaving (P-38, TK-B-unsaved). --}}
    @include('simplify-toolkit::partials.unsaved', ['watch' => 'data', 'save' => 'save'])
</x-filament-panels::page>
