<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PushSubscriptionResource\Pages;
use App\Models\PushSubscription;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;

class PushSubscriptionResource extends Resource
{
    protected static ?string $model = PushSubscription::class;

    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';
    protected static ?string $navigationLabel = 'مشتركو Push';
    protected static ?string $modelLabel = 'اشتراك';
    protected static ?string $pluralModelLabel = 'مشتركو Push';
    protected static ?string $navigationGroup = 'الموقع';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('endpoint')
                    ->label('Endpoint')
                    ->limit(60)
                    ->tooltip(fn (PushSubscription $record): string => $record->endpoint),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('نشط')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_seen_at')
                    ->label('آخر تفاعل')
                    ->dateTime(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('آخر تحديث')
                    ->dateTime(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->actions([
                Action::make('toggle_active')
                    ->label(fn (PushSubscription $record): string => $record->is_active ? 'تعطيل' : 'تفعيل')
                    ->color(fn (PushSubscription $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(fn (PushSubscription $record) => $record->update(['is_active' => ! $record->is_active])),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPushSubscriptions::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
