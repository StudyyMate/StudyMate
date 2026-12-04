<?php

namespace App\Providers;

use App\Http\Controllers\ChatController;
use App\Http\Controllers\NotificationController;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');

        View::composer('components.topbar', function ($view) {
            /** @var User|null $user */
            $user = Auth::user();

            if (!$user || !Schema::hasTable('jadwals')) {
                $view->with([
                    'notifEnabled'        => false,
                    'notifCount'          => 0,
                    'recentNotifications' => [],
                ]);
                return;
            }

            $payload = NotificationController::getNotificationsForUser($user);

            $view->with([
                'notifEnabled'        => $payload['enabled'],
                'notifCount'          => $payload['count'],
                'recentNotifications' => $payload['notifications'],
            ]);
        });

        View::composer('layouts.nav', function ($view) {
            $userId = Auth::id();
            $unreadChatCount = ($userId && Schema::hasTable('chats'))
                ? ChatController::getUnreadCountForUser((int) $userId)
                : 0;

            $view->with('unreadChatCount', $unreadChatCount);
        });
    }
}
