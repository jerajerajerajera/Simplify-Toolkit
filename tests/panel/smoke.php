<?php

// Loads Simplify Toolkit inside a real Pelican panel. Run from the panel folder after
// `php artisan p:plugin:install simplify-toolkit`: php plugins/simplify-toolkit/tests/panel/smoke.php
use App\Enums\ContainerStatus;
use App\Exceptions\Service\Backup\TooManyBackupsException;
use App\Facades\Activity;
use App\Filament\Server\Pages\Console;
use App\Models\Allocation;
use App\Models\Egg;
use App\Models\EggVariable;
use App\Models\Node;
use App\Models\Role;
use App\Models\Server;
use App\Models\ServerVariable;
use App\Models\User;
use App\Repositories\Daemon\DaemonFileRepository;
use App\Services\Backups\InitiateBackupService;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\Concerns\InteractsWithAuthentication;
use Illuminate\Foundation\Testing\Concerns\InteractsWithSession;
use Illuminate\Foundation\Testing\Concerns\MakesHttpRequests;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportScriptsAndAssets\SupportScriptsAndAssets;
use Livewire\Livewire;
use Simplify\Core\Addons\Addon;
use Simplify\Toolkit\Filament\Admin\Pages\ToolkitSettings;
use Simplify\Toolkit\Filament\Components\SoftwareSection;
use Simplify\Toolkit\Filament\Server\Pages\Backups;
use Simplify\Toolkit\Filament\Server\Pages\ModpackPage;
use Simplify\Toolkit\Filament\Server\Pages\Packages;
use Simplify\Toolkit\Filament\Server\Pages\Players;
use Simplify\Toolkit\Filament\Server\Pages\ServerSettings;
use Simplify\Toolkit\Livewire\CurseForgeConnection;
use Simplify\Toolkit\Livewire\ToolkitSettingsForm;
use Simplify\Toolkit\Models\ApiKey;
use Simplify\Toolkit\Models\Package;
use Simplify\Toolkit\Services\AutomaticBackups;
use Simplify\Toolkit\Services\BackupRoom;
use Simplify\Toolkit\Services\CounterPlugins;
use Simplify\Toolkit\Services\GameKind;
use Simplify\Toolkit\Services\GameStatus;
use Simplify\Toolkit\Services\Keys;
use Simplify\Toolkit\Services\LoaderFiles;
use Simplify\Toolkit\Services\Packages as ServerPackages;
use Simplify\Toolkit\Services\PackUpdate;
use Simplify\Toolkit\Services\PlayerCounter;
use Simplify\Toolkit\Services\PlayerCounts;
use Simplify\Toolkit\Services\RestartReminder;
use Simplify\Toolkit\Services\ServerInfo;
use Simplify\Toolkit\Services\ServerKind;
use Simplify\Toolkit\Services\ServerSoftware;
use Simplify\Toolkit\Services\SettingsSections;
use Simplify\Toolkit\Services\Software;
use Simplify\Toolkit\Services\ToolkitProblems;
use Simplify\Toolkit\Services\Web;
use Simplify\Toolkit\ToolkitAddon;

use function Livewire\on;
use function Livewire\store;

define('LARAVEL_START', microtime(true));
require getcwd().'/vendor/autoload.php';

/**
 * A fresh panel. Filament keeps the current panel for the whole process, so a page of another panel opened after it
 * fails with "Plugin [global-search-modal] is not registered"; every page visit gets its own application.
 */
function boot(): Application
{
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    // Laravel's console bootstrap turns an uncaught error into output with exit code 0, so every error fails here.
    set_exception_handler(function (Throwable $e): void {
        echo 'FAIL outside a step: '.get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
        exit(1);
    });

    return $app;
}
boot();

$failed = false;
function step(string $what, callable $run): void
{
    global $failed;
    try {
        $run();
        $GLOBALS['passed']++;
        echo "PASS $what\n";
    } catch (Throwable $e) {
        $failed = true;
        echo "FAIL $what: ".get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
    }
}

function visit(User $user, string $url): TestResponse
{
    $client = new class(boot())
    {
        use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

        public function __construct(public $app) {}
    };

    return $client->actingAs($user)->get($url);
}

/** Wings stand-in: files live in memory. */
class FakeFiles extends DaemonFileRepository
{
    /** @var array<string, string> */
    public static array $files = [];

    public function getContent(string $path, ?int $notLargerThan = null): string
    {
        return self::$files[$path] ?? throw new FileNotFoundException($path);
    }

    public function putContent(string $path, string $content): Response
    {
        self::$files[$path] = $content;

        return new Response(new Psr7Response(204));
    }

    public function deleteFiles(?string $root, array $files): Response
    {
        foreach ($files as $file) {
            unset(self::$files[rtrim((string) $root, '/').'/'.$file]);
        }

        return new Response(new Psr7Response(204));
    }

    public function getDirectory(string $path): array
    {
        $path = '/'.trim($path, '/');
        $entries = [];
        foreach (self::$files as $name => $content) {
            if (dirname($name) === $path) {
                $entries[] = ['name' => basename($name), 'file' => true, 'size' => strlen($content), 'modified' => now()->addMinute()->toIso8601String()];
            }
        }

        return $entries;
    }

    public function createDirectory(string $name, string $path): Response
    {
        return new Response(new Psr7Response(204));
    }

    public function renameFiles(?string $root, array $files): Response
    {
        $root = rtrim('/'.trim((string) $root, '/'), '/');
        foreach ($files as $move) {
            self::$files[$root.'/'.$move['to']] = self::$files[$root.'/'.$move['from']] ?? throw new RuntimeException('no '.$move['from']);
            unset(self::$files[$root.'/'.$move['from']]);
        }

        return new Response(new Psr7Response(204));
    }

    public function pull(string $url, ?string $directory, array $params = []): Response
    {
        self::$files[rtrim((string) $directory, '/').'/'.$params['filename']] = 'downloaded from '.$url;

        return new Response(new Psr7Response(204));
    }
}

/** The plugin site or Wings breaks off the download, or the download is there and cannot get its name. */
final class BrokenDownload extends FakeFiles
{
    public static string $at = 'pull';

    public function pull(string $url, ?string $directory, array $params = []): Response
    {
        parent::pull($url, $directory, $params);

        return self::$at === 'pull' ? throw new RuntimeException('the download broke off') : new Response(new Psr7Response(204));
    }

    public function renameFiles(?string $root, array $files): Response
    {
        if (self::$at === 'rename' && str_ends_with($files[0]['from'], '.part')) {
            throw new RuntimeException('the new file cannot get its name');
        }

        return parent::renameFiles($root, $files);
    }
}

/** Wings that cannot be reached when a file is written. */
final class OfflineFiles extends FakeFiles
{
    public function putContent(string $path, string $content): Response
    {
        throw new RuntimeException('Wings is offline');
    }
}

/** A node that does not answer at all: nothing can be read either. */
final class UnreachableFiles extends FakeFiles
{
    public function getContent(string $path, ?int $notLargerThan = null): string
    {
        throw new RuntimeException('Wings is offline');
    }
}

$passed = 0;

$admin = User::where('email', 'smoke-mods@example.com')->first()
    ?? User::factory()->create(['email' => 'smoke-mods@example.com']);
$admin->syncRoles(Role::getRootAdmin());

