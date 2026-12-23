<?php

namespace App\Providers;

use App\Mail\Transport\BrevoApiTransport;
use App\Repositories\ArticleRepository;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\Repositories\Contracts\FacilityConfirmationRepositoryInterface;
use App\Repositories\Contracts\FacilityFeedbackRepositoryInterface;
use App\Repositories\FacilityConfirmationRepository;
use App\Repositories\FacilityFeedbackRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\ExportRepositoryInterface;
use App\Repositories\Contracts\ModerationRepositoryInterface;
use App\Repositories\Contracts\MapLocationRepositoryInterface;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\ValidationRepositoryInterface;
use App\Repositories\MapLocationRepository;
use App\Repositories\ModerationRepository;
use App\Repositories\ReportRepository;
use App\Repositories\ExportRepository;
use App\Repositories\UserRepository;
use App\Repositories\ValidationRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(ReportRepositoryInterface::class, ReportRepository::class);
        $this->app->bind(ValidationRepositoryInterface::class, ValidationRepository::class);
        $this->app->bind(MapLocationRepositoryInterface::class, MapLocationRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, CategoryRepository::class);
        $this->app->bind(ArticleRepositoryInterface::class, ArticleRepository::class);
        $this->app->bind(ExportRepositoryInterface::class, ExportRepository::class);
        $this->app->bind(ModerationRepositoryInterface::class, ModerationRepository::class);
        $this->app->bind(FacilityFeedbackRepositoryInterface::class, FacilityFeedbackRepository::class);
        $this->app->bind(FacilityConfirmationRepositoryInterface::class, FacilityConfirmationRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') !== 'local' || request()->header('x-forwarded-proto') === 'https' || str_contains(config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        Mail::extend('brevo', function (array $config) {
            return new BrevoApiTransport(
                (string) ($config['api_key'] ?? ''),
                (string) ($config['endpoint'] ?? 'https://api.brevo.com/v3/smtp/email'),
                $config['sender_email'] ?? config('mail.from.address'),
                $config['sender_name'] ?? config('mail.from.name'),
            );
        });

        View::composer('layouts.app', function ($view) {
            if (Auth::check() && Auth::user()->role === 'admin') {
                $view->with('adminPendingFeedbackCount', \App\Models\FacilityFeedback::where('status', 'pending')->count());
                $view->with('adminRecommendationCount', \App\Models\MapLocation::where('status', '!=', 'inactive')
                    ->whereNotNull('publish_date')
                    ->whereNotNull('community_recommended_at')
                    ->count());
            }
        });
    }
}
