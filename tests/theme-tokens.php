<?php

declare(strict_types=1);

// Toolkit's buttons, fields and chips follow Simplify's part tokens (ADDONS.md, "Stable classes and tokens"), so a
// theme that rounds or squares a part reaches Toolkit too. Each rule below takes its corners from the token, with a
// fallback for a panel without Simplify.
$failures = [];
$css = '';
foreach (glob(__DIR__.'/../resources/views/{assets,components,console,livewire,pages}/*.blade.php', GLOB_BRACE) ?: [] as $file) {
    $css .= (string) file_get_contents($file)."\n";
}
$rules = [
    '.tk-actions :is(.fi-icon-btn, .tk-icon-btn)' => ['--ps-radius-btn', '--ps-btn-h'],
    '.tk-site' => ['--ps-radius-badge'],
    '.tk-settings-contents a' => ['--ps-radius-badge'],
    '.tk-quick-command' => ['--ps-radius-badge'],
    '.tk-counts-search input' => ['--ps-radius-field'],
    '.tk-motd-field' => ['--ps-radius-field'],
];
foreach ($rules as $selector => $tokens) {
    if (preg_match('/(?:^|\s)'.preg_quote($selector, '/').'\s*\{([^}]*)\}/m', $css, $match) !== 1) {
        $failures[] = "no rule for $selector";

        continue;
    }
    foreach ($tokens as $token) {
        if (! str_contains($match[1], 'var('.$token.',')) {
            $failures[] = "$selector does not use $token with a fallback";
        }
    }
    if (preg_match('/border-radius:\s*[0-9.]+(px|rem)\s*[;}]?/', $match[1]) === 1) {
        $failures[] = "$selector has fixed corners";
    }
}
if ($failures !== []) {
    echo 'FAIL theme tokens: '.implode('; ', $failures)."\n";
    exit(1);
}
echo "PASS theme tokens: Toolkit's buttons, fields and chips take their corners from Simplify's part tokens\n";
