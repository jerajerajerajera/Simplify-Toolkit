<?php

// TK-B26: Filament (Pelican 1.0.0) draws an action that is hidden as a grey button that does nothing, so Update all
// showed with no hover while it should not show at all. Every action that a page draws itself ({{ $this->xAction }})
// and that can be hidden (->visible or ->hidden) is only drawn after @if ($this->xAction->isVisible()).
declare(strict_types=1);

$failures = [];
$root = dirname(__DIR__);

// Actions with a condition: name => file.
$conditional = [];
$php = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/src', FilesystemIterator::SKIP_DOTS));
foreach ($php as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    $code = (string) file_get_contents($file->getPathname());
    if (! preg_match_all('/public function (\w+)Action\(\)[^{]*\{(.*?)\n    \}/s', $code, $found, PREG_SET_ORDER)) {
        continue;
    }
    foreach ($found as [, $name, $body]) {
        // Only the action itself: a ->visible inside its modal's own actions does not hide the button.
        $own = (string) preg_replace('/->(extraModalFooterActions|modalFooterActions|registerModalActions)\(.*$/s', '', $body);
        if (preg_match('/->(visible|hidden)\(/', $own)) {
            $conditional[$name] = $file->getFilename();
        }
    }
}

$checked = 0;
$views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/views', FilesystemIterator::SKIP_DOTS));
foreach ($views as $file) {
    if (! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $lines = file($file->getPathname()) ?: [];
    foreach ($lines as $i => $line) {
        if (! preg_match_all('/\{\{\s*\(?\$this->(\w+)Action\b/', $line, $drawn)) {
            continue;
        }
        foreach ($drawn[1] as $name) {
            if (! isset($conditional[$name])) {
                continue;
            }
            $checked++;
            $before = '';
            for ($j = $i - 1; $j >= 0 && trim($before) === ''; $j--) {
                $before = $lines[$j];
            }
            if (! str_contains($before, '$this->'.$name.'Action->isVisible()')) {
                $failures[] = $file->getFilename().':'.($i + 1).' draws '.$name.'Action ('.$conditional[$name].' can hide it) without @if ($this->'.$name.'Action->isVisible())';
            }
        }
    }
}

if ($checked < 4) {
    $failures[] = 'expected at least the four conditional actions on the Plugins/Mods page and the player counts, found '.$checked;
}
if ($failures !== []) {
    foreach ($failures as $failure) {
        echo "FAIL $failure\n";
    }
    exit(1);
}
echo "hidden-actions: OK ($checked conditional actions only drawn when visible)\n";
