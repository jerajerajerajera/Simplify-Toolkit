{{-- Minecraft, on a phone: a row of common commands just above Pelican's command line. A tap puts one in the line to
     finish or send. The row lives in the terminal's own box (wire:ignore), so Livewire's redraws keep it; Pelican 1.0.1
     and later empties that box just before it opens the console, so the row comes back when it is gone (TK-B34). It lies
     over the bottom of the output, which gets that much more room below (xterm's own padding, which Pelican's fit counts),
     so it never covers the console's title row or a line of output. --}}
<style>
    .tk-quick-commands { display: none; }
    @media (max-width: 600px) {
        #terminal:has(> .tk-quick-commands) { position: relative; }
        #terminal:has(> .tk-quick-commands) > .xterm { padding-bottom: 62px; }
        #terminal > .tk-quick-commands { position: absolute; inset: auto 0 0; z-index: 11; display: flex; gap: 6px; padding: 8px 12px; overflow-x: auto; scrollbar-width: none; border-top: 1px solid var(--ps-console-line, rgb(255 255 255 / .1)); background: var(--ps-console-card, #131a20); /* the console card's own colour (Simplify's dashboard.css), which a theme can change */ }
        .tk-quick-commands::-webkit-scrollbar { display: none; }
        .tk-quick-command { flex: none; min-height: 36px; padding: 0 12px; border: 1px solid var(--ps-console-line, rgb(255 255 255 / .12)); border-radius: var(--ps-radius-badge, 999px); background: var(--ps-console-raised, rgb(255 255 255 / .06)); color: var(--ps-console-ink, #e5e7eb); font: 12px var(--ps-mono, ui-monospace, Menlo, Consolas, monospace); white-space: nowrap; }
        .tk-quick-command:focus-visible { outline: 2px solid var(--ps-accent, var(--primary-500)); outline-offset: 1px; }
    }
</style>
<script>
    (() => {
        const commands = @js(\Simplify\Toolkit\Services\QuickCommands::LIST);
        const label = @js(__('simplify-toolkit::toolkit.quick_commands'));
        const add = () => {
            const terminal = document.getElementById('terminal');
            const input = document.getElementById('send-command');
            if (!terminal || !input) return false;
            if (input.readOnly) return true;
            // Back and forward restore the page as text: a row from there has buttons that do nothing, so it makes way.
            const rows = [...terminal.querySelectorAll(':scope > .tk-quick-commands')];
            if (rows.some((row) => row.tkLive)) return true;
            rows.forEach((row) => row.remove());
            const row = document.createElement('div');
            // sm-quick-commands too, for one version: Simplify 2.0.0-rc.4 and older lock the row by that name (Addon::lockedServer).
            row.className = 'tk-quick-commands sm-quick-commands';
            row.tkLive = true;
            row.setAttribute('role', 'group');
            row.setAttribute('aria-label', label);
            for (const text of commands) {
                const button = Object.assign(document.createElement('button'), { type: 'button', className: 'tk-quick-command', textContent: text.endsWith(' ') ? text + '…' : text });
                button.addEventListener('click', () => {
                    input.value = text;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.focus();
                    input.setSelectionRange(text.length, text.length);
                });
                row.append(button);
            }
            terminal.append(row);
            // The output got room below for the row: Pelican fits the console again on a resize.
            window.dispatchEvent(new Event('resize'));

            return true;
        };
        // The console draws itself after this script; try again for a few seconds. From then on the box is watched.
        let tries = 0;
        const wait = () => {
            if (add()) new MutationObserver(add).observe(document.getElementById('terminal'), { childList: true });
            else if (++tries < 50) setTimeout(wait, 100);
        };
        wait();
    })();
</script>
