<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'HP', 'Canon', 'Epson', 'Brother', 'Samsung', 'Xerox', 'Ricoh', 'Konica Minolta',
            'الجمال', // مؤسسة الجمال للطباعة (for imported algamal-print.com products)
        ];
        foreach ($names as $i => $name) {
            Brand::firstOrCreate(
                ['name' => $name],
                ['sort_order' => $i + 1]
            );
        }
    }
}
