<?php

namespace Aureus\SaasManager\Filament\Resources;

use Aureus\SaasManager\Filament\Resources\TableColumnDefaultResource\Pages;
use Aureus\SaasManager\Models\TableColumnDefault;
use Aureus\SaasManager\Services\TableColumnManagerService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TableColumnDefaultResource extends Resource
{
    protected static ?string $model = TableColumnDefault::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-view-columns';

    protected static ?string $navigationLabel = 'Columnas por Defecto';

    protected static ?string $modelLabel = 'Configuración de Columnas';

    protected static ?string $pluralModelLabel = 'Columnas por Defecto';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('module_name')
                    ->label('Módulo')
                    ->badge()
                    ->color('info')
                    ->state(fn (TableColumnDefault $record): string => TableColumnManagerService::resolveModuleForKey($record->table_key)),

                TextColumn::make('tenant.name')
                    ->label('Empresa')
                    ->default('Empresa Base (Default Global)')
                    ->badge()
                    ->color(fn ($record) => $record->tenant_id === null ? 'primary' : 'gray'),

                TextColumn::make('table_label')
                    ->label('Tabla / Grupo')
                    ->state(fn (TableColumnDefault $record): string => TableColumnManagerService::resolveTableLabel($record->table_key, $record->table_label))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('columns_state')
                    ->label('Orden de Columnas Visibles')
                    ->state(function (TableColumnDefault $record): string {
                        $state = $record->columns_state;
                        if (! is_array($state)) {
                            return '—';
                        }

                        $labels = collect($state)
                            ->filter(fn ($col) => is_array($col) && ! empty($col['isToggled']))
                            ->map(fn ($col) => filled($col['label'] ?? null) ? $col['label'] : ($col['name'] ?? ''))
                            ->filter()
                            ->values();

                        return $labels->isNotEmpty() ? $labels->implode(' → ') : '—';
                    })
                    ->wrap(),

                IconColumn::make('was_reordered')
                    ->label('Reordenada')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('reorder_columns')
                    ->label('Ordenar columnas')
                    ->icon('heroicon-o-arrows-up-down')
                    ->color('primary')
                    ->modalHeading(fn (TableColumnDefault $record): string => 'Ordenar columnas: ' . TableColumnManagerService::resolveTableLabel($record->table_key, $record->table_label))
                    ->modalDescription('Arrastra las filas (⋮⋮) para definir el orden de izquierda a derecha y activa/desactiva qué columnas se muestran.')
                    ->modalWidth('lg')
                    ->fillForm(function (TableColumnDefault $record): array {
                        $items = collect($record->columns_state ?? [])
                            ->filter(fn ($col) => is_array($col) && filled($col['name'] ?? null))
                            ->map(fn ($col) => [
                                'name'      => $col['name'],
                                'label'     => filled($col['label'] ?? null) ? $col['label'] : $col['name'],
                                'isToggled' => (bool) ($col['isToggled'] ?? false),
                            ])
                            ->values()
                            ->all();

                        return ['columns_items' => $items];
                    })
                    ->schema([
                        Repeater::make('columns_items')
                            ->hiddenLabel()
                            ->reorderable()
                            ->addable(false)
                            ->deletable(false)
                            ->collapsible(false)
                            ->schema([
                                Hidden::make('name'),
                                Hidden::make('label'),
                                Toggle::make('isToggled')
                                    ->label('Visible')
                                    ->inline(false)
                                    ->columnSpan(1),
                                TextInput::make('label')
                                    ->label('Columna')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->columnSpan(3),
                            ])
                            ->columns(4),
                    ])
                    ->action(function (TableColumnDefault $record, array $data): void {
                        $items = collect($data['columns_items'] ?? [])
                            ->filter(fn ($col) => is_array($col) && filled($col['name'] ?? null))
                            ->map(fn ($col) => [
                                'name'      => $col['name'],
                                'label'     => $col['label'] ?? $col['name'],
                                'isToggled' => (bool) ($col['isToggled'] ?? false),
                            ])
                            ->values()
                            ->all();

                        $canonicalKey = TableColumnManagerService::resolveCanonicalTableKey($record->table_key);
                        $label = TableColumnManagerService::resolveTableLabel($canonicalKey, $record->table_label);

                        TableColumnManagerService::saveForTenant(
                            $canonicalKey,
                            $record->tenant_id,
                            $items,
                            true,
                            $label
                        );

                        Notification::make()
                            ->title('Orden de columnas guardado')
                            ->body("Se actualizó el orden para {$label}.")
                            ->success()
                            ->send();
                    }),

                Action::make('promote_global')
                    ->label('Fijar como Default (Empresa Base)')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->visible(fn (TableColumnDefault $record) => $record->tenant_id !== null)
                    ->requiresConfirmation()
                    ->action(function (TableColumnDefault $record) {
                        $canonicalKey = TableColumnManagerService::resolveCanonicalTableKey($record->table_key);
                        $label = TableColumnManagerService::resolveTableLabel($canonicalKey, $record->table_label);

                        TableColumnManagerService::saveForTenant(
                            $canonicalKey,
                            null,
                            $record->columns_state,
                            (bool) $record->was_reordered,
                            $label
                        );

                        Notification::make()
                            ->title('Default de Empresa Base actualizado')
                            ->body("Todas las empresas nuevas o reseteadas usarán este orden para {$label}.")
                            ->success()
                            ->send();
                    }),

                DeleteAction::make()
                    ->label('Restablecer'),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTableColumnDefaults::route('/'),
        ];
    }
}
