<?php

namespace App\Filament\Resources\CategoryResource\Pages;

use App\Filament\Resources\CategoryResource;
use Filament\Actions;
use Illuminate\Database\Eloquent\Model;
use SolutionForest\FilamentTree\Resources\Pages\TreePage;

class ListCategories extends TreePage
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    // Enable drag and drop reordering
    protected function canReorder(): bool
    {
        return true;
    }

    /**
     * Use a single safe Heroicon so the tree never tries to load a missing component.
     * The package uses <x-dynamic-component :component="$icon" />; names like
     * heroicon-o-droplet may not exist in the installed icon set.
     */
    public function getTreeRecordIcon(?Model $record = null): ?string
    {
        return 'heroicon-o-folder';
    }
}
