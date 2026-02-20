<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PushNotificationResource\Pages;
use App\Jobs\SendPushNotificationJob;
use App\Models\PushNotification;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;

class PushNotificationResource extends Resource
{
    protected static ?string $model = PushNotification::class;

    protected static ?string $navigationIcon = 'heroicon-o-bell';
    protected static ?string $navigationLabel = 'إشعارات Push';
    protected static ?string $modelLabel = 'إشعار';
    protected static ?string $pluralModelLabel = 'إشعارات Push';
    protected static ?string $navigationGroup = 'الموقع';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->label('العنوان'),
                Forms\Components\Textarea::make('body')
                    ->required()
                    ->rows(4)
                    ->label('المحتوى'),
                Forms\Components\TextInput::make('url')
                    ->maxLength(2048)
                    ->url()
                    ->label('رابط عند الضغط (اختياري)')
                    ->helperText('مثال: /products أو رابط كامل https://example.com'),
                Forms\Components\TextInput::make('interest')
                    ->maxLength(255)
                    ->label('Pusher Beams Interest (اختياري)')
                    ->placeholder('hello')
                    ->helperText('لإشعارات Beams: اسم الـ interest (مثل hello). اتركه فارغاً لاستخدام الافتراضي.'),
                Forms\Components\Select::make('status')
                    ->options([
                        'draft' => 'مسودة',
                        'sent' => 'مرسل',
                        'failed' => 'فشل',
                    ])
                    ->default('draft')
                    ->disabled()
                    ->dehydrated(false)
                    ->label('الحالة'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('العنوان')
                    ->searchable()
                    ->limit(40),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'sent' => 'success',
                        'failed' => 'danger',
                        'sending' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('sent_count')
                    ->label('تم الإرسال'),
                Tables\Columns\TextColumn::make('failed_count')
                    ->label('فشل'),
                Tables\Columns\TextColumn::make('sent_at')
                    ->label('وقت الإرسال')
                    ->dateTime(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Action::make('send_now')
                    ->label('إرسال الآن')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (PushNotification $record): bool => $record->status !== 'sending')
                    ->action(function (PushNotification $record): void {
                        SendPushNotificationJob::dispatch($record->id);

                        Notification::make()
                            ->success()
                            ->title('تمت جدولة الإرسال')
                            ->body('سيتم إرسال إشعار Push في الخلفية حالاً.')
                            ->send();
                    }),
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
            'index' => Pages\ListPushNotifications::route('/'),
            'create' => Pages\CreatePushNotification::route('/create'),
            'edit' => Pages\EditPushNotification::route('/{record}/edit'),
        ];
    }
}
