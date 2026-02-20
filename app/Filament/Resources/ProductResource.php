<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'المنتجات';
    protected static ?string $modelLabel = 'منتج';
    protected static ?string $pluralModelLabel = 'المنتجات';
    protected static ?string $navigationGroup = 'الموقع';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('البيانات الأساسية')->schema([
                    Forms\Components\Select::make('category_id')
                        ->options(fn () => Category::getTreeOptionsForSelect())
                        ->required()
                        ->searchable()
                        ->label('التصنيف')
                        ->helperText('اختر التصنيف أو التصنيف الفرعي من الشجرة'),
                    Forms\Components\Select::make('brand_id')
                        ->relationship('brand', 'name')
                        ->required()
                        ->searchable()
                        ->label('العلامة التجارية'),
                    Forms\Components\TextInput::make('name_ar')
                        ->required()
                        ->maxLength(255)
                        ->label('الاسم بالعربية'),
                    Forms\Components\TextInput::make('name_en')
                        ->maxLength(255)
                        ->label('الاسم بالإنجليزية'),
                    Forms\Components\Textarea::make('description')
                        ->required()
                        ->columnSpanFull()
                        ->label('الوصف'),
                ])->columns(2),
                Forms\Components\Section::make('السعر والعرض')->schema([
                    Forms\Components\TextInput::make('price')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->label('السعر'),
                    Forms\Components\TextInput::make('old_price')
                        ->numeric()
                        ->minValue(0)
                        ->label('السعر القديم (اختياري)'),
                    Forms\Components\FileUpload::make('image')
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios([
                            null,
                            '16:9',
                            '4:3',
                            '1:1',
                        ])
                        ->maxSize(5120) // 5MB
                        ->multiple()
                        ->label('صور المنتج (رفع / سحب / لصق)')
                        ->helperText('ارفع ملفات أو اسحب وأفلت أو الصق صورة (Ctrl+V). تُحفظ الصور محلياً فقط (لا روابط خارجية).')
                        ->formatStateUsing(function ($state) {
                            if (empty($state)) {
                                return null;
                            }
                            $arr = is_array($state) ? $state : [$state];
                            return array_values(array_filter($arr, fn ($v) => is_string($v) && $v !== '' && ! str_starts_with($v, 'http')));
                        })
                        ->columnSpanFull(),
                    Forms\Components\ViewField::make('paste_image_zone')
                        ->label('')
                        ->view('filament.components.paste-image-zone')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('video_url')
                        ->label('رابط فيديو (YouTube أو رابط مباشر)')
                        ->maxLength(2048)
                        ->url()
                        ->helperText('يمكنك إدخال رابط YouTube / Vimeo أو رابط ملف فيديو مباشر.'),
                    Forms\Components\FileUpload::make('video_path')
                        ->label('رفع فيديو للمنتج')
                        ->disk('public')
                        ->directory('products/videos')
                        ->visibility('public')
                        ->acceptedFileTypes([
                            'video/mp4',
                            'video/webm',
                            'video/ogg',
                        ])
                        ->maxSize(51200) // 50MB
                        ->helperText('صيغة MP4 / WebM / Ogg، حد أقصى 50 ميجابايت.')
                        ->columnSpanFull(),
                    Forms\Components\FileUpload::make('brochure_path')
                        ->label('كتيب المنتج (PDF)')
                        ->disk('public')
                        ->directory('products/brochures')
                        ->visibility('public')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(20480) // 20MB
                        ->helperText('ملف PDF لكتيب أو مواصفات المنتج (حد أقصى 20 ميجابايت).')
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('badge')
                        ->maxLength(255)
                        ->label('الشارة (مثل: الأكثر مبيعاً)'),
                    Forms\Components\Toggle::make('in_stock')
                        ->default(true)
                        ->label('متوفر'),
                ])->columns(2),
                Forms\Components\Section::make('التقييم وآلات الطباعة')->schema([
                    Forms\Components\TextInput::make('rating')
                        ->numeric()
                        ->minValue(0)->maxValue(5)
                        ->step(0.1)
                        ->default(0)
                        ->label('التقييم'),
                    Forms\Components\TextInput::make('reviews')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->label('عدد التقييمات'),
                    Forms\Components\TextInput::make('machine_type')
                        ->maxLength(255)
                        ->label('نوع الآلة (مثل uv-printing)'),
                    Forms\Components\TextInput::make('machine_sub_type')
                        ->maxLength(255)
                        ->label('الموديل الفرعي (مثل uv-60x90)'),
                    Forms\Components\Textarea::make('features')
                        ->label('الميزات (سطر واحد لكل ميزة)')
                        ->helperText('اكتب كل ميزة في سطر جديد')
                        ->columnSpanFull()
                        ->dehydrateStateUsing(fn ($state) => is_array($state) ? $state : array_filter(array_map('trim', explode("\n", (string) $state))))
                        ->formatStateUsing(fn ($state) => is_array($state) ? implode("\n", $state) : $state),
                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->label('ترتيب العرض'),
                ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('صورة')
                    ->getStateUsing(function ($record) {
                        $img = $record->image;
                        if (! $img) {
                            return null;
                        }
                        $arr = is_array($img) ? $img : [$img];
                        $first = $arr[0] ?? null;
                        if (! $first) {
                            return null;
                        }
                        if (str_starts_with($first, 'http')) {
                            return url('/api/v1/image-proxy?url=' . rawurlencode($first));
                        }
                        return \Illuminate\Support\Facades\Storage::disk('public')->url($first);
                    })
                    ->circular()
                    ->extraImgAttributes(['loading' => 'lazy']),
                Tables\Columns\TextColumn::make('name_ar')->label('الاسم')->searchable()->limit(40),
                Tables\Columns\TextColumn::make('category.name_ar')->label('التصنيف'),
                Tables\Columns\TextColumn::make('brand.name')->label('العلامة'),
                Tables\Columns\TextColumn::make('price')->label('السعر')->money('USD'),
                Tables\Columns\IconColumn::make('in_stock')->label('متوفر')->boolean(),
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
