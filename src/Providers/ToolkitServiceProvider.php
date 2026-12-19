<?php

declare(strict_types=1);

namespace Simplify\Toolkit\Providers;

use App\Filament\Server\Pages\Console;
use App\Models\ActivityLog;
use App\Models\Server;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Simplify\Toolkit\Filament\Components\SoftwareSection;
use Simplify\Toolkit\Livewire\CurseForgeConnection;
use Simplify\Toolkit\Livewire\ToolkitSettingsForm;
use Simplify\Toolkit\Services\AutomaticBackups;
use Simplify\Toolkit\Services\EmbedDetails;
use Simplify\Toolkit\Services\PackUpdate;
use Simplify\Toolkit\Services\QuickCommands;
use Simplify\Toolkit\Services\RestartReminder;
use Simplify\Toolkit\Services\SettingsSections;
use Simplify\Toolkit\Services\ToolkitProblems;
use Simplify\Toolkit\ToolkitAddon;
use Throwable;

final class ToolkitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Only the class name is stored: without Simplify, ToolkitAddon is never loaded. See Simplify's ADDONS.md.
        $this->app->tag([ToolkitAddon::class], 'simplify.addons');
        // The logs behind Toolkit's errors for Simplify Explain's question button; without Explain nobody asks.
        $this->app->tag([ToolkitProblems::class], 'simplify.problems');
        // Server software (other software, version or modpack) on Toolkit's Settings page of a Minecraft server.
        $this->app->tag([SoftwareSection::class], SettingsSections::TAG);
    }

    public function boot(): void
    {
        // The CurseForge row on Simplify's Connections page; its own popups post back to it by this name.
        Livewire::component('simplify-toolkit-curseforge-connection', CurseForgeConnection::class);
        // Toolkit's settings, in Simplify settings › Add-ons and on Toolkit's own settings page.
        Livewire::component(ToolkitSettingsForm::NAME, ToolkitSettingsForm::class);
        // Quick commands above the console of a Minecraft server, on a phone; with or without Simplify.
        FilamentView::registerRenderHook(
            PanelsRenderHook::CONTENT_END,
            fn () => ($server = Filament::getTenant()) instanceof Server && QuickCommands::shownFor($server) ? view('simplify-toolkit::console.quick-commands') : '',
            scopes: Console::class,
        );
        // Players, version and modpack in Simplify Embed's public server list. A plain event name: without Simplify
        // Embed nobody fires it.
        Event::listen('simplify.embed.server', fn (Server $server, bool $running) => EmbedDetails::for($server, $running));
        // Planned restarts, and reminders of servers that started since; Pelican's own scheduler runs it.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(fn () => RestartReminder::tick())->everyMinute()->name('simplify-toolkit-restarts')->withoutOverlapping();
            $schedule->call(fn () => AutomaticBackups::tick())->everyMinute()->name('simplify-toolkit-backups')->withoutOverlapping();
            // Update pack waits for Wings at each step; the next step at the next minute.
            $schedule->call(fn () => PackUpdate::advanceAll())->everyMinute()->name('simplify-toolkit-pack-updates')->withoutOverlapping();
        });
        // A pack update waits for this installation: start the server now rather than at the next minute.
        Event::listen('App\\Events\\Server\\Installed', function (object $event): void {
            if (isset($event->server) && $event->server instanceof Server) {
                $server = $event->server;
                $this->app->terminating(function () use ($server): void {
                    if (PackUpdate::running($server)) {
                        PackUpdate::advance($server);
                    }
                });
            }
        });
        // Saved in Pelican's file manager (its pages log this event with the server as tenant).
        ActivityLog::created(function (ActivityLog $log): void {
            if ($log->event === 'server:file.write' && ($server = Filament::getTenant()) instanceof Server) {
                RestartReminder::fileSaved($server);
            }
        });
        // New servers get automatic backups with the panel's values, as in PelicanSimplify 0.7.0.
        Server::created(function (Server $server): void {
            try {
                if (AutomaticBackups::panel()->enabled) {
                    AutomaticBackups::start($server);
                }
            } catch (Throwable $error) {
                report($error);
            }
        });
    }
}
