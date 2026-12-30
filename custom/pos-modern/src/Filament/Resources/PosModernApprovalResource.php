<?php

namespace Aureus\PosModern\Filament\Resources;

use Aureus\PosModern\Filament\Resources\PosModernApprovalResource\Pages;
use Aureus\PosModern\Models\PosModernApprovalRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Webkul\PointOfSale\Filament\Admin\Clusters\Configurations;

class PosModernApprovalResource extends Resource
{
    protected static ?string $model = PosModernApprovalRequest::class;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $slug = 'approvals';

    protected static ?int $navigationSort = 4;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Solicitudes pendientes';

    protected static ?string $modelLabel = 'Solicitud';

    protected static ?string $pluralModelLabel = 'Solicitudes pendientes';

    protected static function isAdminUser(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if (! empty($user->is_default)) {
            return true;
        }

        return method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['Admin', 'admin', 'super_admin', 'Super Admin']);
    }

    public static function canAccess(): bool
    {
        return static::isAdminUser();
    }

    public static function canViewAny(): bool
    {
        return static::isAdminUser();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::isAdminUser();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::isAdminUser()) {
            return null;
        }

        try {
            $count = PosModernApprovalRequest::query()->where('status', 'pending')->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order.reference')
                    ->label('Pedido')
                    ->searchable()
                    ->default('—'),

                TextColumn::make('requester.name')
                    ->label('Vendedor')
                    ->searchable()
                    ->default('—'),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'cancel' ? 'Cancelación' : 'Devolución')
                    ->color(fn (string $state): string => $state === 'cancel' ? 'danger' : 'warning'),

                TextColumn::make('reason')
                    ->label('Motivo')
                    ->limit(50)
                    ->wrap(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'approved' => 'Aprobada',
                        'rejected' => 'Rechazada',
                        default    => 'Pendiente',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default    => 'warning',
                    }),

                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending'  => 'Pendientes',
                        'approved' => 'Aprobadas',
                        'rejected' => 'Rechazadas',
                    ])
                    ->default('pending'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Aprobar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (PosModernApprovalRequest $record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (PosModernApprovalRequest $record): void {
                        $record->update([
                            'status'      => 'approved',
                            'reviewed_by' => Auth::id(),
                            'reviewed_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Solicitud aprobada')
                            ->success()
                            ->send();
                    }),

                Action::make('reject')
                    ->label('Rechazar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PosModernApprovalRequest $record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (PosModernApprovalRequest $record): void {
                        $record->update([
                            'status'      => 'rejected',
                            'reviewed_by' => Auth::id(),
                            'reviewed_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Solicitud rechazada')
                            ->warning()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosModernApprovals::route('/'),
        ];
    }
}
