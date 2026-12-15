<?php

declare(strict_types=1);

// Toolkit's stable classes (resources/theme-hooks.json, given to Simplify by ToolkitAddon::themeHooks()): a theme or
// custom CSS built on them must keep working after an update. Fails when
// - a block is not in the shape of Simplify's list, or a class does not start with tk-;
// - a class or state in the list is not in Toolkit's own markup any more;
// - a name was dropped from the list without a deprecation (tests/theme-hooks.names holds every name ever promised);
// - a deprecated name is gone from the markup, or the CHANGELOG does not name it.
$root = dirname(__DIR__);
$failures = [];
$check = function (string $what, bool $ok) use (&$failures): void {
    if (! $ok) {
        $failures[] = $what;
    }
};
$markup = '';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/views', FilesystemIterator::SKIP_DOTS)) as $file) {
    $markup .= (string) file_get_contents((string) $file)."\n";
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/src', FilesystemIterator::SKIP_DOTS)) as $file) {
    $markup .= (string) file_get_contents((string) $file)."\n";
}
$word = fn (string $name): bool => preg_match('/(^|[\s"\'`.:{(\[,])'.preg_quote($name, '/').'(?=$|[\s"\'`.:}),\]>+\[])/m', $markup) === 1;
$hooks = json_decode((string) file_get_contents($root.'/resources/theme-hooks.json'), true);
$check('resources/theme-hooks.json is JSON with blocks and deprecated', is_array($hooks) && is_array($hooks['blocks'] ?? null) && is_array($hooks['deprecated'] ?? null));
$promised = [];
$ids = [];
foreach ($hooks['blocks'] ?? [] as $block) {
    $id = (string) ($block['id'] ?? '');
    $check("block $id has one id", ! in_array($id, $ids, true));
    $ids[] = $id;
    $check("block $id has a name, does, a page and since", ($block['name'] ?? '') !== '' && ($block['does'] ?? '') !== ''
        && in_array($block['page'] ?? '', ['everywhere', 'overview', 'server', 'admin'], true) && is_int($block['since'] ?? null));
    $check("block $id is its own class", ($block['class'] ?? null) === $id);
    $check("block $id has parts, states and vars as lists", is_array($block['parts'] ?? null) && is_array($block['states'] ?? null) && is_array($block['vars'] ?? null));
    foreach ([['class' => $id, 'does' => $block['does'] ?? ''], ...($block['parts'] ?? [])] as $part) {
        $class = (string) ($part['class'] ?? '');
        $promised[] = $class;
        $check("class $class says what it is", ($part['does'] ?? '') !== '');
        $check("class $class starts with tk-", preg_match('/^tk-[a-z0-9-]+$/', $class) === 1);
        $check("class $class is in Toolkit's markup", $word($class));
    }
    foreach ($block['states'] ?? [] as $state) {
        $selector = (string) ($state['selector'] ?? '');
        $promised[] = $selector;
        $names = explode('.', ltrim($selector, '.'));
        $check("state $selector is a tk- class with is-/has- variants and says what it is", count($names) > 1 && preg_match('/^tk-[a-z0-9-]+$/', $names[0]) === 1
            && array_filter(array_slice($names, 1), fn ($v) => preg_match('/^(is|has)-[a-z0-9-]+$/', $v) !== 1) === [] && ($state['does'] ?? '') !== '');
        $check("state $selector is in Toolkit's markup", array_filter($names, fn ($n) => ! $word($n)) === []);
    }
}
$deprecated = array_column($hooks['deprecated'] ?? [], 'name');
$changelog = (string) file_get_contents($root.'/CHANGELOG.md');
foreach ($hooks['deprecated'] ?? [] as $old) {
    $name = (string) ($old['name'] ?? '');
    $check("deprecated $name names its new name, since and until", in_array($old['use'] ?? '', $promised, true) && ($old['since'] ?? '') !== '' && ($old['until'] ?? '') !== '');
    $check("deprecated $name still works next to the new name", $word($name));
    $check("the CHANGELOG names deprecated $name", str_contains($changelog, $name));
}
$ever = array_values(array_filter(array_map('trim', explode("\n", (string) file_get_contents(__DIR__.'/theme-hooks.names'))), fn ($l) => $l !== '' && $l[0] !== '#'));
foreach ($ever as $name) {
    $check("$name was promised and is still listed or deprecated", in_array($name, $promised, true) || in_array($name, $deprecated, true));
}
foreach (array_merge($promised, $deprecated) as $name) {
    $check("$name is in tests/theme-hooks.names", in_array($name, $ever, true));
}
if ($failures !== []) {
    echo 'FAIL theme hooks: '.implode('; ', $failures)."\n";
    exit(1);
}
echo 'PASS theme hooks: '.count($promised)." stable Toolkit classes, each in the markup, none dropped without a deprecation\n";
