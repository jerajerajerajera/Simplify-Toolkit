<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Filament\Server\Pages;

use App\Models\Server;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Simplify\Toolkit\Services\Modpack;
use Simplify\Toolkit\Services\PackUpdate;
use Throwable;

/**
 * The modpack a server runs, in the server's own menu (V71): its name, the installed version and Update pack. Only on a
 * server with a pack from a site Toolkit knows, for who may reinstall and make backups there. The menu shows the new
 * version as soon as one is out.
 *
 * @property Schema $form
 */
final class ModpackPage extends Page implements HasSchemas
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'tabler-packages';

    protected static ?int $navigationSort = 9;

    protected static ?string $slug = 'modpack';

    protected string $view = 'simplify-toolkit::pages.modpack';

    /** The pack, looked up once per request (PackUpdate::pack). */
    private bool $packLoaded = false;

    /** @var array<string, mixed>|null */
    private ?array $packInfo = null;

    public static function canAccess(): bool
    {
        $server = Filament::getTenant();

        return $server instanceof Server && ! $server->isSuspended() && PackUpdate::canUse($server) && PackUpdate::isPack($server);
    }

    public static function getNavigationLabel(): string
    {
        return __('simplify-toolkit::modpack.title');
    }

    /** The new version, while one is out; Simplify shows it as a dot. */
    public static function getNavigationBadge(): ?string
    {
        $server = Filament::getTenant();

        return $server instanceof Server ? PackUpdate::known($server) : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        $version = self::getNavigationBadge();

        return $version === null ? null : __('simplify-toolkit::modpack.update_to', ['version' => $version]);
    }

    public function getTitle(): string
    {
        return __('simplify-toolkit::modpack.title');
    }

    public function server(): Server
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return $server;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    /** @return array<string, mixed>|null the pack with its versions, or null when its site does not answer */
    private function pack(): ?array
    {
        if ($this->packLoaded === false) {
            $this->packLoaded = true;
            try {
                $this->packInfo = PackUpdate::pack($this->server());
            } catch (Throwable $error) {
                report($error);
                $this->packInfo = null;
            }
        }

        return $this->packInfo;
    }

    /** "Don't remind me" and "Remind me again": the card and the menu, for everyone on this server. */
    public function remind(bool $on): void
    {
        abort_unless(self::canAccess(), 403);
        PackUpdate::remind($this->server(), $on);
        // The menu beside the page draws the dot, so the page loads again.
        $this->redirect(self::getUrl());
    }

    public function form(Schema $schema): Schema
    {
        $server = $this->server();
        $t = fn (string $key, array $replace = []) => __('simplify-toolkit::modpack.'.$key, $replace);

        return $schema->components([
            Section::make($this->getTitle())->description($this->pack()['title'] ?? Modpack::label($server))->schema([
                // While an update runs the card shows its steps, also when the pack's site stopped answering.
                Text::make($t('no_answer'))->color('gray')->visible(fn () => $this->pack() === null && ! PackUpdate::running($server)),
                Actions::make([
                    Action::make('updatePack')
                        ->view('simplify-toolkit::components.pack-update')
                        ->viewData(function () use ($server): array {
                            // While the page is open, each refresh moves the update too (the scheduler does it otherwise).
                            if (PackUpdate::running($server)) {
                                PackUpdate::advance($server);
                                $this->packLoaded = false;
                            }

                            return ['pack' => $this->pack() ?? ['title' => Modpack::label($server), 'installed' => null, 'installed_label' => null, 'versions' => [], 'newest' => null], 'progress' => PackUpdate::current($server), 'running' => PackUpdate::running($server)];
                        })
                        ->disabled(fn () => PackUpdate::running($server))
                        ->modalHeading(fn () => $t('heading', ['pack' => $this->pack()['title'] ?? '']))
                        ->modalDescription($t('steps'))
                        ->modalIcon('tabler-refresh')
                        ->modalWidth('md')
                        ->modalSubmitActionLabel($t('update_pack'))
                        ->fillForm(fn () => ['version' => (string) ($this->pack()['newest'] ?? ''), 'restart' => true])
                        ->schema([
                            Select::make('version')->label($t('version'))->required()->selectablePlaceholder(false)
                                ->options(function () use ($t): array {
                                    $pack = $this->pack() ?? ['versions' => [], 'newest' => null, 'installed' => null];
                                    $options = [];
                                    foreach ($pack['versions'] as $id => $label) {
                                        $options[(string) $id] = match ((string) $id) {
                                            (string) $pack['newest'] => $t('newest', ['version' => $label]),
                                            (string) $pack['installed'] => $t('installed_option', ['version' => $label]),
                                            default => $label,
                                        };
                                    }

                                    return $options;
                                }),
                            Toggle::make('restart')->label($t('restart')),
                        ])
                        ->action(function (array $data, Action $action) use ($server): void {
                            try {
                                PackUpdate::begin($server, user(), (string) ($data['version'] ?? ''), (bool) ($data['restart'] ?? true));
                            } catch (ValidationException $exception) {
                                Notification::make()->warning()->title((string) collect($exception->errors())->flatten()->first())->send();
                                $action->halt();
                            }
                        }),
                ])->visible(fn () => $this->pack() !== null || PackUpdate::running($server)),
            ]),
        ]);
    }
}
