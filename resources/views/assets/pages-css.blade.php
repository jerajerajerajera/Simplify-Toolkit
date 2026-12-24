/* The Plugins/Mods page, and the log lines. Pelican's stylesheet only has the Tailwind classes
   the panel itself uses, so the layout of these views lives here. */
/* One column of at most the page's width: without it a long name or search field makes the column, and the Install
   buttons with it, wider than a phone's screen (TK-B6). */
.tk-columns { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; align-items: start; }
@media (min-width: 1024px) { .tk-columns { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); } }
.tk-list { list-style: none; margin: 0; padding: 0; }
.tk-list > li + li { border-top: 1px solid var(--ps-line, var(--gray-200)); }
.dark .tk-list > li + li { border-color: var(--ps-line, rgb(255 255 255 / .1)); }
.tk-row { display: flex; align-items: flex-start; gap: .75rem; padding: .75rem 0; }
.tk-row.is-compact { align-items: center; padding: .5rem 0; }
.tk-row.is-off .tk-body { opacity: .55; }
.tk-tick { flex: none; width: 1rem; height: 1rem; margin: 0; }
.tk-thumb { width: 2.5rem; height: 2.5rem; flex: none; border-radius: .375rem; object-fit: cover; }
.tk-thumb.is-empty { display: flex; align-items: center; justify-content: center; background: var(--ps-raised, var(--gray-100)); color: var(--ps-muted, var(--gray-400)); }
.dark .tk-thumb.is-empty { background: var(--ps-raised, rgb(255 255 255 / .05)); }
.tk-thumb.is-empty svg { width: 1.25rem; height: 1.25rem; }
.tk-body { min-width: 0; flex: 1 1 auto; }
.tk-head { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem .5rem; }
.tk-title { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; font-size: .875rem; color: var(--ps-ink, var(--gray-950)); }
.dark .tk-title { color: var(--ps-ink, #fff); }
a.tk-title:hover, .tk-meta a:hover { text-decoration: underline; }
.tk-text { margin-top: .125rem; font-size: .875rem; color: var(--ps-muted, var(--gray-600)); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; }
.dark .tk-text { color: var(--ps-muted, var(--gray-400)); }
.tk-meta { margin-top: .25rem; font-size: .75rem; color: var(--ps-muted, var(--gray-500)); overflow-wrap: anywhere; }
.tk-meta.is-one-line { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tk-warn { margin-top: .125rem; font-size: .75rem; color: var(--ps-warn, var(--warning-600)); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; overflow-wrap: anywhere; }
.dark .tk-warn { color: var(--ps-warn, var(--warning-400)); }
.tk-note { font-size: .875rem; color: var(--ps-muted, var(--gray-600)); }
.dark .tk-note { color: var(--ps-muted, var(--gray-400)); }
.tk-note.is-danger { color: var(--ps-danger, var(--danger-600)); }
.tk-note.is-warn { margin-top: .75rem; font-size: .75rem; color: var(--ps-warn, var(--warning-600)); }
.tk-empty { padding: 1.5rem 0; text-align: center; font-size: .875rem; color: var(--ps-muted, var(--gray-500)); }
.tk-actions { display: flex; flex: none; align-items: center; gap: .75rem; }
.tk-stack { display: flex; flex-direction: column; align-items: flex-start; gap: .75rem; }
.tk-more { display: flex; justify-content: center; padding-top: .75rem; }
.tk-search { margin-bottom: 1rem; }
/* The site choice under the search field: small pills, the chosen one in the accent colour. */
.tk-sites { display: flex; flex-wrap: wrap; gap: .375rem; margin-top: .5rem; }
.tk-site { padding: .25rem .625rem; border: 1px solid var(--ps-line, var(--gray-200)); border-radius: var(--ps-radius-badge, 999px); background: transparent; color: var(--ps-muted, var(--gray-600)); font: inherit; font-size: .75rem; cursor: pointer; }
.dark .tk-site { border-color: var(--ps-line, var(--gray-700)); color: var(--ps-muted, var(--gray-400)); }
.tk-site:hover { color: var(--ps-accent, var(--primary-600)); }
.tk-site[aria-pressed="true"] { border-color: transparent; background: color-mix(in srgb, var(--ps-accent, var(--primary-600)) 14%, transparent); color: var(--ps-accent, var(--primary-600)); font-weight: 600; }
.tk-site:focus-visible { outline: 2px solid var(--ps-accent, var(--primary-600)); outline-offset: 1px; }
.tk-busy { opacity: .6; }
/* Placeholder rows while the page loads: the same height as real rows, so nothing jumps when they arrive. */
.tk-skeleton .tk-thumb, .tk-skeleton .tk-line { display: block; border-radius: .375rem; background: var(--ps-raised, var(--gray-100)); animation: tk-pulse 1.4s ease-in-out infinite; }
.dark .tk-skeleton .tk-thumb, .dark .tk-skeleton .tk-line { background: var(--ps-raised, rgb(255 255 255 / .06)); }
.tk-skeleton .tk-line { height: .7rem; margin: .3rem 0; width: 85%; }
.tk-skeleton .tk-line.is-title { height: .85rem; width: 40%; }
.tk-skeleton .tk-line.is-short { width: 55%; }
@keyframes tk-pulse { 50% { opacity: .5; } }
@media (prefers-reduced-motion: reduce) { .tk-skeleton .tk-thumb, .tk-skeleton .tk-line { animation: none; } }
.tk-log { max-height: 24rem; overflow: auto; margin: 0; padding: .75rem; border-radius: .5rem; background: #0b0b0f; color: #e5e7eb; font-size: .75rem; line-height: 1.25rem; white-space: pre-wrap; overflow-wrap: anywhere; }
.tk-buttons { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
.tk-side { display: flex; flex-direction: column; gap: 1.5rem; }
/* Players: a name in a list fills in the player field above the buttons. */
.tk-thumb.is-small { width: 1.75rem; height: 1.75rem; }
/* A player head lies over the user icon; when mc-heads.net cannot be reached the image is removed and the icon stays. */
.tk-thumb.tk-face { position: relative; overflow: hidden; }
.tk-thumb.tk-face img { position: absolute; inset: 0; width: 100%; height: 100%; image-rendering: pixelated; }
/* On a phone a button in a box's head goes under the title at full width, so the title keeps its line. Filament 5
   puts the button straight in the head, Filament 4 next to the title in the head's content; both wrap. */
@media (max-width: 639px) {
    .tk-columns :is(.fi-section-header, .fi-section-header-content):has(> .fi-section-header-after-ctn) { flex-wrap: wrap; }
    .tk-columns .fi-section-header-after-ctn { flex-basis: 100%; }
    .tk-columns .fi-section-header-after-ctn .fi-btn { width: 100%; }
}
.tk-row.is-pick { cursor: pointer; border-radius: .375rem; }
.tk-row.is-pick:hover .tk-title { color: var(--ps-accent, var(--primary-600)); }
.tk-search + .tk-title { display: block; margin-top: .5rem; }
/* Icon buttons in a row look like Simplify's own icon buttons: a quiet bordered square, the icon turns the accent
   colour on hover. Simplify's colours when it is installed, Pelican's otherwise. */
.tk-actions :is(.fi-icon-btn, .tk-icon-btn) { display: inline-grid; place-items: center; width: var(--ps-btn-h, var(--ps-h, 36px)); height: var(--ps-btn-h, var(--ps-h, 36px)); margin: 0; border: 1px solid var(--ps-line, var(--gray-200)); border-radius: calc(var(--ps-radius-btn, 10px) * .7); background: var(--ps-surface, #fff); color: var(--ps-ink, var(--gray-950)); transition: background .15s, border-color .15s, color .15s; }
.dark .tk-actions :is(.fi-icon-btn, .tk-icon-btn) { border-color: var(--ps-line, var(--gray-700)); background: var(--ps-surface, var(--gray-900)); color: var(--ps-ink, var(--gray-50)); }
.tk-actions :is(.fi-icon-btn, .tk-icon-btn) .fi-icon { width: 18px; height: 18px; color: inherit; }
.tk-actions :is(.fi-icon-btn, .tk-icon-btn):hover:not(:disabled) { border-color: var(--ps-accent, var(--primary-600)); background: var(--ps-raised, var(--gray-100)); color: var(--ps-accent, var(--primary-600)); }
.dark .tk-actions :is(.fi-icon-btn, .tk-icon-btn):hover:not(:disabled) { border-color: var(--ps-accent, var(--primary-500)); background: var(--ps-raised, var(--gray-800)); color: var(--ps-accent, var(--primary-500)); }
.tk-actions :is(.fi-icon-btn.fi-color-danger, .tk-icon-btn.is-danger):not(:hover) { color: var(--ps-danger, var(--danger-600)); }
.tk-actions .fi-icon-btn.fi-color-warning:not(:hover) { color: var(--ps-warn, var(--warning-700)); }
.tk-actions { gap: .5rem; }
/* The plain icon buttons of the installed list: no browser button look, a pointer, and a focus ring for the keyboard. */
.tk-icon-btn { padding: 0; cursor: pointer; font: inherit; }
.tk-icon-btn:focus-visible { outline: 2px solid var(--ps-accent, var(--primary-600)); outline-offset: 1px; }
.tk-icon-btn .fi-icon { display: block; }
/* In Simplify's server page the page itself never scrolls: on wide screens each column scrolls on its own, under its
   own head, so scrolling the installed list leaves the search results where they are. */
@media (min-width: 1024px) {
    html.ps-fit body:has(.ps-server-top) .fi-page-main:has(.tk-columns) { display: flex; flex-direction: column; overflow: hidden; }
    html.ps-fit body:has(.ps-server-top) .fi-page-main:has(.tk-columns) > .fi-page-content { display: flex; flex: 1; flex-direction: column; min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .fi-main .tk-columns { flex: 1; min-height: 0; height: auto; }
    html.ps-fit body:has(.ps-server-top) .tk-columns > .fi-section,
    html.ps-fit body:has(.ps-server-top) .tk-side > :first-child,
    html.ps-fit body:has(.ps-server-top) .tk-side > :first-child > .fi-section { display: flex; flex-direction: column; min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .tk-side { min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .tk-side > :first-child,
    html.ps-fit body:has(.ps-server-top) .tk-side > :first-child > .fi-section { flex: 1; }
    html.ps-fit body:has(.ps-server-top) .tk-side > :not(:first-child) { flex: none; }
    html.ps-fit body:has(.ps-server-top) :is(.tk-columns > .fi-section, .tk-side > :first-child > .fi-section) > .fi-section-header { flex: none; }
    html.ps-fit body:has(.ps-server-top) :is(.tk-columns > .fi-section, .tk-side > :first-child > .fi-section) > .fi-section-content-ctn { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
    /* A column of lists (Players) shares its height evenly, and each list scrolls inside its own box. */
    html.ps-fit body:has(.ps-server-top) .tk-side.is-lists > .fi-section { display: flex; flex: 1 1 0; flex-direction: column; min-height: 0; }
    html.ps-fit body:has(.ps-server-top) .tk-side.is-lists > .fi-section > .fi-section-header { flex: none; }
    html.ps-fit body:has(.ps-server-top) .tk-side.is-lists > .fi-section > .fi-section-content-ctn { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
}
/* The Settings page of a server: the list of sections, the start command and the limits. Simplify's tokens (--ps-*) first,
   Pelican's own colours without Simplify. */
.tk-settings-contents { display: flex; gap: .375rem; overflow-x: auto; scrollbar-width: none; }
.tk-settings-contents a { display: inline-flex; align-items: center; gap: .5rem; flex: none; padding: .25rem .75rem; border-radius: var(--ps-radius-badge, 999px); border: 1px solid var(--ps-line, var(--gray-200)); font-size: .8125rem; color: var(--ps-muted, var(--gray-600)); white-space: nowrap; }
.tk-settings-contents a.is-open { background: color-mix(in oklab, var(--ps-accent, var(--primary-600)) 12%, transparent); border-color: transparent; color: var(--ps-accent, var(--primary-600)); font-weight: 600; }
.tk-settings-contents a:focus-visible { outline: 2px solid var(--ps-accent, var(--primary-600)); outline-offset: 1px; }
.tk-settings-icon { width: 1rem; height: 1rem; flex: none; }
@media (min-width: 1024px) {
    .tk-settings-contents { position: sticky; top: 0; flex-direction: column; overflow: visible; }
    .tk-settings-contents a { border: 0; border-radius: var(--ps-radius-sm, .375rem); padding: .375rem .625rem; white-space: normal; }
}
/* With Simplify, the page's buttons sit at the right of the card's title row (ADDONS.md, "Page head"), as the core does
   for a page with icon buttons only, instead of in a bar of their own above the title. */
html body:has(.ps-server-top) .fi-page:not(.fi-resource-list-records-page):has(form.tk-settings) .fi-page-header-main-ctn:has(> .fi-header) { position: relative; }
html body:has(.ps-server-top) .fi-page:not(.fi-resource-list-records-page):has(form.tk-settings) .fi-page-header-main-ctn:has(> .fi-header) > .fi-header:has(.fi-header-actions-ctn) { position: absolute; top: 14px; inset-inline-end: 16px; z-index: 2; padding: 0; border-bottom: 0; }
body:has(.ps-server-top) form.tk-settings .fi-section:not(.fi-section .fi-section) > .fi-section-header { padding-inline-end: 10rem; }
/* Long names and commands wrap inside their column, so nothing pushes the card wider than the screen. */
.tk-settings-body, .tk-settings :has(> .tk-settings-contents) { min-width: 0; }
/* A section without a card is a grid of one column, and Filament makes its header as wide as the description on one
   line: the column then grows past the page and its fields stick out (TK-B7). It keeps to the width it gets. */
.tk-settings .fi-section.fi-section-not-contained { grid-template-columns: minmax(0, 1fr); }
.tk-settings-body [id^=settings-] { scroll-margin-top: .5rem; }
/* One part of the page at a time (General, Game, Software, Resources, Advanced): the list switches between them. */
/* A column of the grid with only other parts in it goes too, so no empty gaps stand above the part. */
.tk-settings[data-part="general"] .tk-settings-body :is([data-tk-part]:not([data-tk-part="general"]), .fi-grid-col:has([data-tk-part]):not(:has([data-tk-part="general"]))),
.tk-settings[data-part="game"] .tk-settings-body :is([data-tk-part]:not([data-tk-part="game"]), .fi-grid-col:has([data-tk-part]):not(:has([data-tk-part="game"]))),
.tk-settings[data-part="software"] .tk-settings-body :is([data-tk-part]:not([data-tk-part="software"]), .fi-grid-col:has([data-tk-part]):not(:has([data-tk-part="software"]))),
.tk-settings[data-part="resources"] .tk-settings-body :is([data-tk-part]:not([data-tk-part="resources"]), .fi-grid-col:has([data-tk-part]):not(:has([data-tk-part="resources"]))),
.tk-settings[data-part="advanced"] .tk-settings-body :is([data-tk-part]:not([data-tk-part="advanced"]), .fi-grid-col:has([data-tk-part]):not(:has([data-tk-part="advanced"]))) { display: none; }
.tk-settings-sftp > .fi-section-header { cursor: pointer; }
.tk-settings-icon-label { display: block; margin-bottom: -.75rem; font-size: .875rem; font-weight: 500; line-height: 1.5rem; color: var(--ps-ink, var(--gray-950)); }
.tk-command { display: block; white-space: pre-wrap; overflow-wrap: anywhere; padding: .5rem .75rem; border-radius: var(--ps-radius-sm, .375rem); background: var(--ps-raised, var(--gray-100)); color: var(--ps-muted, var(--gray-600)); font-size: .75rem; }
.tk-limits { display: flex; flex-wrap: wrap; gap: .375rem 1rem; font-size: .8125rem; color: var(--ps-muted, var(--gray-600)); }
.tk-limits b { color: var(--ps-ink, var(--gray-950)); font-weight: 600; font-variant-numeric: tabular-nums; }
.dark .tk-settings-contents a:not(.is-open) { border-color: var(--ps-line, rgb(255 255 255 / .1)); color: var(--ps-muted, var(--gray-400)); }
.dark .tk-command { background: var(--ps-raised, rgb(255 255 255 / .05)); color: var(--ps-muted, var(--gray-400)); }
.dark .tk-settings-icon-label { color: var(--ps-ink, #fff); }
.dark .tk-limits { color: var(--ps-muted, var(--gray-400)); }
.dark .tk-limits b { color: var(--ps-ink, #fff); }
/* Two columns in one card (Plugins, Players) inside Simplify's server page: a line between them, and the boxes of the
   side column without a frame of their own, a line between them instead. Simplify's line colour first. */
html.ps-fit body:has(.ps-server-top:not(.is-console)) .fi-main .tk-side > * { margin: 0 !important; border: 0 !important; border-radius: 0 !important; background: transparent !important; box-shadow: none !important; outline: 0 !important; }
html.ps-fit body:has(.ps-server-top:not(.is-console)) .fi-main .tk-side > * + * { border-top: 1px solid var(--ps-line, var(--gray-200)) !important; }
html.ps-fit body:has(.ps-server-top:not(.is-console)) .fi-main .fi-page-content > .tk-columns.tk-columns { margin: 0; padding: 0; }
html.ps-fit body:has(.ps-server-top) .fi-main .tk-columns { gap: 0 !important; align-items: stretch; min-height: 100%; }
html.ps-fit body:has(.ps-server-top) .fi-main .tk-columns > .fi-section { border-inline-end: 1px solid var(--ps-line, var(--gray-200)) !important; }
html.ps-fit body:has(.ps-server-top) .fi-main .tk-side { gap: 0 !important; }

/* Simplify's one page style (html.ps-page, V73): the parts of Settings are words on one line, as every other page's tabs,
   with Save at the end of that line; the two columns of Plugins and Players keep room on both sides of their line. */
@media (min-width: 601px) {
    html.ps-page .fi-main .tk-settings .fi-section:has(> .fi-section-content-ctn > .fi-section-content > .fi-grid-col > .fi-sc-component > .tk-settings-contents) > .fi-section-header { display: none; }
    html.ps-page .fi-main .tk-settings-contents { padding-inline-end: 9rem; }
    html.ps-page .fi-main .tk-settings .fi-section-content-ctn:has(> .fi-section-content > .fi-grid-col > .fi-sc-component > .tk-settings-contents), html.ps-page .fi-main .tk-settings .fi-section-content:has(> .fi-grid-col > .fi-sc-component > .tk-settings-contents) { padding-top: 0 !important; border-top: 0 !important; }
}
html.ps-page .fi-main .tk-settings .fi-sc:has(> .fi-grid-col > .fi-sc-component > .tk-settings-contents) { grid-template-columns: minmax(0, 1fr); row-gap: 0; }
html.ps-page .fi-main .tk-settings .fi-sc:has(> .fi-grid-col > .fi-sc-component > .tk-settings-contents) > .fi-grid-col { grid-column: 1 / -1; }
html.ps-page .fi-main .tk-settings-contents { position: static; flex-direction: row; gap: 22px; margin: 0 0 18px; border-bottom: 1px solid var(--ps-line); }
html.ps-page .fi-main .tk-settings-contents a { height: 38px; padding: 0 0 2px; border: 0; border-bottom: 2px solid transparent; border-radius: 0; background: none; color: var(--ps-muted); font-size: calc(14px * var(--ps-text-scale, 1)); font-weight: 500; white-space: nowrap; }
html.ps-page .fi-main .tk-settings-contents a:hover { color: var(--ps-ink); }
html.ps-page .fi-main .tk-settings-contents a.is-open { border-bottom-color: var(--ps-ink); color: var(--ps-ink); }
html.ps-page .fi-main .tk-settings-contents .tk-settings-icon { display: none; }
@media (min-width: 1024px) {
    html.ps-page .fi-main .tk-columns > .fi-section { padding-inline-end: 20px !important; }
    html.ps-page .fi-main .tk-columns > .tk-side { padding-inline-start: 20px; }
}
html.ps-page .fi-main .tk-side > * + * { padding-top: 14px !important; }
/* Filament pulls a group's arrow 8px out of its header; without the card's own room that is outside the page. */
html.ps-page .fi-main .tk-settings .fi-section-collapse-btn { margin-inline-end: 0; }

/* Update pack (Settings › Modpack): the pack, the newest version and one button; while it runs, the steps. */
.tk-pack-root { flex: 1 1 100%; width: 100%; min-width: 0; }
.tk-pack { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; padding: 16px; border: 1px solid var(--ps-line, var(--gray-200)); border-radius: var(--ps-radius-lg, 14px); background: var(--ps-raised, var(--gray-50)); }
.dark .tk-pack { border-color: var(--ps-line, rgb(255 255 255 / .1)); background: var(--ps-raised, var(--gray-800)); }
.tk-pack-icon { display: grid; flex: none; place-items: center; width: 44px; height: 44px; border-radius: var(--ps-radius, 10px); background: var(--ps-surface, #fff); color: var(--ps-accent, var(--primary-600)); }
.dark .tk-pack-icon { background: var(--ps-surface, var(--gray-900)); color: var(--ps-accent, var(--primary-400)); }
.tk-pack-icon svg { width: 24px; height: 24px; }
.tk-pack-text { display: flex; flex: 1 1 200px; flex-direction: column; gap: 2px; min-width: 0; }
.tk-pack-text strong { font-size: 15px; overflow-wrap: anywhere; }
.tk-pack-text span, .tk-pack-help, .tk-pack-steps li { color: var(--ps-muted, var(--gray-500)); font-size: 13px; }
.tk-pack-new { color: var(--ps-ok, var(--success-600)); font-weight: 600; }
.tk-pack-steps { display: flex; flex-direction: column; gap: 6px; margin: 12px 0 0; padding: 0; list-style: none; }
.tk-pack-steps li { display: flex; align-items: center; gap: 8px; font-size: 14px; }
.tk-pack-steps li[data-state="now"] { color: var(--ps-ink, inherit); font-weight: 600; }
.tk-pack-steps li[data-state="done"] svg { color: var(--ps-ok, var(--success-600)); }
.tk-pack-steps li[data-state="now"] svg { color: var(--ps-accent, var(--primary-600)); animation: tk-pack-spin 1s linear infinite; }
.tk-pack-steps svg { flex: none; width: 18px; height: 18px; }
@keyframes tk-pack-spin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .tk-pack-steps li[data-state="now"] svg { animation: none; } }
.tk-pack-help { margin: 8px 0 0; }
.tk-pack-ok { color: var(--ps-ok, var(--success-600)); }
.tk-pack-failed { color: var(--ps-danger, var(--danger-600)); }
.tk-backup-needed { display: flex; flex: 1 1 100%; flex-wrap: wrap; align-items: center; gap: 12px; width: 100%; min-width: 0; padding: 12px 14px; border: 1px solid color-mix(in srgb, var(--ps-warn, var(--warning-500)) 40%, transparent); border-radius: var(--ps-radius, 10px); background: color-mix(in srgb, var(--ps-warn, var(--warning-500)) 10%, transparent); font-size: 14px; }
.tk-backup-needed > span { flex: 1 1 220px; min-width: 0; }
.tk-backup-needed-icon { flex: none; width: 20px; height: 20px; color: var(--ps-warn, var(--warning-600)); }
.tk-backup-ok { display: flex; flex: 1 1 100%; align-items: center; gap: 12px; width: 100%; font-size: 14px; color: var(--ps-ok, var(--success-600)); }
.tk-backup-ok .tk-backup-needed-icon { color: inherit; }
.tk-pack-root .tk-backup-needed { margin-top: 12px; }
.tk-software-change { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
.tk-software-change > span { display: flex; flex: 1 1 220px; flex-direction: column; gap: 2px; min-width: 0; font-size: 14px; }
.tk-software-change > span > span { color: var(--ps-muted, var(--gray-500)); font-size: 13px; }
.tk-step { display: flex; align-items: center; gap: 8px; margin-top: 4px; font-size: 14px; font-weight: 600; color: var(--ps-ink, var(--gray-950)); }
.dark .tk-step { color: var(--ps-ink, #fff); }
.tk-step b { display: grid; place-items: center; width: 22px; height: 22px; border-radius: 999px; background: color-mix(in srgb, var(--ps-accent, var(--primary-600)) 14%, transparent); color: var(--ps-accent, var(--primary-600)); font-size: 12px; }
