<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Usuários';
    protected static ?string $modelLabel = 'Usuário';
    protected static ?string $pluralModelLabel = 'Usuários';
    protected static ?int $navigationSort = 1;

    // ── Helpers ─────────────────────────────────────────────────────────────

    private static function fmtCents(int $cents): string
    {
        return 'R$ ' . number_format($cents / 100, 2, ',', '.');
    }

    private static function identityLabel(?string $status): string
    {
        return match ($status) {
            'verified' => '✅ Verificado',
            'rejected' => '❌ Reprovado',
            default    => '⏳ Pendente',
        };
    }

    // ── Form ─────────────────────────────────────────────────────────────────

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([

            // ── 1. Dados pessoais ────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Dados pessoais')->schema([
                Forms\Components\FileUpload::make('avatar')
                    ->label('Avatar')
                    ->image()
                    ->disk('public')
                    ->directory('avatars')
                    ->imagePreviewHeight('80')
                    ->avatar()
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('name')
                    ->label('Nome')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('email')
                    ->label('E-mail')
                    ->email()
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('phone')
                    ->label('Telefone')
                    ->maxLength(20),

                Forms\Components\Placeholder::make('email_verified_at')
                    ->label('E-mail verificado em')
                    ->content(fn ($record) => $record?->email_verified_at
                        ? $record->email_verified_at->format('d/m/Y H:i')
                        : '—'),

                Forms\Components\Placeholder::make('last_login_at')
                    ->label('Último acesso')
                    ->content(fn ($record) => $record?->last_login_at
                        ? $record->last_login_at->format('d/m/Y H:i')
                        : '—'),

                Forms\Components\Placeholder::make('created_at')
                    ->label('Cadastrado em')
                    ->content(fn ($record) => $record?->created_at
                        ? $record->created_at->format('d/m/Y H:i')
                        : '—'),
            ])->columns(2),

            // ── 2. Perfil de vendedor (somente leitura — editável pelo vendedor) ──
            \Filament\Schemas\Components\Section::make('Perfil de vendedor')
                ->schema([
                    Forms\Components\Placeholder::make('sp_store_name')
                        ->label('Nome da loja')
                        ->content(fn ($record) => $record?->sellerProfile?->store_name ?? '—'),

                    Forms\Components\Placeholder::make('sp_document')
                        ->label('CPF / CNPJ')
                        ->content(fn ($record) => $record?->sellerProfile?->document ?? '—'),

                    Forms\Components\Placeholder::make('sp_identity')
                        ->label('Verificação de identidade')
                        ->content(fn ($record) => self::identityLabel($record?->sellerProfile?->identity_status)),

                    Forms\Components\Placeholder::make('sp_identity_at')
                        ->label('Verificado em')
                        ->content(fn ($record) => $record?->sellerProfile?->identity_verified_at
                            ? $record->sellerProfile->identity_verified_at->format('d/m/Y')
                            : '—'),

                    Forms\Components\Placeholder::make('sp_terms_at')
                        ->label('Termos de vendedor aceitos em')
                        ->content(fn ($record) => $record?->sellerProfile?->seller_terms_accepted_at
                            ? $record->sellerProfile->seller_terms_accepted_at->format('d/m/Y H:i')
                            : '—'),

                    Forms\Components\Placeholder::make('sp_plan')
                        ->label('Plano atual')
                        ->content(fn ($record) => $record?->sellerProfile?->plan?->name ?? '—'),

                    Forms\Components\Placeholder::make('sp_rating')
                        ->label('Avaliação')
                        ->content(fn ($record) => $record?->sellerProfile
                            ? ($record->sellerProfile->rating_avg
                                ? number_format($record->sellerProfile->rating_avg, 1) . ' ⭐ (' . $record->sellerProfile->rating_count . ' avaliações)'
                                : 'Sem avaliações')
                            : '—'),
                ])
                ->columns(2)
                ->visible(fn ($record) => $record?->sellerProfile !== null),

            // ── 3. Resumo financeiro (vendedor) ─────────────────────────────
            \Filament\Schemas\Components\Section::make('Resumo financeiro')
                ->schema([
                    Forms\Components\Placeholder::make('fin_gmv')
                        ->label('Total de vendas (GMV)')
                        ->content(fn ($record) => self::fmtCents(
                            (int) ($record?->sellerProfile?->ledgerEntries()
                                ->where('type', 'like', '%credit%')
                                ->sum('amount_cents') ?? 0)
                        )),

                    Forms\Components\Placeholder::make('fin_balance')
                        ->label('Saldo atual')
                        ->content(fn ($record) => self::fmtCents(
                            (int) ($record?->sellerProfile?->ledgerEntries()
                                ->latest()->first()?->balance_after_cents ?? 0)
                        )),

                    Forms\Components\Placeholder::make('fin_withdrawn')
                        ->label('Total sacado')
                        ->content(fn ($record) => self::fmtCents(
                            (int) ($record?->sellerProfile?->withdrawals()
                                ->where('status', 'completed')
                                ->sum('amount_cents') ?? 0)
                        )),

                    Forms\Components\Placeholder::make('fin_pending_withdrawals')
                        ->label('Saques pendentes')
                        ->content(fn ($record) => self::fmtCents(
                            (int) ($record?->sellerProfile?->withdrawals()
                                ->whereIn('status', ['pending', 'processing'])
                                ->sum('amount_cents') ?? 0)
                        )),
                ])
                ->columns(4)
                ->visible(fn ($record) => $record?->sellerProfile !== null),

            // ── 4. Suspensão ─────────────────────────────────────────────────
            \Filament\Schemas\Components\Section::make('Suspensão de conta')->schema([
                Forms\Components\DateTimePicker::make('suspended_at')
                    ->label('Suspenso em'),

                Forms\Components\Textarea::make('suspension_reason')
                    ->label('Motivo da suspensão')
                    ->maxLength(500)
                    ->columnSpanFull(),
            ])->columns(2),

        ]);
    }

    // ── Table ─────────────────────────────────────────────────────────────────

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->disk('public')
                    ->circular()
                    ->width(36)
                    ->height(36)
                    ->defaultImageUrl(fn ($record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name) . '&background=E2402A&color=fff&size=36'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nome')
                    ->sortable()
                    ->searchable()
                    ->description(fn ($record) => $record->email),

                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefone')
                    ->toggleable(),

                Tables\Columns\IconColumn::make('email_verified_at')
                    ->label('E-mail')
                    ->boolean()
                    ->getStateUsing(fn ($record) => ! is_null($record->email_verified_at))
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-x-mark')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->email_verified_at
                        ? 'Verificado em ' . $record->email_verified_at->format('d/m/Y')
                        : 'Não verificado'),

                Tables\Columns\IconColumn::make('sellerProfile.id')
                    ->label('Vendedor')
                    ->boolean()
                    ->getStateUsing(fn ($record) => ! is_null($record->sellerProfile))
                    ->trueIcon('heroicon-o-building-storefront')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('primary')
                    ->falseColor('gray'),

                Tables\Columns\IconColumn::make('suspended_at')
                    ->label('Suspenso')
                    ->boolean()
                    ->getStateUsing(fn ($record) => ! is_null($record->suspended_at))
                    ->trueColor('danger')
                    ->falseColor('success'),

                Tables\Columns\TextColumn::make('last_login_at')
                    ->label('Último acesso')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado em')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\Filter::make('suspended')
                    ->label('Suspensos')
                    ->query(fn ($query) => $query->whereNotNull('suspended_at')),

                Tables\Filters\Filter::make('sellers')
                    ->label('Vendedores')
                    ->query(fn ($query) => $query->has('sellerProfile')),

                Tables\Filters\Filter::make('unverified')
                    ->label('E-mail não verificado')
                    ->query(fn ($query) => $query->whereNull('email_verified_at')),
            ])
            ->actions([
                Actions\EditAction::make(),

                // Verificar identidade do vendedor
                Actions\Action::make('verify_identity')
                    ->label('Verificar identidade')
                    ->icon('heroicon-o-shield-check')
                    ->color('success')
                    ->visible(fn ($record) => $record->sellerProfile
                        && $record->sellerProfile->identity_status !== 'verified')
                    ->requiresConfirmation()
                    ->modalDescription('Marcar a identidade deste vendedor como verificada. Confirma?')
                    ->action(fn ($record) => $record->sellerProfile?->update([
                        'identity_status'      => 'verified',
                        'identity_verified_at' => now(),
                    ])),

                // Forçar reset de senha
                Actions\Action::make('send_reset_email')
                    ->label('Resetar senha')
                    ->icon('heroicon-o-envelope')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Enviar e-mail de redefinição de senha para este usuário. Confirma?')
                    ->action(fn ($record) => Password::sendResetLink(['email' => $record->email])),

                // Suspender conta
                Actions\Action::make('suspend')
                    ->label('Suspender')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn ($record) => is_null($record->suspended_at))
                    ->form([
                        Forms\Components\Textarea::make('suspension_reason')
                            ->label('Motivo')
                            ->required(),
                    ])
                    ->action(fn ($record, array $data) => $record->update([
                        'suspended_at'      => now(),
                        'suspension_reason' => $data['suspension_reason'],
                    ])),

                // Reativar conta
                Actions\Action::make('unsuspend')
                    ->label('Reativar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => ! is_null($record->suspended_at))
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->update([
                        'suspended_at'      => null,
                        'suspension_reason' => null,
                    ])),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelationManagers(): array
    {
        return [
            RelationManagers\OrdersRelationManager::class,
            RelationManagers\ProductsRelationManager::class,
            RelationManagers\LedgerEntriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit'   => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