step('the add-on is tagged for Simplify without loading its class', function () {
    $tags = (fn () => $this->tags['simplify.addons'] ?? [])->call(app());
    if (! in_array(ToolkitAddon::class, $tags, true)) {
        throw new RuntimeException('ToolkitAddon is not tagged: '.json_encode($tags));
    }
});
step('the translations load', function () {
    if (__('simplify-toolkit::toolkit.addon.description') === 'simplify-toolkit::toolkit.addon.description') {
        throw new RuntimeException('the text was not found');
    }
});
step('a server is classified', function () use ($admin) {
    $server = Server::query()->first() ?? Server::factory()->create(['owner_id' => $admin->id]);
    $kind = ServerKind::forServer($server);
    if (! is_bool($kind['minecraft'])) {
        throw new RuntimeException('unexpected result: '.json_encode($kind));
    }
});
step('the admin settings page renders', function () use ($admin) {
    $url = ToolkitSettings::getUrl(panel: 'admin');
    $response = visit($admin, $url);
    if ($response->getStatusCode() !== 200 || ! str_contains($response->getContent(), e(__('simplify-toolkit::settings.no_key')))) {
        throw new RuntimeException('HTTP '.$response->getStatusCode().' at '.$url.($response->exception ? ': '.$response->exception->getMessage() : ''));
    }
    // With Simplify the admin page never scrolls: its form gets the window's height and scrolls inside (style audit laag1366).
    // Livewire puts its own attributes on the form's root element first.
    if (! str_contains($response->getContent(), 'class="s-fit"') || ! str_contains($response->getContent(), 'data-simplify-unsaved="data,eggCounts,eggEdits" data-simplify-save="save"')) {
        throw new RuntimeException('the settings are not marked s-fit and unsaved-changes');
    }
});
step('the settings are one form, for Simplify settings › Add-ons and for Toolkit\'s own page', function () use ($admin) {
    if (! class_exists(Addon::class)) {
        require dirname(__DIR__).'/fixtures/Addon.php';
        require dirname(__DIR__).'/fixtures/Button.php';
    }
    if ((new ToolkitAddon)->settingsForm() !== ToolkitSettingsForm::class) {
        throw new RuntimeException('Simplify does not get the settings form');
    }
    // With Simplify's settings sections (add-on API 8) the page leaves the menu; without them it stays.
    if (ToolkitSettings::shouldRegisterNavigation() === method_exists(Addon::class, 'settingsForm')) {
        throw new RuntimeException('the settings page is in the menu next to its section, or missing without it');
    }
    $form = Livewire::actingAs($admin)->test(ToolkitSettingsForm::class)
        ->set('data.backups.every_minutes', 480)->set('data.backups.keep', 4)->call('save');
    $plan = AutomaticBackups::panel();
    if ($form->errors()->isNotEmpty() || $plan->every_minutes !== 480 || $plan->keep !== 4) {
        throw new RuntimeException('the form did not save: '.json_encode([$form->errors()->toArray(), $plan->every_minutes, $plan->keep]));
    }
    AutomaticBackups::save(null, ['enabled' => true, 'every_minutes' => 360, 'keep' => 2, 'only_when_used' => true]);
});
$paper = Server::factory()->create([
    'owner_id' => $admin->id,
    'egg_id' => Egg::factory()->create(['name' => 'Paper', 'features' => ['eula', 'java_version']])->id,
]);
step('the Settings page renders while Wings is offline', function () use ($admin, $paper) {
    $url = ServerSettings::getUrl(panel: 'server', tenant: $paper);
    $response = visit($admin, $url);
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException('HTTP '.$response->getStatusCode().' at '.$url.($response->exception ? ': '.$response->exception->getMessage() : ''));
    }
    if (! str_contains($response->getContent(), e(__('simplify-toolkit::minecraft.unreachable')))) {
        throw new RuntimeException('the page does not say the files cannot be reached');
    }
    // No autosave: Simplify keeps the changes until Save, and asks before leaving (P-38).
    if (! str_contains($response->getContent(), '<form wire:submit="save" data-simplify-unsaved="data"')) {
        throw new RuntimeException('the Settings form is not marked for unsaved changes');
    }
});
step('saving changes only the chosen lines of server.properties', function () use ($admin, $paper) {
    app()->bind(DaemonFileRepository::class, FakeFiles::class);
    FakeFiles::$files = ['/server.properties' => "#Minecraft server properties\nmax-players=20\ndifficulty=easy\nlevel-seed=oak\n"];
    Filament::setCurrentPanel(Filament::getPanel('server'));
    Filament::setTenant($paper);
    Livewire::actingAs($admin)->test(ServerSettings::class)
        ->assertSet('data.game.max_players', 20)
        ->set('data.game.max_players', 42)->set('data.game.difficulty', 'hard')->set('data.game.motd', '§aHello')
        ->call('save')->assertHasNoErrors()
        ->call('acceptEula');
    $file = FakeFiles::$files['/server.properties'];
    foreach (['max-players=42', 'difficulty=hard', 'motd=\\u00a7aHello', 'level-seed=oak', '#Minecraft server properties'] as $line) {
        if (! str_contains($file, $line)) {
            throw new RuntimeException("missing $line in: $file");
        }
    }
    if (trim(FakeFiles::$files['/eula.txt'] ?? '') !== 'eula=true') {
        throw new RuntimeException('the EULA was not accepted');
    }
    // A save that does not reach the files keeps Simplify's "Changes made" bar: the error bag tells it so (P-38).
    app()->bind(DaemonFileRepository::class, OfflineFiles::class);
    Livewire::actingAs($admin)->test(ServerSettings::class)->set('data.game.max_players', 7)->call('save')->assertHasErrors('data');
    app()->bind(DaemonFileRepository::class, FakeFiles::class);
});
step('the MOTD editor brings its script as a Livewire asset, and the Plugins and Settings pages keep to the width of the screen (TK-B4, TK-B6, TK-B7)', function () use ($admin, $paper) {
    Filament::setCurrentPanel(Filament::getPanel('server'));
    Filament::setTenant($paper);
    // Livewire's test forgets the assets of a page once it is rendered, so they are collected while it renders.
    $assets = '';
    $forget = on('dehydrate', function ($component) use (&$assets) {
        $assets .= implode('', store($component)->get('assets', [])).implode('', SupportScriptsAndAssets::$nonLivewireAssets);
    });
    $html = Livewire::actingAs($admin)->test(ServerSettings::class)->html();
    $forget();
    if (! str_contains($html, 'simplifyMotdEditor(')) {
        throw new RuntimeException('the Settings page has no MOTD editor');
    }
    // Livewire does not run a <script> that arrives in the HTML of an update (a step of the Server Maker); its assets
    // load once per page, before the update is shown.
    if (str_contains($html, 'window.simplifyMotdEditor = function')) {
        throw new RuntimeException('the script of the MOTD editor is a bare <script> in the component again');
    }
    if (! str_contains($assets, 'window.simplifyMotdEditor = function')) {
        throw new RuntimeException('the script of the MOTD editor is not among the Livewire assets of the page');
    }
    // One column that cannot grow past the page: a long plugin name pushed the Install buttons off a phone's screen.
    $css = view('simplify-toolkit::assets.pages-css')->render();
    if (! str_contains($css, '.tk-columns { display: grid; grid-template-columns: minmax(0, 1fr);')) {
        throw new RuntimeException('the columns of the Plugins page can grow wider than the screen again');
    }
    // The same for a section without a card on the Settings page: its one column grew as wide as its description.
    if (! str_contains($css, '.tk-settings .fi-section.fi-section-not-contained { grid-template-columns: minmax(0, 1fr); }')) {
        throw new RuntimeException('a section of the Settings page can grow wider than the screen again');
    }
});
step('the server icon shows and can be removed', function () use ($admin) {
    $picture = imagecreatetruecolor(64, 64);
    ob_start();
    imagepng($picture);
    FakeFiles::$files['/server-icon.png'] = (string) ob_get_clean();
    $page = Livewire::actingAs($admin)->test(ServerSettings::class);
    if (! str_starts_with((string) $page->get('icon'), 'data:image/png;base64,')) {
        throw new RuntimeException('the icon is not shown');
    }
    $page->call('removeIcon')->assertSet('icon', '');
    if (isset(FakeFiles::$files['/server-icon.png'])) {
        throw new RuntimeException('the icon was not removed');
    }
});
step('Settings saves the name, a start variable and an add-on section, only what changed, with Pelican\'s checks', function () use ($admin, $paper) {
    $variable = EggVariable::query()->create([
        'egg_id' => $paper->egg_id, 'name' => 'Server jar file', 'description' => 'The jar to start', 'env_variable' => 'SERVER_JARFILE',
        'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string', 'max:40'], 'sort' => 1,
    ]);
    $handled = EggVariable::query()->create([
        'egg_id' => $paper->egg_id, 'name' => 'Build', 'description' => 'Handled by an add-on', 'env_variable' => 'BUILD_NUMBER',
        'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string'], 'sort' => 2,
    ]);
    $source = new class
    {
        /** @var list<array<string, mixed>> */
        public static array $saved = [];

        public function serverSettingsKey(): string
        {
            return 'smoke-addon';
        }

        public function serverSettingsSections(Server $server): array
        {
            return [Section::make('Smoke section')->icon('tabler-flask')->schema([TextInput::make('speed')])];
        }

        public function serverSettingsFill(Server $server): array
        {
            return ['speed' => 'slow'];
        }

        public function serverSettingsSave(Server $server, array $state): bool
        {
            self::$saved[] = $state;

            return true;
        }

        public function serverSettingsVariables(Server $server): array
        {
            return ['BUILD_NUMBER'];
        }
    };
    // The server keeps the egg's variables it loaded before; read them again.
    $paper->refresh();
    app()->instance('smoke.settings-source', $source);
    app()->tag(['smoke.settings-source'], SettingsSections::TAG);
    Filament::setCurrentPanel(Filament::getPanel('server'));
    Filament::setTenant($paper);
    try {
        $page = Livewire::actingAs($admin)->test(ServerSettings::class)->assertSet('data.sections.smoke-addon.speed', 'slow');
        $items = (array) $page->get('data.startup.variables');
        if (array_column($items, 'env_variable') !== ['SERVER_JARFILE']) {
            throw new RuntimeException('the start variables are not the ones left to Startup: '.json_encode($items));
        }
        $key = array_key_first($items);
        if (! in_array('Smoke section', array_column($page->instance()->contents(), 'label'), true)) {
            throw new RuntimeException('the add-on section is not in the list of sections');
        }
        // A value the egg's rules refuse is not saved, and the changes stay unsaved.
        $page->set("data.startup.variables.$key.variable_value", str_repeat('x', 50))->call('save')->assertHasErrors();
        $page->set("data.startup.variables.$key.variable_value", 'paper.jar')->set('data.server.name', 'Renamed by Settings')->call('save')->assertHasNoErrors();
        $paper->refresh();
        $value = ServerVariable::query()->where('server_id', $paper->id)->where('variable_id', $variable->id)->value('variable_value');
        if ($paper->name !== 'Renamed by Settings' || $value !== 'paper.jar') {
            throw new RuntimeException('not saved: '.json_encode([$paper->name, $value]));
        }
        if ($source::$saved !== []) {
            throw new RuntimeException('an unchanged add-on section was saved');
        }
        $page->set('data.sections.smoke-addon.speed', 'fast')->call('save')->assertHasNoErrors();
        if ($source::$saved !== [['speed' => 'fast']]) {
            throw new RuntimeException('the add-on section got: '.json_encode($source::$saved));
        }
        // With Simplify (add-on API 9) Pelican's own pages leave the menu while this page can be opened.
        if ((new ToolkitAddon)->replacedServerPages() !== ['App\\Filament\\Server\\Pages\\Settings', 'App\\Filament\\Server\\Pages\\Startup']) {
            throw new RuntimeException('Pelican\'s pages are not named as replaced');
        }
    } finally {
        ServerVariable::query()->where('server_id', $paper->id)->delete();
        $handled->delete();
        $variable->delete();
        $paper->refresh();
    }
});
step('the Players page lists whitelist, operators and bans from their files', function () use ($admin) {
    FakeFiles::$files['/whitelist.json'] = json_encode([['uuid' => 'a1', 'name' => 'Steve'], ['name' => 'bad name!']]);
    FakeFiles::$files['/ops.json'] = json_encode([['uuid' => 'b2', 'name' => 'Alex', 'level' => 4]]);
    $page = Livewire::actingAs($admin)->test(Players::class)->call('load')->assertSet('unreachable', false)->assertSet('running', false);
    $lists = $page->get('lists');
    if (array_column($lists['whitelist'], 'name') !== ['Steve'] || array_column($lists['operators'], 'name') !== ['Alex'] || $lists['banned'] !== []) {
        throw new RuntimeException('lists: '.json_encode($lists));
    }
    // A head that does not load gives way to the user icon underneath (style audit: no broken images).
    $page->assertSee(__('simplify-toolkit::players.offline'))->assertSeeHtml('tk-face')->assertSeeHtml('x-on:error="$el.remove()"');
    // A long whitelist scrolls inside its own box instead of running over Operators and Banned players (B9, 1.2.1).
    $page->assertSeeHtml('class="tk-side is-lists"');
    if (! str_contains(view('simplify-toolkit::assets.pages-css')->render(), '.tk-side.is-lists > .fi-section > .fi-section-content-ctn { flex: 1; min-height: 0; overflow-y: auto;')) {
        throw new RuntimeException('the lists on the Players page no longer scroll inside their own box');
    }
});
step('only OP, kick and ban ask first on the Players page; the other commands run at once (TK-B5)', function () use ($admin) {
    $page = Livewire::actingAs($admin)->test(Players::class)->set('name', 'Steve');
    foreach (['whitelist' => false, 'unwhitelist' => false, 'deop' => false, 'unban' => false, 'op' => true, 'kick' => true, 'ban' => true] as $command => $asks) {
        $action = $page->instance()->playerAction()->livewire($page->instance())->arguments(['do' => $command]);
        if ($action->shouldOpenModal() !== $asks) {
            throw new RuntimeException($command.($asks ? ' does not ask first' : ' asks first, with the text of another command'));
        }
    }
});
step('a saved change leaves a restart reminder on the card until it is dismissed', function () use ($admin, $paper) {
    cache()->put("servers.$paper->uuid.status", ContainerStatus::Running, 60);
    Livewire::actingAs($admin)->test(ServerSettings::class)->set('data.game.max_players', 24)->call('save')->assertHasNoErrors();
    // The card's badge reads the same reminder (ToolkitAddon::tileBadges, checked with Simplify further on).
    if (RestartReminder::get($paper) === null) {
        throw new RuntimeException('no reminder after saving: '.json_encode(RestartReminder::get($paper)));
    }
    RestartReminder::plan($paper, 15);
    if ((RestartReminder::get($paper)['at'] ?? 0) < time() + 14 * 60) {
        throw new RuntimeException('the restart was not planned');
    }
    RestartReminder::forget($paper);
    if (RestartReminder::get($paper) !== null) {
        throw new RuntimeException('the reminder stayed');
    }
    cache()->forget("servers.$paper->uuid.status");
});
step('a server that is off or never started shows no Restart needed after a change (TK-B23)', function () use ($admin, $paper) {
    // Stable check 13-12: a server that was never started showed an orange Restart needed and Restart now; it loads
    // the change when it starts.
    cache()->put("servers.$paper->uuid.status", ContainerStatus::Offline, 60);
    try {
        session()->forget('filament.notifications');
        Livewire::actingAs($admin)->test(ServerSettings::class)->set('data.game.max_players', 23)->call('save')->assertHasNoErrors();
        if (RestartReminder::get($paper) !== null) {
            throw new RuntimeException('a reminder for a server that is off');
        }
        $notes = json_encode(session('filament.notifications', []));
        if (str_contains((string) $notes, 'simplify-toolkit-restart')) {
            throw new RuntimeException('Restart now offered for a server that is off');
        }
    } finally {
        cache()->forget("servers.$paper->uuid.status");
        RestartReminder::forget($paper);
    }
});
step("the choices in the menus of the Settings page show their text, also with Pelican's icon buttons (TK-B8)", function () use ($admin, $paper) {
    // Pelican makes every action an icon button for people with that button style (its default): in a menu that left
    // six icons without a word. The reminder makes the Restart needed menu show; it is only there while the server runs.
    cache()->put("servers.$paper->uuid.status", ContainerStatus::Running, 60);
    RestartReminder::mark($paper);
    try {
        $html = Livewire::actingAs($admin)->test(ServerSettings::class)->html();
    } finally {
        RestartReminder::forget($paper);
        cache()->forget("servers.$paper->uuid.status");
    }
    foreach (['restart.now', 'restart.dismiss', 'toolkit.settings_page.copy_id'] as $key) {
        if (! preg_match('/fi-dropdown-list-item-label[^>]*>\s*'.preg_quote(e(__('simplify-toolkit::'.$key)), '/').'\s*</', $html)) {
            throw new RuntimeException('a choice in a menu of the Settings page has no text: '.$key);
        }
    }
});
step('while the files cannot be reached the MOTD editor is switched off as well, and Save says nothing was saved (TK-B9)', function () use ($admin) {
    app()->bind(DaemonFileRepository::class, UnreachableFiles::class);
    try {
        $page = Livewire::actingAs($admin)->test(ServerSettings::class);
        if (! $page->get('unreachable')) {
            throw new RuntimeException('the page does not see that the files cannot be reached');
        }
        // The other fields are switched off by Filament; the editor is Toolkit's own and stayed open for typing.
        if (! preg_match('/class="tk-motd"[^>]*\sinert\s/', $page->html())) {
            throw new RuntimeException('the MOTD editor is still open while the files cannot be reached');
        }
        $page->set('data.game.motd', 'Changed while offline')->call('save')->assertHasErrors('data');
        try {
            $page->assertNotified(__('simplify-toolkit::minecraft.not_saved'));
        } catch (Throwable) {
            throw new RuntimeException('Save says nothing when the Minecraft part cannot be saved');
        }
    } finally {
        app()->bind(DaemonFileRepository::class, FakeFiles::class);
    }
});
step('a file saved in the file manager of a running Minecraft server leaves the restart reminder, as in 0.7.0', function () use ($admin, $paper) {
    Filament::setTenant($paper);
    $status = "servers.$paper->uuid.status";
    cache()->put($status, ContainerStatus::Running, 60);
    try {
        Activity::event('server:file.write')->property('file', '/plugins/Essentials/config.yml')->log();
        if (RestartReminder::get($paper) === null) {
            throw new RuntimeException('no reminder after saving a file');
        }
        RestartReminder::forget($paper);
        // The Settings page writes files too, and says so itself: no second notice. The notice above is still in
        // the session, so that one goes first.
        session()->forget('filament.notifications');
        Livewire::actingAs($admin)->test(ServerSettings::class)->set('data.game.max_players', 25)->call('save')->assertNotNotified(__('simplify-toolkit::restart.file_saved'));
        RestartReminder::forget($paper);
        cache()->put($status, ContainerStatus::Offline, 60);
        Activity::event('server:file.write')->property('file', '/plugins/Essentials/config.yml')->log();
        if (RestartReminder::get($paper) !== null) {
            throw new RuntimeException('a reminder for a server that is not running');
        }
    } finally {
        cache()->forget($status);
        RestartReminder::forget($paper);
    }
});
step('automatic backups: new servers get the panel plan, root admins change it', function () use ($admin, $paper) {
    if (! AutomaticBackups::for($paper)->exists || ! AutomaticBackups::for($paper)->enabled) {
        throw new RuntimeException('the new server has no plan');
    }
    $paper->forceFill(['backup_limit' => 3])->save();
    Livewire::actingAs($admin)->test(Backups::class)
        ->set('data.every_minutes', 720)->set('data.keep', 3)->call('save')->assertHasNoErrors()
        ->assertSee(Backups::summary(['enabled' => true, 'every_minutes' => 720, 'keep' => 3, 'only_when_used' => true]));
    if (AutomaticBackups::for($paper)->every_minutes !== 720) {
        throw new RuntimeException('the plan was not saved');
    }
    // TK-B32: closed with Pelican's own Backups and Schedules while the server is suspended.
    Filament::setTenant($paper);
    if (! Backups::canAccess()) {
        throw new RuntimeException('the page is closed on a server that works');
    }
    $paper->forceFill(['status' => 'suspended'])->saveQuietly();
    try {
        if (Backups::canAccess()) {
            throw new RuntimeException('the page is open on a suspended server');
        }
    } finally {
        $paper->forceFill(['status' => null])->saveQuietly();
    }
    // TK-B33: the line that says they are paused names the page with the switch, for who can change it.
    AutomaticBackups::save(null, [...AutomaticBackups::panel()->only(['enabled', 'every_minutes', 'keep', 'only_when_used']), 'enabled' => false]);
    Livewire::actingAs($admin)->test(Backups::class)->assertSee(Backups::defaultsPlace());
    AutomaticBackups::save(null, [...AutomaticBackups::panel()->only(['enabled', 'every_minutes', 'keep', 'only_when_used']), 'enabled' => true]);
});
step('other games have Settings without a Minecraft section, and no Players page', function () use ($admin) {
    $rust = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => Egg::factory()->create(['name' => 'Rust', 'features' => []])->id]);
    Filament::setTenant($rust);
    if (! ServerSettings::canAccess() || Players::canAccess()) {
        throw new RuntimeException('Rust has no Settings page, or a Players page');
    }
    $contents = array_column(Livewire::actingAs($admin)->test(ServerSettings::class)->instance()->contents(), 'id');
    if (in_array('settings-minecraft', $contents, true) || ! in_array('settings-startup', $contents, true)) {
        throw new RuntimeException('sections for Rust: '.json_encode($contents));
    }
});
step('quick commands come with the console of a Minecraft server, and not with other games', function () use ($admin, $paper) {
    auth()->setUser($admin);
    Filament::setCurrentPanel(Filament::getPanel('server'));
    Filament::setTenant($paper);
    $html = (string) FilamentView::renderHook(PanelsRenderHook::CONTENT_END, scopes: Console::class);
    if (! str_contains($html, 'tk-quick-commands') || ! str_contains($html, 'time set day')) {
        throw new RuntimeException('no quick commands on the console of a Minecraft server');
    }
    $rust = Server::query()->whereHas('egg', fn ($egg) => $egg->where('name', 'Rust'))->firstOrFail();
    Filament::setTenant($rust);
    if (str_contains((string) FilamentView::renderHook(PanelsRenderHook::CONTENT_END, scopes: Console::class), 'tk-quick-commands')) {
        throw new RuntimeException('quick commands on the console of Rust');
    }
});
// The plugin sites answer from here, so the steps below need no network.
Web::$transport = fn (string $url, array $headers = []) => json_encode(match (true) {
    str_contains($url, 'api.curseforge.com/v1/games/432') => ($headers['x-api-key'] ?? '') === 'good-key' ? ['data' => ['id' => 432]] : null,
    str_contains($url, 'api.modrinth.com/v2/search') => ['hits' => [
        ['project_id' => 'AAAA1111', 'title' => 'Smoke Edit', 'description' => 'Edits', 'author' => 'Smoke', 'downloads' => 5, 'slug' => 'smoke-edit', 'project_type' => 'plugin', 'versions' => ['1.21.4']],
    ]],
    str_contains($url, 'api.modrinth.com/v2/project/AAAA1111/version') => [
        ['id' => 'ver1', 'version_number' => '1.0', 'version_type' => 'release', 'game_versions' => ['1.21.4'], 'loaders' => ['paper'],
            'files' => [['filename' => 'SmokeEdit-1.0.jar', 'url' => 'https://cdn.modrinth.com/data/AAAA1111/SmokeEdit-1.0.jar', 'primary' => true]]],
    ],
    default => null,
});
step('the Plugins page finds plugins for the version the server runs', function () use ($admin, $paper) {
    FakeFiles::$files = [
        '/version_history.json' => '{"currentVersion":"git-Paper-100 (MC: 1.21.4)"}',
        '/plugins/Chunky-1.4.jar' => 'jar',
    ];
    Filament::setTenant($paper);
    // The page opens with its boxes only; load() (wire:init) fills them.
    $page = Livewire::actingAs($admin)->test(Packages::class)->assertSet('loaded', false)->assertSee('tk-skeleton')
        ->call('load')->assertSet('loaded', true)
        ->assertSet('context.loader', 'paper')->assertSet('context.minecraft', '1.21.4')->assertSet('unreachable', false)
        ->assertSee('Smoke Edit')->assertSee('Chunky');
    if (count($page->get('installed')) !== 1) {
        throw new RuntimeException('installed: '.json_encode($page->get('installed')));
    }
    // On a phone the button in a box's head goes under the title (style audit phone390).
    if (! str_contains(view('simplify-toolkit::assets.pages-css')->render(), '.tk-columns :is(.fi-section-header, .fi-section-header-content):has(> .fi-section-header-after-ctn) { flex-wrap: wrap; }')) {
        throw new RuntimeException('the phone rule for buttons in a box\'s head is missing');
    }
});
step('the search can be limited to one site, as in 0.7.0', function () use ($admin) {
    $sites = Web::$transport;
    $asked = [];
    Web::$transport = function (string $url, array $headers = []) use (&$asked, $sites) {
        $asked[] = $url;

        return $sites($url, $headers);
    };
    try {
        $page = Livewire::actingAs($admin)->test(Packages::class)->call('load')->assertSee('All sites')->assertSee('Hangar')->assertSee('Smoke Edit');
        $asked = [];
        $page->set('site', 'hangar')->assertDontSee('Smoke Edit');
        if ($asked === [] || array_filter($asked, fn (string $url) => ! str_contains($url, 'hangar')) !== []) {
            throw new RuntimeException('not only Hangar was asked: '.json_encode($asked));
        }
        $page->set('site', 'nowhere')->assertSet('site', '')->assertSee('Smoke Edit');
    } finally {
        Web::$transport = $sites;
    }
});
step('installing, switching off and removing a plugin goes through Wings', function () use ($admin, $paper) {
    $page = Livewire::actingAs($admin)->test(Packages::class)->call('load')
        ->callAction('install', arguments: ['key' => 'modrinth:AAAA1111', 'fits' => true]);
    if (! isset(FakeFiles::$files['/plugins/SmokeEdit-1.0.jar']) || ! Package::query()->where('server_id', $paper->id)->where('key', 'modrinth:AAAA1111')->exists()) {
        throw new RuntimeException('not installed: '.json_encode(array_keys(FakeFiles::$files)));
    }
    $page->callAction('toggle', arguments: ['file' => 'SmokeEdit-1.0.jar', 'enabled' => true]);
    if (! isset(FakeFiles::$files['/plugins/SmokeEdit-1.0.jar.disabled'])) {
        throw new RuntimeException('not switched off: '.json_encode(array_keys(FakeFiles::$files)));
    }
    $page->callAction('remove', arguments: ['file' => 'SmokeEdit-1.0.jar.disabled']);
    $backups = array_filter(array_keys(FakeFiles::$files), fn (string $name) => str_starts_with($name, '/.simplify-toolkit-backups/'));
    if (isset(FakeFiles::$files['/plugins/SmokeEdit-1.0.jar.disabled']) || count($backups) !== 1 || Package::query()->where('server_id', $paper->id)->exists()) {
        throw new RuntimeException('not removed to the backup folder: '.json_encode(array_keys(FakeFiles::$files)));
    }
});
step('Install asks first only for a release that is not made for the server\'s version (TK-B5)', function () use ($admin) {
    $page = Livewire::actingAs($admin)->test(Packages::class)->call('load');
    $install = fn (bool $fits) => $page->instance()->installAction()->livewire($page->instance())->arguments(['key' => 'modrinth:AAAA1111', 'fits' => $fits]);
    if ($install(true)->shouldOpenModal()) {
        throw new RuntimeException('a release that fits asks "Install anyway" before it installs');
    }
    $anyway = $install(false);
    if (! $anyway->shouldOpenModal() || (string) $anyway->getModalSubmitActionLabel() !== __('simplify-toolkit::packages.install_anyway')) {
        throw new RuntimeException('a release for another version does not ask first with an "Install anyway" button');
    }
});
step('updating a plugin installs its newest release, and asks first when that is for another version', function () use ($admin, $paper) {
    $sites = Web::$transport;
    $release = fn (string $version, string $minecraft) => ['id' => 'ver'.$version, 'version_number' => $version, 'version_type' => 'release', 'game_versions' => [$minecraft], 'loaders' => ['paper'],
        'files' => [['filename' => "SmokeEdit-$version.jar", 'url' => "https://cdn.modrinth.com/data/AAAA1111/SmokeEdit-$version.jar", 'primary' => true]]];
    $newest = null;
    Web::$transport = function (string $url, array $headers = []) use (&$newest, $sites) {
        return $newest !== null && str_contains($url, 'AAAA1111/version') ? json_encode([$newest]) : $sites($url, $headers);
    };
    try {
        $page = Livewire::actingAs($admin)->test(Packages::class)->call('load')
            ->callAction('install', arguments: ['key' => 'modrinth:AAAA1111', 'fits' => true])
            ->callAction('update', arguments: ['file' => 'SmokeEdit-1.0.jar', 'title' => 'Smoke Edit']);
        if (! isset(FakeFiles::$files['/plugins/SmokeEdit-1.0.jar'])) {
            throw new RuntimeException('the newest release was installed again');
        }
        $newest = $release('2.0', '1.21.4');
        $page->callAction('update', arguments: ['file' => 'SmokeEdit-1.0.jar', 'title' => 'Smoke Edit']);
        if (! isset(FakeFiles::$files['/plugins/SmokeEdit-2.0.jar']) || isset(FakeFiles::$files['/plugins/SmokeEdit-1.0.jar'])
            || Package::query()->where('server_id', $paper->id)->value('version') !== '2.0') {
            throw new RuntimeException('not updated: '.json_encode(array_keys(FakeFiles::$files)));
        }
        // Update selected (Jeroen 14-12): the ticked files get their newest release that fits; one only made for
        // another version is skipped and named, never installed without asking.
        $newest = $release('2.1', '1.21.4');
        $page->set('chosen', ['SmokeEdit-2.0.jar'])->callAction('updateSelected')->assertSet('chosen', []);
        if (! isset(FakeFiles::$files['/plugins/SmokeEdit-2.1.jar']) || isset(FakeFiles::$files['/plugins/SmokeEdit-2.0.jar'])) {
            throw new RuntimeException('Update selected did not update the ticked plugin: '.json_encode(array_keys(FakeFiles::$files)));
        }
        $newest = $release('3.0', '1.20.6');
        $page->set('chosen', ['SmokeEdit-2.1.jar'])->callAction('updateSelected');
        if (isset(FakeFiles::$files['/plugins/SmokeEdit-3.0.jar']) || ! isset(FakeFiles::$files['/plugins/SmokeEdit-2.1.jar'])) {
            throw new RuntimeException('Update selected installed a release for another version without asking');
        }
        $plans = [
            ServerPackages::plan(null, 'x'),
            ServerPackages::plan(['installable' => true, 'version_id' => 'a', 'fits' => true], 'a'),
            ServerPackages::plan(['installable' => true, 'version_id' => 'b', 'fits' => true], 'a'),
            ServerPackages::plan(['installable' => true, 'version_id' => 'b', 'fits' => false], 'a'),
            ServerPackages::plan(['installable' => false, 'version_id' => 'b', 'fits' => true], 'a'),
        ];
        if ($plans !== ['failed', 'current', 'update', 'skipped', 'failed']) {
            throw new RuntimeException('Update all plans wrong: '.json_encode($plans));
        }
        $page->callAction('update', arguments: ['file' => 'SmokeEdit-2.1.jar', 'title' => 'Smoke Edit'])->assertActionMounted('updateAnyway');
        if (isset(FakeFiles::$files['/plugins/SmokeEdit-3.0.jar'])) {
            throw new RuntimeException('a release for another version was installed without asking');
        }
        $page->callMountedAction();
        if (! isset(FakeFiles::$files['/plugins/SmokeEdit-3.0.jar'])) {
            throw new RuntimeException('Update anyway did not install: '.json_encode(array_keys(FakeFiles::$files)));
        }
        $page->callAction('remove', arguments: ['file' => 'SmokeEdit-3.0.jar']);
    } finally {
        Web::$transport = $sites;
    }
});
step('a download that fails leaves the plugin that was there in use (TK-B31)', function () use ($admin, $paper) {
    $sites = Web::$transport;
    $files = FakeFiles::$files;
    Livewire::actingAs($admin)->test(Packages::class)->call('load')->callAction('install', arguments: ['key' => 'modrinth:AAAA1111', 'fits' => true]);
    app()->bind(DaemonFileRepository::class, BrokenDownload::class);
    try {
        // A new version under another name, and one that keeps the name.
        foreach (['SmokeEdit-9.0.jar', 'SmokeEdit-1.0.jar'] as $name) {
            Web::$transport = fn (string $url, array $headers = []) => str_contains($url, 'AAAA1111/version') ? json_encode([[
                'id' => 'ver9', 'version_number' => '9.0', 'version_type' => 'release', 'game_versions' => ['1.21.4'], 'loaders' => ['paper'],
                'files' => [['filename' => $name, 'url' => 'https://cdn.modrinth.com/data/AAAA1111/new.jar', 'primary' => true]],
            ]]) : $sites($url, $headers);
            foreach (['pull', 'rename'] as BrokenDownload::$at) {
                $thrown = false;
                try {
                    ServerPackages::for($paper->fresh())->install('modrinth:AAAA1111', false);
                } catch (RuntimeException) {
                    $thrown = true;
                }
                $there = array_values(array_filter(array_keys(FakeFiles::$files), fn (string $file) => str_starts_with($file, '/plugins/SmokeEdit')));
                if (! $thrown || $there !== ['/plugins/SmokeEdit-1.0.jar'] || ! str_ends_with(FakeFiles::$files[$there[0]], 'SmokeEdit-1.0.jar')
                    || Package::query()->where('server_id', $paper->id)->value('version') !== '1.0') {
                    throw new RuntimeException("$name, ".BrokenDownload::$at.' fails: '.json_encode([$thrown, FakeFiles::$files]));
                }
            }
        }
    } finally {
        app()->bind(DaemonFileRepository::class, FakeFiles::class);
        Web::$transport = $sites;
        Package::query()->where('server_id', $paper->id)->delete();
        FakeFiles::$files = $files;
    }
});
step('a plugin that fails on the next start is switched off with its log line', function () use ($admin, $paper) {
    $page = Livewire::actingAs($admin)->test(Packages::class)->call('load')
        ->callAction('install', arguments: ['key' => 'modrinth:AAAA1111', 'fits' => true])
        ->assertSet('watching', true);
    FakeFiles::$files['/logs/latest.log'] = "[12:00:01 INFO]: Starting\n[12:00:02 ERROR]: Could not load 'plugins/SmokeEdit-1.0.jar' in folder 'plugins'\n[12:00:03 INFO]: Done (2.0s)!\n";
    $page->call('checkStart')->assertSet('watching', false);
    $package = Package::query()->where('server_id', $paper->id)->where('key', 'modrinth:AAAA1111')->firstOrFail();
    if (! isset(FakeFiles::$files['/plugins/SmokeEdit-1.0.jar.disabled']) || ! str_starts_with($package->off_reason, 'Could not load') || count((array) $package->off_lines) < 2) {
        throw new RuntimeException('not switched off: '.json_encode([array_keys(FakeFiles::$files), $package->off_reason]));
    }
    $page->callAction('toggle', arguments: ['file' => 'SmokeEdit-1.0.jar.disabled', 'enabled' => false]);
    if ($package->refresh()->off_reason !== '' || $package->watch_since === null) {
        throw new RuntimeException('switching it on again does not watch it again');
    }
});
step('a switched-off plugin gets Simplify Explain\'s question button with its saved log lines', function () use ($admin, $paper) {
    $package = Package::query()->where('server_id', $paper->id)->where('key', 'modrinth:AAAA1111')->firstOrFail();
    // Not watched any more, so opening the page does not check the last start again.
    $package->update(['watch_since' => null, 'off_reason' => 'Could not load the plugin', 'off_lines' => ['[12:00:01 INFO]: Starting', '[12:00:02 ERROR]: Could not load the plugin']]);
    $id = ToolkitProblems::pluginOffId($package->id);
    // Stand-in for Simplify Explain: it renders a button in this render hook.
    FilamentView::registerRenderHook('simplify::problem.actions', fn (array $scopes): string => '<i data-smoke-problem="'.e(implode(' ', $scopes)).'"></i>');
    Filament::setTenant($paper);
    $html = Livewire::actingAs($admin)->test(Packages::class)->call('load')->html();
    if (! str_contains($html, 'data-smoke-problem="simplify-problem simplify-problem:'.$id.'"')) {
        throw new RuntimeException('no question button after the reason');
    }
    $tags = (fn () => $this->tags['simplify.problems'] ?? [])->call(app());
    if (! in_array(ToolkitProblems::class, $tags, true)) {
        throw new RuntimeException('the problem source is not tagged: '.json_encode($tags));
    }
    $source = app(ToolkitProblems::class);
    $stranger = User::factory()->create();
    $problem = $source->explainProblem($id, $admin);
    if (! $source->canExplainProblem($id, $admin) || ($problem['lines'] ?? null) !== $package->off_lines || ! str_contains($problem['title'] ?? '', $package->title)) {
        throw new RuntimeException('the source does not give the saved lines: '.json_encode($problem));
    }
    if ($source->canExplainProblem($id, $stranger) || $source->explainProblem($id, $stranger) !== null || $source->canExplainProblem('simplify-toolkit:plugin-off:x', $admin) || $source->canExplainProblem('simplify:install:'.$package->id, $admin)) {
        throw new RuntimeException('the source answers for another user or another id');
    }
    $package->update(['off_reason' => '', 'off_lines' => null]);
    if ($source->canExplainProblem($id, $admin)) {
        throw new RuntimeException('the source answers for a plugin that is on again');
    }
});
step('a modpack is one row in the installed list, and its mods only show when asked for', function () use ($admin) {
    $forge = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => Egg::factory()->create(['name' => 'Forge', 'features' => ['eula']])->id]);
    FakeFiles::$files = [
        '/modrinth.index.json' => json_encode(['formatVersion' => 1, 'game' => 'minecraft', 'name' => 'Smoke Pack', 'versionId' => '2.0']),
        '/mods/create-1.21.1-6.0.4.jar' => 'jar',
        '/mods/jei-1.21.1-19.0.jar' => 'jar',
    ];
    Filament::setTenant($forge);
    Livewire::actingAs($admin)->test(Packages::class)->call('load')
        ->assertSet('modpack.name', 'Smoke Pack')->assertSet('modpack.version', '2.0')->assertSee('Smoke Pack')
        ->assertDontSee('file-create-1.21.1-6.0.4.jar', false)
        ->set('showPack', true)->assertSee('file-create-1.21.1-6.0.4.jar', false)->assertSee('file-jei-1.21.1-19.0.jar', false);
});
step('Simplify Embed gets the software of Minecraft servers, and nothing for other games', function () use ($admin, $paper) {
    $answers = event('simplify.embed.server', [$paper, false]);
    if (! in_array(['game' => 'Minecraft', 'software' => 'Paper'], $answers, true)) {
        throw new RuntimeException('unexpected: '.json_encode($answers));
    }
    $rust = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => Egg::factory()->create(['name' => 'Rust', 'features' => []])->id]);
    if (array_filter(event('simplify.embed.server', [$rust, true])) !== [] || Software::label($rust) !== '' || Software::label($paper) !== 'Paper') {
        throw new RuntimeException('other games got Minecraft details');
    }
});
step('other Steam games show players on their card from Steam\'s server query, and nothing while they do not answer', function () use ($admin) {
    $egg = Egg::factory()->create(['name' => 'Valheim', 'features' => ['steam_disk_space']]);
    EggVariable::query()->create([
        'egg_id' => $egg->id, 'name' => 'App id', 'description' => 'Steam app id', 'env_variable' => 'SRCDS_APPID',
        'default_value' => '896660', 'user_viewable' => false, 'user_editable' => false, 'rules' => ['required', 'string'], 'sort' => 1,
    ]);
    $valheim = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
    $started = microtime(true);
    if (ServerInfo::for($valheim) !== [] || microtime(true) - $started > 3) {
        throw new RuntimeException('a game that does not answer gave details, or took too long');
    }
    if (Cache::get('simplify-toolkit.game-status.'.$valheim->uuid) !== []) {
        throw new RuntimeException('no answer is not kept, so every page would ask again');
    }
    Cache::put('simplify-toolkit.game-status.'.$valheim->uuid, ['players' => 2, 'max_players' => 10, 'version' => '0.219.16'], 30);
    $info = ServerInfo::for($valheim);
    if (($info['players'] ?? null) !== 2 || ($info['max_players'] ?? null) !== 10 || ($info['version'] ?? '') !== '0.219.16') {
        throw new RuntimeException('the card does not get the players: '.json_encode($info));
    }
});
step('Player counts: an egg\'s protocol and query port are chosen in its Edit window, kept until Save, and used by the card', function () use ($admin) {
    $egg = Egg::factory()->create(['name' => 'Smoke FiveM', 'features' => []]);
    $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
    // The query port in the variable is one of the server's own (here its game port): a count never asks another port.
    $queryPort = (int) $server->allocation->port;
    EggVariable::query()->create([
        'egg_id' => $egg->id, 'name' => 'Query port', 'description' => 'The query port', 'env_variable' => 'QUERY_PORT',
        'default_value' => (string) $queryPort, 'user_viewable' => true, 'user_editable' => false, 'rules' => ['nullable', 'integer'], 'sort' => 1,
    ]);
    $id = (string) $egg->id;
    $form = Livewire::actingAs($admin)->test(ToolkitSettingsForm::class)
        ->assertSee(__('simplify-toolkit::counts.title'))->assertSee('Smoke FiveM')
        ->mountAction('editEgg', ['egg' => $egg->id]);
    $mounted = $form->instance()->mountedActions;
    // The window's fields by their path: this component has its own form too, which a plain fillForm() would fill.
    $form->set('mountedActions.0.data.protocol', 'fivem')->set('mountedActions.0.data.port', 'variable')
        ->set('mountedActions.0.data.port_variable', 'QUERY_PORT')->callMountedAction()->assertHasNoActionErrors();
    if (($form->get('eggCounts')['egg'.$id]['protocol'] ?? '') !== 'fivem') {
        throw new RuntimeException('the Edit window did not apply: '.json_encode(['counts' => $form->get('eggCounts')['egg'.$id] ?? null, 'mounted' => $mounted, 'editing' => $form->get('editingEgg'), 'errors' => $form->errors()->toArray()]));
    }
    // TK-B11: Apply tells the browser there is a change to save; Simplify's bar and Save only see what it watches.
    if (! str_contains((string) json_encode($form->effects['xjs'] ?? null), 'eggEdits')) {
        throw new RuntimeException('Apply does not mark the form as changed (eggEdits): '.json_encode($form->effects['xjs'] ?? null));
    }
    $form->assertSee('FiveM / RedM')->assertSee('Variable QUERY_PORT');
    PlayerCounts::forget();
    if (PlayerCounts::forEgg($egg->id)['protocol'] !== PlayerCounts::AUTOMATIC) {
        throw new RuntimeException('the Edit window saved before Save');
    }
    $form->set('data.players.use_alias', false)->call('save')->assertHasNoErrors();
    PlayerCounts::forget();
    if (PlayerCounts::forEgg($egg->id) !== ['protocol' => 'fivem', 'port' => 'variable', 'port_offset' => 1, 'port_variable' => 'QUERY_PORT'] || PlayerCounts::useAlias()) {
        throw new RuntimeException('Save did not store the choice: '.json_encode([PlayerCounts::forEgg($egg->id), PlayerCounts::useAlias()]));
    }
    // FiveM's answer on the query port from the variable, through the panel's HTTP client.
    Http::fake(['*:'.$queryPort.'/dynamic.json' => Http::response(['clients' => 5, 'sv_maxclients' => 32, 'hostname' => 'x'])]);
    Cache::forget('simplify-toolkit.game-status.'.$server->uuid);
    $info = ServerInfo::for($server);
    if (($info['players'] ?? null) !== 5 || ($info['max_players'] ?? null) !== 32) {
        throw new RuntimeException('the card does not get FiveM\'s players: '.json_encode(['info' => $info, 'ports' => $server->allocations()->pluck('port')->all(), 'primary' => $server->allocation?->only(['ip', 'port', 'ip_alias', 'server_id']), 'variables' => GameStatus::variables($server), 'choice' => PlayerCounts::forEgg($egg->id), 'sent' => Http::recorded()->map(fn ($r) => $r[0]->url())->all()]));
    }
    // Off: no player count, without asking anything.
    $form->mountAction('editEgg', ['egg' => $egg->id])->set('mountedActions.0.data.protocol', 'off')->callMountedAction()->call('save');
    PlayerCounts::forget();
    Cache::forget('simplify-toolkit.game-status.'.$server->uuid);
    if (ServerInfo::for($server) !== [] || array_filter(event('simplify.embed.server', [$server, true])) !== []) {
        throw new RuntimeException('an egg switched off still gets a player count');
    }
    PlayerCounts::save([$id => PlayerCounts::default()], true);
    PlayerCounts::forget();
});
step('with Boy132\'s Player Counter installed, an egg with a game query there takes its count from Player Counter', function () use ($admin) {
    Schema::create('game_queries', function ($table) {
        $table->increments('id');
        $table->string('query_type');
        $table->integer('query_port_offset')->nullable();
        $table->string('query_port_variable')->nullable();
        $table->timestamps();
    });
    Schema::create('egg_game_query', function ($table) {
        $table->unsignedInteger('egg_id')->unique();
        $table->unsignedInteger('game_query_id');
    });
    // Player Counter's model as it is: a game query linked to eggs, that asks the server.
    $model = new class extends Model
    {
        protected $table = 'game_queries';

        protected $guarded = [];

        public function eggs(): BelongsToMany
        {
            return $this->belongsToMany(Egg::class, 'egg_game_query', 'game_query_id', 'egg_id');
        }

        /** @return array{hostname: string, map: string, current_players: int, max_players: int, players: null} */
        public function runQuery(Server $server): array
        {
            return ['hostname' => 'Smoke', 'map' => 'x', 'current_players' => 7, 'max_players' => 50, 'players' => null];
        }
    };
    class_alias($model::class, 'Boy132\PlayerCounter\Models\GameQuery');
    $egg = Egg::factory()->create(['name' => 'Smoke Rust', 'features' => []]);
    $query = $model::query()->create(['query_type' => 'source', 'query_port_offset' => 1]);
    DB::table('egg_game_query')->insert(['egg_id' => $egg->id, 'game_query_id' => $query->id]);
    PlayerCounter::forget();
    $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
    $info = ServerInfo::for($server);
    if (! PlayerCounter::installed() || ($info['players'] ?? null) !== 7 || ($info['max_players'] ?? null) !== 50) {
        throw new RuntimeException('the card does not take Player Counter\'s count: '.json_encode($info));
    }
    Livewire::actingAs($admin)->test(ToolkitSettingsForm::class)
        ->assertSee(__('simplify-toolkit::counts.player_counter'))->assertSee(__('simplify-toolkit::counts.in_player_counter'))->assertSee('Game port + 1');
});
step('CurseForge keys are tested, stored encrypted, and a user\'s own key goes first', function () use ($admin) {
    if (Keys::curseForgeWorks('bad-key') || ! Keys::curseForgeWorks('good-key')) {
        throw new RuntimeException('the key test does not tell good from bad');
    }
    Keys::save(Keys::CURSEFORGE, null, 'good-key');
    $raw = (string) ApiKey::query()->toBase()->whereNull('user_id')->value('secret');
    if ($raw === '' || str_contains($raw, 'good-key') || Keys::curseForge($admin) !== 'good-key') {
        throw new RuntimeException('the panel key is not stored encrypted or not used');
    }
    Keys::save(Keys::CURSEFORGE, $admin, 'own-key');
    if (Keys::curseForge($admin) !== 'own-key' || Keys::curseForge(null) !== 'good-key') {
        throw new RuntimeException('the user\'s own key does not go first');
    }
    Keys::forget(Keys::CURSEFORGE, $admin);
    Keys::forget(Keys::CURSEFORGE, null);
    if (Keys::curseForge($admin) !== '' || ApiKey::query()->exists()) {
        throw new RuntimeException('keys were not removed');
    }
});
step('Simplify\'s setup asks for the CurseForge key and saves only a working one', function () use ($admin) {
    if (! class_exists(Addon::class)) {
        require dirname(__DIR__).'/fixtures/Addon.php';
        require dirname(__DIR__).'/fixtures/Button.php';
    }
    auth()->setUser($admin);
    $addon = new ToolkitAddon;
    if (count($addon->setupFields()) !== 1 || $addon->setupState() !== []) {
        throw new RuntimeException('no setup field, or the key is sent back');
    }
    $addon->saveSetup(['curseforge' => 'bad-key']);
    if (Keys::curseForge(null) !== '') {
        throw new RuntimeException('a refused key was saved');
    }
    $addon->saveSetup(['curseforge' => ' good-key ']);
    if (Keys::curseForge(null) !== 'good-key') {
        throw new RuntimeException('the key was not saved');
    }
    Keys::forget(Keys::CURSEFORGE, null);
});
step('the CurseForge row on Simplify\'s Connections page saves only a working own key, and removes it (TK-B1)', function () use ($admin) {
    if ((new ToolkitAddon)->connections($admin) !== [CurseForgeConnection::class]) {
        throw new RuntimeException('the add-on gives no CurseForge row');
    }
    Filament::setCurrentPanel(Filament::getPanel('app'));
    // Plain Livewire calls and checks instead of Filament's test assertions: a failing PHPUnit assertion cannot report
    // here. A fresh row for each popup, so no popup is still open from the call before.
    $popup = function (string $action, array $data = []) use ($admin) {
        $row = Livewire::actingAs($admin)->test(CurseForgeConnection::class)->call('mountAction', $action);
        foreach ($data as $field => $value) {
            $row->set("mountedActions.0.data.$field", $value);
        }

        return $row->call('callMountedAction');
    };
    $row = Livewire::actingAs($admin)->test(CurseForgeConnection::class);
    foreach (['CurseForge', 'Toolkit', 'tk-connection'] as $text) {
        if (! str_contains($row->html(), $text)) {
            throw new RuntimeException("the row does not show: $text");
        }
    }
    if ($row->instance()->getAction('disconnect')?->isVisible()) {
        throw new RuntimeException('Remove shows without a key');
    }
    $popup('connect', ['key' => 'bad-key']);
    if (Keys::has(Keys::CURSEFORGE, $admin)) {
        throw new RuntimeException('a refused key was saved');
    }
    $saved = $popup('connect', ['key' => ' good-key ']);
    if ($saved->errors()->isNotEmpty() || Keys::get(Keys::CURSEFORGE, $admin) !== 'good-key' || Keys::has(Keys::CURSEFORGE, null)) {
        throw new RuntimeException('the own key was not saved for this user only: '.json_encode($saved->errors()->toArray()));
    }
    if (! Livewire::actingAs($admin)->test(CurseForgeConnection::class)->instance()->getAction('disconnect')?->isVisible()) {
        throw new RuntimeException('Remove does not show with a key');
    }
    $popup('disconnect');
    if (Keys::has(Keys::CURSEFORGE, $admin)) {
        throw new RuntimeException('the own key was not removed');
    }
});
step('servers without plugins or mods have no Plugins page', function () use ($admin) {
    $rust = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => Egg::factory()->create(['name' => 'Rust', 'features' => []])->id]);
    Filament::setTenant($rust);
    if (Packages::canAccess()) {
        throw new RuntimeException('Rust got a Plugins page');
    }
});
step('Palworld players are asked, with the admin password, only on a port that is the server\'s own', function () use ($admin) {
    // A service on the node that is not this server's: it keeps every byte sent to it.
    $other = stream_socket_server('tcp://127.0.0.1:0', $code, $error);
    $name = (string) stream_socket_get_name($other, false);
    $port = (int) substr($name, strrpos($name, ':') + 1);
    $received = function () use ($other): string {
        $bytes = '';
        while (($client = @stream_socket_accept($other, 0)) !== false) {
            stream_set_timeout($client, 1);
            $bytes .= (string) fread($client, 4096);
            fclose($client);
        }

        return $bytes;
    };
    $password = 'smoke-admin-password';
    $egg = Egg::factory()->create(['name' => 'Smoke Palworld', 'features' => ['steam_disk_space']]);
    // The owner of the server fills in the remote console port.
    foreach (['SRCDS_APPID' => '2394010', 'RCON_ENABLE' => 'true', 'RCON_PORT' => (string) $port, 'ADMIN_PASSWORD' => $password, 'MAX_PLAYERS' => '32'] as $env => $value) {
        EggVariable::query()->create([
            'egg_id' => $egg->id, 'name' => $env, 'description' => 'Smoke', 'env_variable' => $env,
            'default_value' => $value, 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string'], 'sort' => 1,
        ]);
    }
    $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
    Allocation::query()->whereKey($server->allocation_id)->update(['ip' => '127.0.0.1', 'ip_alias' => null]);
    $server = $server->fresh();
    if (in_array($port, $server->allocations()->pluck('port')->all(), true)) {
        throw new RuntimeException('the other service has the server\'s own port');
    }
    $rest = fn (): int => Http::recorded(fn ($request) => str_contains($request->url(), ':'.$port.'/v1/api/metrics'))->count();
    Http::fake(['*:'.$port.'/v1/api/metrics' => Http::response(['currentplayernum' => 3, 'maxplayernum' => 32])]);
    $ask = function (string $protocol) use ($server, $egg): array {
        PlayerCounts::save([(string) $egg->id => ['protocol' => $protocol, 'port' => 'variable', 'port_offset' => 1, 'port_variable' => 'RCON_PORT']], true);
        PlayerCounts::forget();
        Cache::forget('simplify-toolkit.game-status.'.$server->uuid);

        return GameStatus::chosen($server) ?? GameStatus::get($server);
    };
    // The port is not the server's: automatic, the remote console and the REST API all ask nothing and send nothing.
    foreach ([PlayerCounts::AUTOMATIC, 'palworld_rcon', 'palworld_rest'] as $protocol) {
        $answer = $ask($protocol);
        $bytes = $received();
        if ($answer !== [] || $bytes !== '' || $rest() !== 0) {
            throw new RuntimeException($protocol.' asked a port that is not the server\'s'.(str_contains($bytes, $password) ? ', with the admin password' : '').': '.json_encode($answer));
        }
    }
    // An admin gives the port to the server: now it is asked, with the password.
    Allocation::query()->create(['node_id' => $server->node_id, 'ip' => '127.0.0.1', 'port' => $port, 'server_id' => $server->id]);
    $server = $server->fresh();
    $ask('palworld_rcon');
    if (! str_contains($received(), $password)) {
        throw new RuntimeException('the remote console of the server\'s own port is not asked');
    }
    $answer = $ask('palworld_rest');
    if (($answer['players'] ?? null) !== 3 || $rest() !== 1) {
        throw new RuntimeException('the REST API of the server\'s own port is not asked: '.json_encode($answer));
    }
    PlayerCounts::save([(string) $egg->id => PlayerCounts::default()], true);
    PlayerCounts::forget();
    fclose($other);
});
step('automatic counts by what the egg is: RedM by its licence variable with the egg\'s maximum, Bedrock the Bedrock way, a Steam game never as Minecraft', function () use ($admin) {
    $variable = fn (Egg $egg, string $env, string $value) => EggVariable::query()->create([
        'egg_id' => $egg->id, 'name' => $env, 'description' => 'Smoke', 'env_variable' => $env,
        'default_value' => $value, 'user_viewable' => true, 'user_editable' => true, 'rules' => ['nullable', 'string'], 'sort' => 1,
    ]);
    // TK-B16 and TK-B20: no choice per egg, and the most players from MAX_PLAYERS when the answer gives none.
    $egg = Egg::factory()->create(['name' => 'Smoke roleplay', 'features' => []]);
    $variable($egg, 'CFX_LICENSE', '');
    $variable($egg, 'MAX_PLAYERS', '24');
    $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
    Http::fake(['*:'.$server->allocation->port.'/dynamic.json' => Http::response(['clients' => 4, 'hostname' => 'x'])]);
    $info = ServerInfo::for($server);
    if (GameKind::forServer($server) !== GameKind::FIVEM || ($info['players'] ?? null) !== 4 || ($info['max_players'] ?? null) !== 24) {
        throw new RuntimeException('RedM is not counted by itself: '.json_encode([GameKind::forServer($server), $info]));
    }
    // TK-B13: a Bedrock egg with Minecraft's EULA takes GameStatus' way (kept under its key), not the Java status ping.
    $bedrock = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => Egg::factory()->create(['name' => 'GoMint', 'features' => ['eula'], 'tags' => ['minecraft']])->id]);
    Cache::put('simplify-toolkit.game-status.'.$bedrock->uuid, ['players' => 3, 'max_players' => 10, 'version' => '1.21.40', 'motd' => 'Hi'], 30);
    $info = ServerInfo::for($bedrock);
    $embed = array_merge(...array_values(array_filter(event('simplify.embed.server', [$bedrock, true]), 'is_array')));
    if (GameKind::forServer($bedrock) !== GameKind::BEDROCK || ($info['players'] ?? null) !== 3 || ($embed['players'] ?? null) !== 3) {
        throw new RuntimeException('a Bedrock server is not asked the Bedrock way: '.json_encode([GameKind::forServer($bedrock), $info, $embed]));
    }
    // TK-B14: an egg only tagged minecraft is asked the Java way (the status ping keeps its answer under its own key).
    $tagged = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => Egg::factory()->create(['name' => 'Feather', 'features' => [], 'tags' => ['minecraft']])->id]);
    Cache::put('simplify-toolkit.ping.'.$tagged->uuid, ['players' => 1, 'max_players' => 20, 'version' => '1.21', 'motd' => 'Hi', 'favicon' => '', 'names' => []], 30);
    if ((ServerInfo::for($tagged)['players'] ?? null) !== 1) {
        throw new RuntimeException('an egg tagged minecraft is not asked the Java way: '.json_encode(ServerInfo::for($tagged)));
    }
    // TK-B15: a Steam game with "forge" in its name.
    $egg = Egg::factory()->create(['name' => 'Arma Reforger', 'features' => ['steam_disk_space']]);
    $variable($egg, 'SRCDS_APPID', '1874900');
    $arma = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
    if (GameKind::forServer($arma) !== GameKind::STEAM) {
        throw new RuntimeException('a Steam game is taken for Minecraft: '.GameKind::forServer($arma));
    }
});
step('ARK: Survival Ascended and Factorio: the remote console is asked only on the server\'s own port, with the password from the egg', function () use ($admin) {
    $other = stream_socket_server('tcp://127.0.0.1:0', $code, $error);
    $name = (string) stream_socket_get_name($other, false);
    $port = (int) substr($name, strrpos($name, ':') + 1);
    $received = function () use ($other): string {
        $bytes = '';
        while (($client = @stream_socket_accept($other, 0)) !== false) {
            stream_set_timeout($client, 1);
            $bytes .= (string) fread($client, 4096);
            fclose($client);
        }

        return $bytes;
    };
    $password = 'smoke-console-password';
    $games = [
        'Smoke ARK Ascended' => ['SRCDS_APPID' => '2430930', 'RCON_PORT' => (string) $port, 'ARK_ADMIN_PASSWORD' => $password, 'MAX_PLAYERS' => '70'],
        'Smoke Factorio' => ['FACTORIO_VERSION' => 'latest', 'RCON_ENABLED' => '1', 'RCON_PORT' => (string) $port, 'RCON_PASSWORD' => $password, 'MAX_SLOTS' => '20'],
        'Smoke Factorio without console' => ['FACTORIO_VERSION' => 'latest', 'RCON_ENABLED' => '0', 'RCON_PORT' => (string) $port, 'RCON_PASSWORD' => $password],
    ];
    foreach ($games as $game => $variables) {
        $egg = Egg::factory()->create(['name' => $game, 'features' => []]);
        foreach ($variables as $env => $value) {
            EggVariable::query()->create([
                'egg_id' => $egg->id, 'name' => $env, 'description' => 'Smoke', 'env_variable' => $env,
                'default_value' => $value, 'user_viewable' => true, 'user_editable' => true, 'rules' => ['nullable', 'string'], 'sort' => 1,
            ]);
        }
        $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
        Allocation::query()->whereKey($server->allocation_id)->update(['ip' => '127.0.0.1', 'ip_alias' => null]);
        $server = $server->fresh();
        // The port is not the server's: nothing is asked and nothing is sent.
        $answer = GameStatus::get($server);
        $bytes = $received();
        if ($answer !== [] || $bytes !== '') {
            throw new RuntimeException($game.' asked a port that is not the server\'s'.(str_contains($bytes, $password) ? ', with the password' : ''));
        }
        // An admin gives the port to the server: now the console is asked, unless the egg has it switched off.
        $given = Allocation::query()->create(['node_id' => $server->node_id, 'ip' => '127.0.0.1', 'port' => $port, 'server_id' => $server->id]);
        Cache::forget('simplify-toolkit.game-status.'.$server->uuid);
        GameStatus::get($server->fresh());
        $asked = str_contains($received(), $password);
        if ($asked !== (($variables['RCON_ENABLED'] ?? '1') === '1')) {
            throw new RuntimeException($game.($asked ? ' asked a console that is switched off' : ' did not ask the console on the server\'s own port'));
        }
        // Straight in the table: Pelican's model refuses to delete an allocation that a server has.
        Allocation::query()->whereKey($given->id)->toBase()->delete();
    }
    fclose($other);
});
step('themes see Toolkit\'s stable classes next to Simplify\'s own (Addon::themeHooks)', function () {
    $ids = array_column((new ToolkitAddon)->themeHooks(), 'id');
    if (! in_array('tk-quick-commands', $ids, true) || ! in_array('tk-list', $ids, true)) {
        throw new RuntimeException('Toolkit does not list its blocks: '.json_encode($ids));
    }
    // With a core that reads add-on blocks (API 17), they are in the list Themes shows, with Toolkit as owner.
    $hooks = 'Simplify\\Core\\Themes\\ThemeHooks';
    if (class_exists($hooks)) {
        $owners = array_column(array_filter($hooks::all()['blocks'], fn ($block) => str_starts_with((string) ($block['id'] ?? ''), 'tk-')), 'owner', 'id');
        if (($owners['tk-quick-commands'] ?? null) !== 'simplify-toolkit' || count($owners) !== count($ids)) {
            throw new RuntimeException('Simplify does not list Toolkit\'s blocks: '.json_encode($owners));
        }
    }
});
// Last of all: a page visit boots a fresh panel, which drops the stand-ins the steps above bind.
step('a player counter of another plugin: used by itself for an egg Toolkit cannot count, chosen or switched off per egg, and its answer is cleaned', function () use ($admin) {
    $egg = Egg::factory()->create(['name' => 'Smoke Dragonwilds', 'features' => []]);
    EggVariable::query()->create([
        'egg_id' => $egg->id, 'name' => 'Max players', 'description' => 'Smoke', 'env_variable' => 'MAX_PLAYERS',
        'default_value' => '6', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['nullable', 'string'], 'sort' => 1,
    ]);
    $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id]);
    $id = (string) $egg->id;
    // What another plugin registers: one object with four methods, tagged in the container. It needs nothing of Toolkit.
    $counter = new class
    {
        public mixed $answer = [];

        public int $asked = 0;

        public int $eggId = 0;

        public function id(): string
        {
            return 'smoke-counter';
        }

        public function label(): string
        {
            return 'Smoke Query';
        }

        public function supports(Server $server): bool
        {
            return (int) $server->egg_id === $this->eggId;
        }

        /** @return array<string, mixed> */
        public function count(Server $server): array
        {
            $this->asked++;
            if ($this->answer === 'throw') {
                throw new RuntimeException('the counter broke');
            }

            return $this->answer;
        }
    };
    $counter->eggId = (int) $egg->id;
    app()->instance('smoke.player-counter', $counter);
    app()->tag(['smoke.player-counter'], CounterPlugins::TAG);
    CounterPlugins::forget();
    $key = 'simplify-toolkit.game-status.'.$server->uuid;
    $ask = function (mixed $answer) use ($counter, $server, $key): array {
        $counter->answer = $answer;
        Cache::forget($key);

        return ServerInfo::for($server);
    };
    if (GameKind::forServer($server) !== '' || array_keys(CounterPlugins::all()) !== ['smoke-counter']) {
        throw new RuntimeException('the counter is not registered, or Toolkit counts this egg itself: '.json_encode([GameKind::forServer($server), array_keys(CounterPlugins::all())]));
    }
    // By itself, without a choice: the count with the most players the game gave, and names never on the card.
    $info = $ask(['online' => true, 'players' => 3, 'max' => 8, 'names' => ['Anna', "Bob\x07§c"], 'version' => "1.2\n§a"]);
    if ($info !== ['players' => 3, 'max_players' => 8, 'version' => '1.2'] || (Cache::get($key)['names'] ?? null) !== ['Anna', 'Bob']) {
        throw new RuntimeException('the counter is not used by itself, or its answer is not cleaned: '.json_encode([$info, Cache::get($key)]));
    }
    if (array_key_exists('names', (array) (event('simplify.embed.server', [$server, true])[0] ?? [])) || str_contains((string) json_encode(event('simplify.embed.server', [$server, true])), 'Anna')) {
        throw new RuntimeException('player names reach the public server list');
    }
    // No maximum from the game: the egg's own (MAX_PLAYERS), and none at all when the egg has none either.
    if ($ask(['online' => true, 'players' => 2, 'max' => null]) !== ['players' => 2, 'max_players' => 6]) {
        throw new RuntimeException('the most players is not taken from the egg: '.json_encode(ServerInfo::for($server)));
    }
    // The game says it is offline: no count, asked again after 30 seconds. No valid response or an error: no count.
    $asked = $counter->asked;
    foreach ([['online' => false], [], 'throw', ['online' => true, 'players' => '3'], ['players' => -1, 'online' => true]] as $answer) {
        if ($ask($answer) !== [] || Cache::get($key) !== []) {
            throw new RuntimeException('an answer without a count still shows one: '.json_encode([$answer, ServerInfo::for($server), Cache::get($key)]));
        }
    }
    ServerInfo::for($server);
    if ($counter->asked !== $asked + 5) {
        throw new RuntimeException('the answer is not kept: asked '.($counter->asked - $asked).' times for 5 answers');
    }
    // The settings: the counter is named, the egg's row says it comes from the plugin, and Edit offers it.
    $form = Livewire::actingAs($admin)->test(ToolkitSettingsForm::class)
        ->assertSee(__('simplify-toolkit::counts.counter_plugins', ['names' => 'Smoke Query']))
        ->assertSee(__('simplify-toolkit::counts.from_plugin'))->assertSee(__('simplify-toolkit::counts.plugin_port'));
    $row = collect($form->instance()->playerCountRows())->firstWhere('id', (int) $egg->id);
    if (($row['protocol'] ?? '') !== 'Smoke Query' || ($row['note'] ?? '') !== __('simplify-toolkit::counts.from_plugin')) {
        throw new RuntimeException('the row of an egg the counter counts by itself does not name it: '.json_encode($row));
    }
    // Switched off for the egg: nothing is asked.
    $form->mountAction('editEgg', ['egg' => $egg->id])->set('mountedActions.0.data.protocol', 'off')->callMountedAction()->assertHasNoActionErrors()->call('save')->assertHasNoErrors();
    PlayerCounts::forget();
    $asked = $counter->asked;
    if ($ask(['online' => true, 'players' => 3, 'max' => 8]) !== [] || $counter->asked !== $asked) {
        throw new RuntimeException('an egg switched off is still counted by the plugin');
    }
    // Chosen for an egg the counter does not claim itself: the admin's choice is asked.
    $counter->eggId = 0;
    $form->mountAction('editEgg', ['egg' => $egg->id])->set('mountedActions.0.data.protocol', CounterPlugins::PREFIX.'smoke-counter')
        ->callMountedAction()->assertHasNoActionErrors()->call('save')->assertHasNoErrors();
    PlayerCounts::forget();
    if (PlayerCounts::forEgg($egg->id)['protocol'] !== 'plugin:smoke-counter' || $ask(['online' => true, 'players' => 1, 'max' => 4]) !== ['players' => 1, 'max_players' => 4]) {
        throw new RuntimeException('the chosen counter is not asked: '.json_encode([PlayerCounts::forEgg($egg->id), ServerInfo::for($server)]));
    }
    // The plugin is removed: the egg counts automatically again, and the settings open without it.
    app()->instance('smoke.player-counter', new stdClass);
    CounterPlugins::forget();
    Cache::forget($key);
    if (CounterPlugins::all() !== [] || ServerInfo::for($server) !== []) {
        throw new RuntimeException('a counter that is gone still counts');
    }
    $row = collect(Livewire::actingAs($admin)->test(ToolkitSettingsForm::class)->assertDontSee('Smoke Query')->instance()->playerCountRows())->firstWhere('id', (int) $egg->id);
    if (($row['note'] ?? '') !== __('simplify-toolkit::counts.automatic_note')) {
        throw new RuntimeException('the row of an egg whose counter is gone is not automatic: '.json_encode($row));
    }
    PlayerCounts::save([$id => PlayerCounts::default()], true);
    PlayerCounts::forget();
});
step('Pelican\'s Settings and Startup and the former Minecraft page lead to the right section of the Settings page', function () use ($admin, $paper) {
    $target = ServerSettings::getUrl(panel: 'server', tenant: $paper);
    $pages = [
        'App\\Filament\\Server\\Pages\\Settings' => 'settings-server',
        'App\\Filament\\Server\\Pages\\Startup' => 'settings-startup',
        'Simplify\\Toolkit\\Filament\\Server\\Pages\\Minecraft' => 'settings-minecraft',
    ];
    foreach ($pages as $page => $section) {
        $url = $page::getUrl(panel: 'server', tenant: $paper);
        $response = visit($admin, $url);
        if (! $response->isRedirect() || $response->headers->get('Location') !== "$target#$section") {
            throw new RuntimeException("$url gives HTTP ".$response->getStatusCode().' to '.$response->headers->get('Location'));
        }
    }
    // The Settings page itself is not sent anywhere.
    if (($status = visit($admin, $target)->getStatusCode()) !== 200) {
        throw new RuntimeException("the Settings page gives HTTP $status");
    }
});
step('Update pack: the Modpack page of the server, then stop, backup, the new version and start, with the outcome in the bell', function () use ($admin) {
    $egg = Egg::factory()->create(['name' => 'Smoke FTB Server', 'features' => ['eula']]);
    $pack = EggVariable::query()->create(['egg_id' => $egg->id, 'name' => 'Modpack', 'description' => '', 'env_variable' => 'FTB_MODPACK_ID', 'default_value' => '135', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string'], 'sort' => 1]);
    $version = EggVariable::query()->create(['egg_id' => $egg->id, 'name' => 'Modpack version', 'description' => '', 'env_variable' => 'FTB_MODPACK_VERSION_ID', 'default_value' => '', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['nullable', 'string'], 'sort' => 2]);
    $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $egg->id, 'name' => 'smoke-pack-update', 'installed_at' => now(), 'backup_limit' => 5]);
    ServerVariable::query()->create(['server_id' => $server->id, 'variable_id' => $pack->id, 'variable_value' => '135']);
    ServerVariable::query()->create(['server_id' => $server->id, 'variable_id' => $version->id, 'variable_value' => '100577']);
    auth()->setUser($admin);
    // No pack site and no Wings here: the pack, Wings' state, power, backup and reinstall are stand-ins.
    PackUpdate::$source = fn () => ['key' => 'ftb', 'title' => 'Smoke Pack', 'installed' => '100577', 'installed_label' => '1.5.1', 'versions' => ['100686' => '1.13.1', '100577' => '1.5.1'], 'newest' => '100686'];
    $wings = 'running';
    $calls = [];
    PackUpdate::$state = function () use (&$wings) {
        return $wings;
    };
    PackUpdate::$power = function (Server $server, string $action) use (&$wings, &$calls) {
        $calls[] = $action;
        // Wings stops a server in its own time; it starts at once.
        if ($action === 'start') {
            $wings = 'running';
        }
    };
    $backupWorks = true;
    PackUpdate::$backup = function (Server $server) use (&$backupWorks) {
        // Newer Pelican keeps a backup host per backup, older a disk name.
        $where = Schema::hasColumn('backups', 'backup_host_id') ? ['backup_host_id' => (int) DB::table('backup_hosts')->value('id')] : ['disk' => 'wings'];

        return $server->backups()->forceCreate(['server_id' => $server->id, 'uuid' => (string) Str::uuid(), 'name' => 'smoke', ...$where, 'ignored_files' => [], 'is_successful' => $backupWorks, 'completed_at' => now(), 'bytes' => 1]);
    };
    $installed = [];
    PackUpdate::$install = function (Server $server, array $state) use (&$installed) {
        $installed[] = $state['version'];
    };
    // TK-B28: the old loader goes before the install, and a server without its start file afterwards is no success.
    $server->forceFill(['startup' => 'java @unix_args.txt'])->save();
    $deleted = [];
    $present = ['unix_args.txt', 'mods'];
    LoaderFiles::$files = function (Server $server, string $action, array $files) use (&$deleted, &$present) {
        if ($action === 'delete') {
            $deleted = $files;
        }

        return $present;
    };
    // Filament sends bell messages through the queue; Pelican's queue worker does that on a real panel.
    config(['queue.default' => 'sync']);
    try {
        // The Modpack page: the newest version and one button. Startup leaves out the version it keeps.
        Filament::setTenant($server);
        $test = Livewire::actingAs($admin)->test(ServerSettings::class);
        $html = Livewire::actingAs($admin)->test(ModpackPage::class)->html();
        foreach (['Smoke Pack', 'Installed 1.5.1', '1.13.1 is out', 'Update to 1.13.1'] as $text) {
            if (! str_contains($html, $text)) {
                throw new RuntimeException("the pack card does not show: $text");
            }
        }
        // The card and the menu say so too; they only know what the page or the scheduler asked before (V71).
        if (ModpackPage::getNavigationBadge() !== '1.13.1' || PackUpdate::known($server) !== '1.13.1') {
            throw new RuntimeException('the menu does not show the new version: '.json_encode(ModpackPage::getNavigationBadge()));
        }
        // Someone who keeps the version, since a new one can break the world, turns the reminders off and on again.
        $page = Livewire::actingAs($admin)->test(ModpackPage::class)->call('remind', false);
        $html = Livewire::actingAs($admin)->test(ModpackPage::class)->html();
        if (ModpackPage::getNavigationBadge() !== null || app(ToolkitAddon::class)->tileLinks($server) !== [] || ! str_contains($html, 'Remind me again') || ! str_contains($html, 'Update to 1.13.1')) {
            throw new RuntimeException('the reminders do not go off, or the page hides the update too');
        }
        $page->call('remind', true);
        if (ModpackPage::getNavigationBadge() !== '1.13.1' || count(app(ToolkitAddon::class)->tileLinks($server)) !== 1) {
            throw new RuntimeException('the reminders do not come back');
        }
        $startup = array_column((array) $test->get('data.startup.variables'), 'env_variable');
        if (in_array('FTB_MODPACK_VERSION_ID', $startup, true) || ! in_array('FTB_MODPACK_ID', $startup, true)) {
            throw new RuntimeException('Startup still offers the version Update pack keeps: '.json_encode($startup));
        }

        PackUpdate::begin($server, $admin, '100686', true);
        if ($calls !== ['stop'] || PackUpdate::current($server)['stage'] !== 'stopping') {
            throw new RuntimeException('the server was not stopped first: '.json_encode([$calls, PackUpdate::current($server)]));
        }
        try {
            PackUpdate::begin($server, $admin, '100686', true);
            throw new LogicException('a second update started');
        } catch (ValidationException) {
        }
        $wings = 'offline';
        PackUpdate::advanceAll();
        $note = $admin->notifications()->get()->first(fn ($note) => str_contains((string) ($note->data['title'] ?? ''), 'Smoke Pack is updated to 1.13.1'));
        if ($installed !== ['100686'] || $calls !== ['stop', 'start'] || PackUpdate::current($server)['stage'] !== 'done' || $note === null) {
            throw new RuntimeException('backup, install and start did not follow, or the bell has no message: '.json_encode([$installed, $calls, PackUpdate::current($server)]));
        }
        if (! in_array('libraries/net/neoforged/neoforge', $deleted, true) || ! in_array('unix_args.txt', $deleted, true)) {
            throw new RuntimeException('TK-B28: the old loader stayed before the install: '.json_encode($deleted));
        }

        // TK-B28: the install script ends as finished but left no start file: no start, a message in the bell.
        $backupWorks = true;
        $installed = $calls = [];
        $present = ['mods'];
        $wings = 'offline';
        PackUpdate::begin($server, $admin, '100686', true);
        $missing = $admin->notifications()->get()->first(fn ($note) => str_contains((string) ($note->data['title'] ?? ''), 'the file the server starts from is missing'));
        if ($installed !== ['100686'] || in_array('start', $calls, true) || PackUpdate::current($server)['reason'] !== 'start_file' || $missing === null) {
            throw new RuntimeException('TK-B28: a server without its start file was reported as updated or started: '.json_encode([$calls, PackUpdate::current($server)]));
        }

        // A failed backup ends the update and installs nothing.
        $backupWorks = false;
        $installed = [];
        $wings = 'offline';
        PackUpdate::begin($server, $admin, '100686', false);
        if ($installed !== [] || PackUpdate::current($server)['stage'] !== 'failed' || PackUpdate::current($server)['reason'] !== 'backup') {
            throw new RuntimeException('a failed backup did not stop the update: '.json_encode([$installed, PackUpdate::current($server)]));
        }

        // TK-B30: a server the update stopped goes on again then; one that was off, or had to stay off, does not.
        foreach ([['running', true, ['stop', 'start']], ['running', false, ['stop']], ['offline', true, []]] as [$before, $restart, $expected]) {
            $calls = [];
            $wings = $before;
            PackUpdate::begin($server, $admin, '100686', $restart);
            // Someone clears the panel's cache halfway: the update goes on.
            Cache::flush();
            $wings = 'offline';
            PackUpdate::advanceAll();
            if ($calls !== $expected || $installed !== [] || PackUpdate::current($server)['reason'] !== 'backup') {
                throw new RuntimeException('TK-B30: after a failed backup: '.json_encode([$before, $restart, $calls, PackUpdate::current($server)]));
            }
        }

        // The real reinstall sets the version; when Wings cannot be reached, the old version comes back.
        try {
            (new ReflectionMethod(PackUpdate::class, 'reinstall'))->invoke(null, $server, 'FTB_MODPACK_VERSION_ID', '100686');
        } catch (Throwable) {
        }
        $value = ServerVariable::query()->where('server_id', $server->id)->where('variable_id', $version->id)->value('variable_value');
        if ($value !== '100577') {
            throw new RuntimeException("the version did not come back after a failed reinstall: $value");
        }
    } finally {
        PackUpdate::$source = PackUpdate::$state = PackUpdate::$power = PackUpdate::$backup = PackUpdate::$install = null;
        LoaderFiles::$files = null;
        $server->delete();
    }
});
step('Server software: other software from the eggs on the panel, after the name, a stopped server and a recent backup; the old settings come back when the reinstall fails', function () use ($admin) {
    $images = ['Java 8' => 'ghcr.io/parkervcp/yolks:java_8', 'Java 21' => 'ghcr.io/parkervcp/yolks:java_21'];
    $paper = Egg::factory()->create(['name' => 'Smoke Paper', 'features' => ['eula'], 'docker_images' => $images]);
    $vanilla = Egg::factory()->create(['name' => 'Smoke Vanilla Minecraft', 'features' => ['eula'], 'docker_images' => $images, 'startup_commands' => ['Default' => 'java -jar server.jar']]);
    $paperVersion = EggVariable::query()->create(['egg_id' => $paper->id, 'name' => 'Version', 'description' => '', 'env_variable' => 'MINECRAFT_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string'], 'sort' => 1]);
    EggVariable::query()->create(['egg_id' => $vanilla->id, 'name' => 'Version', 'description' => '', 'env_variable' => 'VANILLA_VERSION', 'default_value' => 'latest', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string'], 'sort' => 1]);
    EggVariable::query()->create(['egg_id' => $vanilla->id, 'name' => 'Jar', 'description' => '', 'env_variable' => 'SERVER_JARFILE', 'default_value' => 'server.jar', 'user_viewable' => true, 'user_editable' => true, 'rules' => ['required', 'string'], 'sort' => 2]);
    // The tenant of the step before is gone: Filament would give new allocations its server.
    Filament::setTenant(null);
    $server = Server::factory()->create(['owner_id' => $admin->id, 'egg_id' => $paper->id, 'name' => 'Smoke Software', 'installed_at' => now(), 'image' => $images['Java 21'], 'backup_limit' => 2]);
    ServerVariable::query()->create(['server_id' => $server->id, 'variable_id' => $paperVersion->id, 'variable_value' => '1.21.1']);
    auth()->setUser($admin);
    $wings = 'running';
    ServerSoftware::$state = function () use (&$wings) {
        return $wings;
    };
    $reinstalled = 0;
    $reinstallWorks = true;
    ServerSoftware::$reinstall = function () use (&$reinstalled, &$reinstallWorks) {
        $reinstalled++;
        if (! $reinstallWorks) {
            throw new RuntimeException('Wings cannot be reached');
        }
    };
    $key = 'software.';
    try {
        // On Settings: what runs now, the types with an egg on the panel, the name to type. Never a proxy or Bedrock.
        Filament::setTenant($server);
        $html = Livewire::actingAs($admin)->test(ServerSettings::class)->html();
        foreach (['Server software', 'Now: Smoke Paper 1.21.1', 'Type Smoke Software to confirm', 'Change to Smoke Paper 1.21.1', 'settings-software'] as $text) {
            if (! str_contains($html, $text)) {
                throw new RuntimeException("Server software does not show: $text");
            }
        }
        $fill = ServerSoftware::fill($server);
        if ([$fill['type'], $fill['egg'], $fill['version']] !== ['plugins', (string) $paper->id, '1.21.1'] || ! isset(ServerSoftware::eggs()['vanilla'][$vanilla->id])) {
            throw new RuntimeException('Server software does not start at the server: '.json_encode([$fill, ServerSoftware::eggs()]));
        }
        // The page's Save never reinstalls; Change to does, and only with the name typed.
        Livewire::actingAs($admin)->test(ServerSettings::class)->set('software.type', 'vanilla')->set('software.confirm', 'Smoke Software')->call('save');
        if ($reinstalled !== 0) {
            throw new RuntimeException('Save reinstalled the server');
        }
        $vanillaState = [...$fill, 'type' => 'vanilla', 'egg' => (string) $vanilla->id, 'version' => '1.21.4'];
        try {
            SoftwareSection::change($server, [...$vanillaState, 'confirm' => 'smoke']);
            throw new LogicException('a wrong name was accepted');
        } catch (ValidationException $exception) {
            if (! array_key_exists($key.'confirm', $exception->errors())) {
                throw new RuntimeException('the error is not on the confirm field: '.json_encode($exception->errors()));
            }
        }
        // Running, then stopped without a backup: nothing reinstalls. Create backup is right there.
        $named = [...$vanillaState, 'confirm' => 'smoke software '];
        if (SoftwareSection::change($server, $named) || ServerSoftware::blocked($server) !== 'running') {
            throw new RuntimeException('the software changed while the server ran');
        }
        $wings = 'offline';
        if (SoftwareSection::change($server, $named) || ServerSoftware::blocked($server) !== 'backup' || $reinstalled !== 0) {
            throw new RuntimeException('the software changed without a recent backup');
        }
        $where = Schema::hasColumn('backups', 'backup_host_id') ? ['backup_host_id' => (int) DB::table('backup_hosts')->value('id')] : ['disk' => 'wings'];
        $server->backups()->forceCreate(['server_id' => $server->id, 'uuid' => (string) Str::uuid(), 'name' => 'smoke', ...$where, 'ignored_files' => [], 'is_successful' => true, 'completed_at' => now(), 'bytes' => 1]);

        // A failed reinstall puts the old egg, image and version back.
        $reinstallWorks = false;
        if (SoftwareSection::change($server, $named)) {
            throw new RuntimeException('a failed reinstall was reported as done');
        }
        $server->refresh();
        if ((int) $server->egg_id !== $paper->id || ServerSoftware::fill($server)['version'] !== '1.21.1') {
            throw new RuntimeException('the old settings did not come back: '.json_encode(ServerSoftware::current($server)));
        }
        // Now it works: the Vanilla egg, the chosen version, the image for its Java; the jar keeps the egg's default.
        $reinstallWorks = true;
        if (! SoftwareSection::change($server, $named)) {
            throw new RuntimeException('the software did not change');
        }
        $now = ServerSoftware::current($server->fresh());
        if ($now['egg_id'] !== $vanilla->id || $now['image'] !== $images['Java 21'] || $now['startup'] !== 'java -jar server.jar' || $now['environment'] != ['VANILLA_VERSION' => '1.21.4', 'SERVER_JARFILE' => 'server.jar']) {
            throw new RuntimeException('the new software is not as chosen: '.json_encode($now));
        }
    } finally {
        ServerSoftware::$state = ServerSoftware::$reinstall = null;
        $server->delete();
        $paper->delete();
        $vanilla->delete();
    }
});
step('Settings in five parts, one at a time; with backups full or off the update makes one extra backup and the limit stays (TK-B29)', function () use ($admin) {
    $images = ['Java 21' => 'ghcr.io/parkervcp/yolks:java_21'];
    $paper = Egg::factory()->create(['name' => 'Smoke Paper Parts', 'features' => ['eula'], 'docker_images' => $images]);
    $owner = User::factory()->create();
    Filament::setTenant(null);
    // A server moved from Pterodactyl: its backup limit is 0.
    $server = Server::factory()->create(['owner_id' => $owner->id, 'egg_id' => $paper->id, 'name' => 'Smoke Old Server', 'installed_at' => now(), 'image' => $images['Java 21'], 'backup_limit' => 0]);
    try {
        Filament::setCurrentPanel(Filament::getPanel('server'));
        Filament::setTenant($server);
        // The parts, in their order; each section in one of them, and the list switches between parts.
        $page = Livewire::actingAs($admin)->test(ServerSettings::class);
        $parts = array_column($page->instance()->parts(), 'id');
        if ($parts !== ['general', 'game', 'software', 'resources', 'advanced']) {
            throw new RuntimeException('the parts of Settings: '.json_encode($parts));
        }
        $html = $page->html();
        foreach (['data-tk-part="general"', 'data-tk-part="software"', 'href="#part-advanced"', 'data-software-change', 'SFTP'] as $text) {
            if (! str_contains($html, $text)) {
                throw new RuntimeException("Settings does not show: $text");
            }
        }
        foreach ($page->instance()->contents() as $item) {
            if (! in_array($item['part'], $parts, true)) {
                throw new RuntimeException('a section outside the parts: '.json_encode($item));
            }
        }

        // TK-B29: backups off is not "full", and the update makes one extra backup anyway; the limit stays.
        auth()->setUser($owner);
        if (BackupRoom::state($server) !== 'off' || ! BackupRoom::canMake($server)) {
            throw new RuntimeException('a server with backup limit 0 cannot make its update backup');
        }
        $message = BackupRoom::message($server);
        if (! str_contains($message, 'backup limit is 0') || ! str_contains($message, 'one extra backup') || str_contains($message, 'Delete an old backup')) {
            throw new RuntimeException('the message for backups off: '.$message);
        }
        $ownerHtml = Livewire::actingAs($owner)->test(ServerSettings::class)->html();
        if (! str_contains($ownerHtml, 'data-backup-room="extra"') || str_contains($ownerHtml, 'Allow 1 backup')) {
            throw new RuntimeException('Change software does not say the backup is an extra one');
        }
        // Pelican checks the limit on the server it gets: that copy has room, the server keeps its own limit.
        $where = Schema::hasColumn('backups', 'backup_host_id') ? ['backup_host_id' => (int) DB::table('backup_hosts')->value('id')] : ['disk' => 'wings'];
        $seen = [];
        $initiate = Mockery::mock(InitiateBackupService::class);
        $initiate->shouldReceive('handle')->andReturnUsing(function (Server $given, ?string $name = null) use (&$seen, $where) {
            $used = BackupRoom::used($given);
            if (! $given->backup_limit || $used >= $given->backup_limit) {
                throw new TooManyBackupsException((int) $given->backup_limit);
            }
            $seen[] = (int) $given->backup_limit;

            return $given->backups()->forceCreate(['server_id' => $given->id, 'uuid' => (string) Str::uuid(), 'name' => (string) $name, ...$where, 'ignored_files' => [], 'is_successful' => true, 'completed_at' => now(), 'bytes' => 1]);
        });
        app()->instance(InitiateBackupService::class, $initiate);
        BackupRoom::make($server, 'smoke extra');
        if ($seen !== [1] || (int) $server->fresh()->backup_limit !== 0 || (int) $server->backup_limit !== 0) {
            throw new RuntimeException('the extra backup changed the limit: '.json_encode([$seen, $server->fresh()->backup_limit]));
        }
        // Never more than one above the limit: then the message says to delete an old one, and nothing is made.
        if (BackupRoom::canMake($server) || ! str_contains(BackupRoom::message($server), 'Delete an old backup')) {
            throw new RuntimeException('a second extra backup is allowed: '.BackupRoom::message($server));
        }
        try {
            BackupRoom::make($server, 'smoke second extra');
            throw new LogicException('a second extra backup was made');
        } catch (TooManyBackupsException) {
        }
        // Full (as Jeroen's server: 3 of 3): told as full with the numbers, and the extra one is made with limit 3 kept.
        $server->backups()->delete();
        $server->forceFill(['backup_limit' => 3])->save();
        foreach ([1, 2, 3] as $n) {
            $server->backups()->forceCreate(['server_id' => $server->id, 'uuid' => (string) Str::uuid(), 'name' => "smoke $n", ...$where, 'ignored_files' => [], 'is_successful' => true, 'completed_at' => now(), 'bytes' => 1]);
        }
        if (BackupRoom::state($server) !== 'full' || ! str_contains(BackupRoom::message($server), '(3 of 3)') || ! str_contains(BackupRoom::message($server), 'limit stays 3')) {
            throw new RuntimeException('a full server: '.BackupRoom::message($server));
        }
        BackupRoom::make($server, 'smoke extra');
        if (BackupRoom::used($server) !== 4 || (int) $server->fresh()->backup_limit !== 3) {
            throw new RuntimeException('no extra backup on a full server, or its limit changed');
        }
    } finally {
        app()->forgetInstance(InitiateBackupService::class);
        auth()->setUser($admin);
        Filament::setTenant(null);
        $server->backups()->delete();
        $server->delete();
        $owner->delete();
        $paper->delete();
    }
});
// Every step must have run: a step that never ran is a failure too.
$expected = 46;
if ($passed !== $expected) {
    echo "FAIL $passed of $expected steps passed\n";
    exit(1);
}
echo "All steps passed\n";
exit(0);
