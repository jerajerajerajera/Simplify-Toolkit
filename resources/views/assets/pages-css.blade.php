/* The Plugins/Mods page, and the log lines. Pelican's stylesheet only has the Tailwind classes
   the panel itself uses, so the layout of these views lives here. */
/* One column of at most the page's width: without it a long name or search field makes the column, and the Install
   buttons with it, wider than a phone's screen (TK-B6). */
.sm-columns { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; align-items: start; }
@media (min-width: 1024px) { .sm-columns { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); } }
.sm-list { list-style: none; margin: 0; padding: 0; }
.sm-list > li + li { border-top: 1px solid var(--ps-line, var(--gray-200)); }
.dark .sm-list > li + li { border-color: var(--ps-line, rgb(255 255 255 / .1)); }
.sm-row { display: flex; align-items: flex-start; gap: .75rem; padding: .75rem 0; }
.sm-row.is-compact { align-items: center; padding: .5rem 0; }
.sm-row.is-off .sm-body { opacity: .55; }
.sm-tick { flex: none; width: 1rem; height: 1rem; margin: 0; }
.sm-thumb { width: 2.5rem; height: 2.5rem; flex: none; border-radius: .375rem; object-fit: cover; }
.sm-thumb.is-empty { display: flex; align-items: center; justify-content: center; background: var(--ps-raised, var(--gray-100)); color: var(--ps-muted, var(--gray-400)); }
.dark .sm-thumb.is-empty { background: var(--ps-raised, rgb(255 255 255 / .05)); }
.sm-thumb.is-empty svg { width: 1.25rem; height: 1.25rem; }
.sm-body { min-width: 0; flex: 1 1 auto; }
.sm-head { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem .5rem; }
.sm-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; font-size: .875rem; color: var(--ps-ink, var(--gray-950)); }
.dark .sm-title { color: var(--ps-ink, #fff); }
a.sm-title:hover, .sm-meta a:hover { text-decoration: underline; }
.sm-text { margin-top: .125rem; font-size: .875rem; color: var(--ps-muted, var(--gray-600)); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; }
.dark .sm-text { color: var(--ps-muted, var(--gray-400)); }
.sm-meta { margin-top: .25rem; font-size: .75rem; color: var(--ps-muted, var(--gray-500)); overflow-wrap: anywhere; }
.sm-meta.is-one-line { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sm-warn { margin-top: .125rem; font-size: .75rem; color: var(--ps-warn, var(--warning-600)); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; }
.dark .sm-warn { color: var(--ps-warn, var(--warning-400)); }
.sm-note { font-size: .875rem; color: var(--ps-muted, var(--gray-600)); }
.dark .sm-note { color: var(--ps-muted, var(--gray-400)); }
.sm-note.is-danger { color: var(--ps-danger, var(--danger-600)); }
.sm-note.is-warn { margin-top: .75rem; font-size: .75rem; color: var(--ps-warn, var(--warning-600)); }
.sm-empty { padding: 1.5rem 0; text-align: center; font-size: .875rem; color: var(--ps-muted, var(--gray-500)); }
.sm-actions { display: flex; flex: none; align-items: center; gap: .75rem; }
.sm-stack { display: flex; flex-direction: column; align-items: flex-start; gap: .75rem; }
.sm-more { display: flex; justify-content: center; padding-top: .75rem; }
.sm-search { margin-bottom: 1rem; }
/* The site choice under the search field: small pills, the chosen one in the accent colour. */
.sm-sites { display: flex; flex-wrap: wrap; gap: .375rem; margin-top: .5rem; }
.sm-site { padding: .25rem .625rem; border: 1px solid var(--ps-line, var(--gray-200)); border-radius: 999px; background: transparent; color: var(--ps-muted, var(--gray-600)); font: inherit; font-size: .75rem; cursor: pointer; }
.dark .sm-site { border-color: var(--ps-line, var(--gray-700)); color: var(--ps-muted, var(--gray-400)); }
.sm-site:hover { color: var(--ps-accent, var(--primary-600)); }
.sm-site[aria-pressed="true"] { border-color: transparent; background: color-mix(in srgb, var(--ps-accent, var(--primary-600)) 14%, transparent); color: var(--ps-accent, var(--primary-600)); font-weight: 600; }
.sm-site:focus-visible { outline: 2px solid var(--ps-accent, var(--primary-600)); outline-offset: 1px; }
.sm-busy { opacity: .6; }
/* Placeholder rows while the page loads: the same height as real rows, so nothing jumps when they arrive. */
.sm-skeleton .sm-thumb, .sm-skeleton .sm-line { display: block; border-radius: .375rem; background: var(--ps-raised, var(--gray-100)); animation: sm-pulse 1.4s ease-in-out infinite; }
.dark .sm-skeleton .sm-thumb, .dark .sm-skeleton .sm-line { background: var(--ps-raised, rgb(255 255 255 / .06)); }
.sm-skeleton .sm-line { height: .7rem; margin: .3rem 0; width: 85%; }
.sm-skeleton .sm-line.is-title { height: .85rem; width: 40%; }
.sm-skeleton .sm-line.is-short { width: 55%; }
@keyframes sm-pulse { 50% { opacity: .5; } }
@media (prefers-reduced-motion: reduce) { .sm-skeleton .sm-thumb, .sm-skeleton .sm-line { animation: none; } }
.sm-log { max-height: 24rem; overflow: auto; margin: 0; padding: .75rem; border-radius: .5rem; background: #0b0b0f; color: #e5e7eb; font-size: .75rem; line-height: 1.25rem; white-space: pre-wrap; overflow-wrap: anywhere; }
.sm-buttons { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
.sm-side { display: flex; flex-direction: column; gap: 1.5rem; }
/* Players: a name in a list fills in the player field above the buttons. */
.sm-thumb.is-small { width: 1.75rem; height: 1.75rem; }
/* A player head lies over the user icon; when mc-heads.net cannot be reached the image is removed and the icon stays. */
.sm-thumb.sm-face { position: relative; overflow: hidden; }
.sm-thumb.sm-face img { position: absolute; inset: 0; width: 100%; height: 100%; image-rendering: pixelated; }
/* On a phone a button in a box's head goes under the title at full width, so the title keeps its line. Filament 5
   puts the button straight in the head, Filament 4 next to the title in the head's content; both wrap. */
@media (max-width: 639px) {
    .sm-columns :is(.fi-section-header, .fi-section-header-content):has(> .fi-section-header-after-ctn) { flex-wrap: wrap; }
    .sm-columns .fi-section-header-after-ctn { flex-basis: 100%; }
    .sm-columns .fi-section-header-after-ctn .fi-btn { width: 100%; }
}
.sm-row.is-pick { cursor: pointer; border-radius: .375rem; }
.sm-row.is-pick:hover .sm-title { color: var(--ps-accent, var(--primary-600)); }
.sm-search + .sm-title { display: block; margin-top: .5rem; }
/* Icon buttons in a row look like Simplify's own icon buttons: a quiet bordered square, the icon turns the accent
   colour on hover. Simplify's colours when it is installed, Pelican's otherwise. */
.sm-actions :is(.fi-icon-btn, .sm-icon-btn) { display: inline-grid; place-items: center; width: var(--ps-h, 36px); height: var(--ps-h, 36px); margin: 0; border: 1px solid var(--ps-line, var(--gray-200)); border-radius: var(--ps-radius-sm, 6px); background: var(--ps-surface, #fff); color: var(--ps-ink, var(--gray-950)); transition: background .15s, border-color .15s, color .15s; }
.dark .sm-actions :is(.fi-icon-btn, .sm-icon-btn) { border-color: var(--ps-line, var(--gray-700)); background: var(--ps-surface, var(--gray-900)); color: var(--ps-ink, var(--gray-50)); }
.sm-actions :is(.fi-icon-btn, .sm-icon-btn) .fi-icon { width: 18px; height: 18px; color: inherit; }
.sm-actions :is(.fi-icon-btn, .sm-icon-btn):hover:not(:disabled) { border-color: var(--ps-accent, var(--primary-600)); background: var(--ps-raised, var(--gray-100)); color: var(--ps-accent, var(--primary-600)); }
.dark .sm-actions :is(.fi-icon-btn, .sm-icon-btn):hover:not(:disabled) { border-color: var(--ps-accent, var(--primary-500)); background: var(--ps-raised, var(--gray-800)); color: var(--ps-accent, var(--primary-500)); }
.sm-actions :is(.fi-icon-btn.fi-color-danger, .sm-icon-btn.is-danger):not(:hover) { color: var(--ps-danger, var(--danger-600)); }
.sm-actions .fi-icon-btn.fi-color-warning:not(:hover) { color: var(--ps-warn, var(--warning-700)); }
.sm-actions { gap: .5rem; }
/* The plain icon buttons of the installed list: no browser button look, a pointer, and a focus ring for the keyboard. */
.sm-icon-btn { padding: 0; cursor: pointer; font: inherit; }
.sm-icon-btn:focus-visible { outline: 2px solid var(--ps-accent, var(--primary-600)); outline-offset: 1px; }
.sm-icon-btn .fi-icon { display: block; }
/* In Simplify's server page the page itself never scrolls: on wide screens each column scrolls on its own, under its
   own head, so scrolling the installed list leaves the search results where they are. */
@media (min-width: 1024px) {
    html.ps-fit body:has(.ps-server-top) .fi-page-main:has(.sm-columns) { display: flex; flex-direction: column; overflow: hidden; }
    html.ps-fit body:has(.ps-server-top) .fi-page-main:has(.sm-columns) > .fi-page-content { display: flex; flex: 1; flex-direction: column; min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .fi-main .sm-columns { flex: 1; min-height: 0; height: auto; }
    html.ps-fit body:has(.ps-server-top) .sm-columns > .fi-section,
    html.ps-fit body:has(.ps-server-top) .sm-side > :first-child,
    html.ps-fit body:has(.ps-server-top) .sm-side > :first-child > .fi-section { display: flex; flex-direction: column; min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .sm-side { min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .sm-side > :first-child,
    html.ps-fit body:has(.ps-server-top) .sm-side > :first-child > .fi-section { flex: 1; }
    html.ps-fit body:has(.ps-server-top) .sm-side > :not(:first-child) { flex: none; }
    html.ps-fit body:has(.ps-server-top) :is(.sm-columns > .fi-section, .sm-side > :first-child > .fi-section) > .fi-section-header { flex: none; }
    html.ps-fit body:has(.ps-server-top) :is(.sm-columns > .fi-section, .sm-side > :first-child > .fi-section) > .fi-section-content-ctn { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
    /* A column of lists (Players) shares its height evenly, and each list scrolls inside its own box. */
    html.ps-fit body:has(.ps-server-top) .sm-side.is-lists > .fi-section { display: flex; flex: 1 1 0; flex-direction: column; min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .sm-side.is-lists > .fi-section > .fi-section-header { flex: none; }
    html.ps-fit body:has(.ps-server-top) .sm-side.is-lists > .fi-section > .fi-section-content-ctn { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
}
/* The Settings page of a server: the list of sections, the start command and the limits. Simplify's tokens (--ps-*) first,
   Pelican's own colours without Simplify. */
.sm-settings-contents { display: flex; gap: .375rem; overflow-x: auto; scrollbar-width: none; }
.sm-settings-contents a { display: inline-flex; align-items: center; gap: .5rem; flex: none; padding: .25rem .75rem; border-radius: 999px; border: 1px solid var(--ps-line, var(--gray-200)); font-size: .8125rem; color: var(--ps-muted, var(--gray-600)); white-space: nowrap; }
.sm-settings-contents a.is-open { background: color-mix(in oklab, var(--ps-accent, var(--primary-600)) 12%, transparent); border-color: transparent; color: var(--ps-accent, var(--primary-600)); font-weight: 600; }
.sm-settings-contents a:focus-visible { outline: 2px solid var(--ps-accent, var(--primary-600)); outline-offset: 1px; }
.sm-settings-icon { width: 1rem; height: 1rem; flex: none; }
@media (min-width: 1024px) {
    .sm-settings-contents { position: sticky; top: 0; flex-direction: column; overflow: visible; }
    .sm-settings-contents a { border: 0; border-radius: var(--ps-radius-sm, .375rem); padding: .375rem .625rem; white-space: normal; }
}
/* With Simplify, the page's buttons sit at the right of the card's title row (ADDONS.md, "Page head"), as the core does
   for a page with icon buttons only, instead of in a bar of their own above the title. */
html body:has(.ps-server-top) .fi-page:not(.fi-resource-list-records-page):has(form.sm-settings) .fi-page-header-main-ctn:has(> .fi-header) { position: relative; }
html body:has(.ps-server-top) .fi-page:not(.fi-resource-list-records-page):has(form.sm-settings) .fi-page-header-main-ctn:has(> .fi-header) > .fi-header:has(.fi-header-actions-ctn) { position: absolute; top: 14px; inset-inline-end: 16px; z-index: 2; padding: 0; border-bottom: 0; }
body:has(.ps-server-top) form.sm-settings .fi-section:not(.fi-section .fi-section) > .fi-section-header { padding-inline-end: 10rem; }
/* Long names and commands wrap inside their column, so nothing pushes the card wider than the screen. */
.sm-settings-body, .sm-settings :has(> .sm-settings-contents) { min-width: 0; }
/* A section without a card is a grid of one column, and Filament makes its header as wide as the description on one
   line: the column then grows past the page and its fields stick out (TK-B7). It keeps to the width it gets. */
.sm-settings .fi-section.fi-section-not-contained { grid-template-columns: minmax(0, 1fr); }
.sm-settings-body [id^=settings-] { scroll-margin-top: .5rem; }
.sm-settings-icon-label { display: block; margin-bottom: -.75rem; font-size: .875rem; font-weight: 500; line-height: 1.5rem; color: var(--ps-ink, var(--gray-950)); }
.sm-command { display: block; white-space: pre-wrap; overflow-wrap: anywhere; padding: .5rem .75rem; border-radius: var(--ps-radius-sm, .375rem); background: var(--ps-raised, var(--gray-100)); color: var(--ps-muted, var(--gray-600)); font-size: .75rem; }
.sm-limits { display: flex; flex-wrap: wrap; gap: .375rem 1rem; font-size: .8125rem; color: var(--ps-muted, var(--gray-600)); }
.sm-limits b { color: var(--ps-ink, var(--gray-950)); font-weight: 600; font-variant-numeric: tabular-nums; }
.dark .sm-settings-contents a:not(.is-open) { border-color: var(--ps-line, rgb(255 255 255 / .1)); color: var(--ps-muted, var(--gray-400)); }
.dark .sm-command { background: var(--ps-raised, rgb(255 255 255 / .05)); color: var(--ps-muted, var(--gray-400)); }
.dark .sm-settings-icon-label { color: var(--ps-ink, #fff); }
.dark .sm-limits { color: var(--ps-muted, var(--gray-400)); }
.dark .sm-limits b { color: var(--ps-ink, #fff); }
/* Two columns in one card (Plugins, Players) inside Simplify's server page: a line between them, and the boxes of the
   side column without a frame of their own, a line between them instead. Simplify's line colour first. */
html.ps-fit body:has(.ps-server-top:not(.is-console)) .fi-main .sm-side > * { margin: 0 !important; border: 0 !important; border-radius: 0 !important; background: transparent !important; box-shadow: none !important; outline: 0 !important; }
html.ps-fit body:has(.ps-server-top:not(.is-console)) .fi-main .sm-side > * + * { border-top: 1px solid var(--ps-line, var(--gray-200)) !important; }
html.ps-fit body:has(.ps-server-top:not(.is-console)) .fi-main .fi-page-content > .sm-columns.sm-columns { margin: 0; padding: 0; }
html.ps-fit body:has(.ps-server-top) .fi-main .sm-columns { gap: 0 !important; align-items: stretch; min-height: 100%; }
html.ps-fit body:has(.ps-server-top) .fi-main .sm-columns > .fi-section { border-inline-end: 1px solid var(--ps-line, var(--gray-200)) !important; }
html.ps-fit body:has(.ps-server-top) .fi-main .sm-side { gap: 0 !important; }
