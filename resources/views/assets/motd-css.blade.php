/* Minecraft MOTD editor (components/motd-editor.blade.php). A transparent input sits on top of a mirror that
   renders the same text with its colours, so what you type is what players see in their server list. */
.tk-motd { display: flex; flex-direction: column; gap: .75rem; max-width: 36rem; }
.tk-motd[inert] { opacity: .6; }
.tk-motd-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; }
.tk-motd-colors { display: grid; grid-template-columns: repeat(8, 1.375rem); gap: .3rem; }
.tk-motd-swatch { width: 1.375rem; height: 1.375rem; border-radius: .375rem; border: 1px solid rgb(0 0 0 / .25); cursor: pointer; }
.tk-motd-swatch[aria-pressed="true"] { outline: 2px solid var(--ps-accent, var(--primary-500)); outline-offset: 1px; }
.tk-motd-styles { display: flex; flex-wrap: wrap; align-items: center; gap: .125rem; }
.tk-motd-styles [aria-pressed="true"] { background: color-mix(in oklab, var(--ps-accent, var(--primary-500)) 18%, transparent); }

/* Minecraft's own colours, so the row looks the same in light and dark themes. */
.tk-motd-row { display: grid; grid-template-columns: 3.5rem minmax(0, 1fr); gap: .25rem .75rem; padding: .625rem .75rem; border-radius: .5rem; background: #202024; }
/* In its card the row runs edge to edge as a band, so it is no box inside the box. */
.fi-section-content .tk-motd-row { margin-inline: calc(var(--fi-section-padding, 1.5rem) * -1); border-radius: 0; padding-inline: 1.5rem; }
.tk-motd-icon { grid-row: span 3; width: 3.5rem; height: 3.5rem; border-radius: .25rem; background: #3a3a40; image-rendering: pixelated; object-fit: cover; }
.tk-motd-head { display: flex; justify-content: space-between; gap: .75rem; min-width: 0; color: #fff; font: 15px/24px ui-monospace, monospace; text-shadow: 1px 1px #000; }
.tk-motd-head span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tk-motd-head span:last-child { flex: none; color: #aaa; }
.tk-motd-field { position: relative; min-width: 0; height: 26px; border-radius: calc(var(--ps-radius-field, 10px) * .4); }
.tk-motd-field:hover { background: rgb(255 255 255 / .04); }
.tk-motd-field:focus-within { background: rgb(255 255 255 / .06); outline: 1px solid rgb(255 255 255 / .35); }
.tk-motd-mirror,
.tk-motd-field input { position: absolute; inset: 0; box-sizing: border-box; width: 100%; height: 100%; margin: 0; padding: 0 4px; border: 0; font: 15px/26px ui-monospace, monospace; letter-spacing: 0; white-space: pre; }
.tk-motd-mirror { overflow: hidden; color: #aaa; text-shadow: 1px 1px #000; pointer-events: none; }
.tk-motd-mirror .is-obfuscated { background: repeating-linear-gradient(135deg, rgb(255 255 255 / .16) 0 2px, transparent 2px 5px); }
.tk-motd-field input { background: transparent; color: transparent; -webkit-text-fill-color: transparent; caret-color: #fff; outline: none; box-shadow: none; }
.tk-motd-field input::selection { background: rgb(120 160 255 / .45); }
.tk-motd-field input::placeholder { color: #6b6b73; -webkit-text-fill-color: #6b6b73; }

.tk-motd-meta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .375rem .75rem; font-size: .75rem; color: var(--ps-muted, var(--gray-500)); }
.tk-motd-meta .is-warn { color: var(--ps-warn, var(--warning-600)); }
.tk-motd-link { padding: 0; border: 0; background: none; color: inherit; font: inherit; text-decoration: underline; text-underline-offset: 2px; cursor: pointer; }
.tk-motd-codes { width: 100%; min-height: 4rem; font: .8125rem/1.5 ui-monospace, monospace; }
