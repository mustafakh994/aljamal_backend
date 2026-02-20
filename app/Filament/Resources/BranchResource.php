<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BranchResource\Pages;
use App\Models\Branch;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    protected static ?string $navigationLabel = 'الفروع';
    protected static ?string $modelLabel = 'فرع';
    protected static ?string $pluralModelLabel = 'الفروع';
    protected static ?string $navigationGroup = 'الموقع';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(255)->label('الاسم'),
                Forms\Components\TextInput::make('location')->required()->maxLength(255)->label('الموقع'),
                Forms\Components\Textarea::make('description')->label('الوصف')->columnSpanFull(),
                Forms\Components\TextInput::make('working_hours')->required()->maxLength(255)->label('ساعات العمل'),
                Forms\Components\Textarea::make('phones')
                    ->label('أرقام الهواتف (سطر لكل رقم)')
                    ->dehydrateStateUsing(fn ($state) => is_array($state) ? $state : array_filter(array_map('trim', explode("\n", (string) $state))))
                    ->formatStateUsing(fn ($state) => is_array($state) ? implode("\n", $state) : $state),
                Forms\Components\TextInput::make('map_url')->url()->maxLength(500)->label('رابط الخريطة'),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->label('ترتيب العرض'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('الاسم')->searchable(),
                Tables\Columns\TextColumn::make('location')->label('الموقع'),
                Tables\Columns\TextColumn::make('sort_order')->label('الترتيب')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([
                Tables\Actions\DeleteBulkAction::make(),
            ])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBranches::route('/'),
            'create' => Pages\CreateBranch::route('/create'),
            'edit' => Pages\EditBranch::route('/{record}/edit'),
        ];
    }
}
