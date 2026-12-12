<?php

namespace App\Providers;

use App\Models\McpOAuthAccessToken;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\MainAccountMode::class);

        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Passport::useTokenModel(McpOAuthAccessToken::class);
        Passport::tokensCan([
            'mcp:use' => 'Akses Kamerakita MCP Server',
        ]);
        Passport::authorizationView(fn (array $parameters) => view('admin.integrations.mcp-authorize', $parameters));

        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Login::class,
            function (\Illuminate\Auth\Events\Login $event) {
                if (\App\Services\AccountPovService::isSuppressingAuthEvents()) {
                    return;
                }

                \App\Services\ActivityLogger::log('auth.login', "Pengguna {$event->user->name} ({$event->user->email}) berhasil login.");
            }
        );

        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Logout::class,
            function (\Illuminate\Auth\Events\Logout $event) {
                if (\App\Services\AccountPovService::isSuppressingAuthEvents()) {
                    return;
                }

                if ($event->user) {
                    \App\Services\ActivityLogger::log('auth.logout', "Pengguna {$event->user->name} ({$event->user->email}) telah logout.");
                }
            }
        );

        \Illuminate\Support\Facades\Queue::failing(function (\Illuminate\Queue\Events\JobFailed $event): void {
            app(\App\Services\ErrorAlertService::class)->handle($event->exception, [
                'job' => $event->job->resolveName(),
                'queue' => $event->job->getQueue(),
                'connection' => $event->connectionName,
            ]);
        });
    }
}
