<x-filament-panels::page>
    @once
        <style>@include('simplify-toolkit::assets.pages-css')</style>
    @endonce
    {{-- data-simplify-unsaved: Simplify shows "Changes made" with Discard and Save, and asks before leaving (ADDONS.md, "Unsaved changes"). --}}
    {{-- The list of sections follows the scrolling and jumps to a section; an address with #settings-… opens there. --}}
    <form wire:submit="save" data-simplify-unsaved="data" class="tk-settings" x-data="{
        open: 'settings-server',
        init() {
            const watch = new IntersectionObserver((seen) => {
                const first = seen.filter((entry) => entry.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];
                if (first) this.open = first.target.dataset.tkSection;
            }, { rootMargin: '0px 0px -60% 0px' });
            this.$root.querySelectorAll('.tk-settings-body [data-tk-section]').forEach((section) => watch.observe(section));
            const hash = () => location.hash.startsWith('#settings-') && this.$nextTick(() => this.go(location.hash.slice(1)));
            hash();
            window.addEventListener('hashchange', hash);
        },
        go(id) {
            this.open = id;
            // TK-B27: by data-tk-section, because Filament's own id wins over ours on a section, and in the whole page,
            // because $root here is the nearest x-data: a Filament section around the list, not this form.
            document.querySelector(`.tk-settings [data-tk-section='${CSS.escape(id)}']`)?.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        },
    }">
        {{ $this->form }}
    </form>
    {{-- Without Simplify: the same "Changes made" bar and the question before leaving (P-38, TK-B-unsaved). --}}
    @include('simplify-toolkit::partials.unsaved', ['watch' => 'data', 'save' => 'save'])
</x-filament-panels::page>
