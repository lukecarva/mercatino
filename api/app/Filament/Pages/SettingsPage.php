<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SettingsPage extends Page
{
    protected static \BackedEnum|string|null $navigationIcon  = 'heroicon-o-cog-6-tooth';
    protected static \UnitEnum|string|null   $navigationGroup = null;
    protected static ?string                 $navigationLabel = 'Configurações';
    protected static ?string                 $title           = 'Configurações gerais';
    protected static ?int                    $navigationSort  = 99;

    protected string $view = 'filament.pages.settings';

    // ── Identidade ────────────────────────────────────────────────────────
    public string $app_name    = '';
    public string $app_tagline = '';
    public string $app_logo    = '';

    // ── Plataforma ────────────────────────────────────────────────────────
    public string $payout_release_days = '7';

    private static array $defaults = [
        'app.name'             => 'Marketplace',
        'app.tagline'          => '',
        'app.logo'             => '',
        'platform.payout_days' => '7',
    ];

    public function mount(): void
    {
        $vals = Setting::many(array_keys(self::$defaults));

        $this->app_name            = $vals['app.name']            ?? self::$defaults['app.name'];
        $this->app_tagline         = $vals['app.tagline']          ?? '';
        $this->app_logo            = $vals['app.logo']             ?? '';
        $this->payout_release_days = $vals['platform.payout_days'] ?? '7';
    }

    public function save(): void
    {
        Setting::set('app.name',             $this->app_name);
        Setting::set('app.tagline',          $this->app_tagline);
        Setting::set('app.logo',             $this->app_logo);
        Setting::set('platform.payout_days', $this->payout_release_days);

        Notification::make()
            ->title('Configurações salvas com sucesso!')
            ->success()
            ->send();
    }
}
