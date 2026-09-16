<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\FinancialDashboard;
use App\Filament\Pages\SettingsPage;
use App\Filament\Resources\BlockedMessageResource;
use App\Filament\Resources\BrandResource;
use App\Filament\Resources\CategoryResource;
use App\Filament\Resources\DisputeResource;
use App\Filament\Resources\HeroCategoryResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\PlanResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ReviewResource;
use App\Filament\Resources\TopbarMessageResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\WithdrawalResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->brandName('Marketplace Admin')
            ->resources([
                UserResource::class,
                ProductResource::class,
                OrderResource::class,
                PlanResource::class,
                CategoryResource::class,
                HeroCategoryResource::class,
                BrandResource::class,
                WithdrawalResource::class,
                ReviewResource::class,
                DisputeResource::class,
                BlockedMessageResource::class,
                TopbarMessageResource::class,
            ])
            ->pages([
                Dashboard::class,
                FinancialDashboard::class,
                SettingsPage::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
