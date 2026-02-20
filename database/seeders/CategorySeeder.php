<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Main nav categories
        $main = [
            ['slug' => 'printers', 'name_ar' => 'آلات الطباعة', 'icon' => 'Printer', 'sort_order' => 1],
            ['slug' => 'ink-toner', 'name_ar' => 'أحبار وتونر', 'icon' => 'Droplet', 'sort_order' => 2],
            ['slug' => 'paper', 'name_ar' => 'ورق طباعة', 'icon' => 'FileText', 'sort_order' => 3],
            ['slug' => 'spare-parts', 'name_ar' => 'قطع غيار', 'icon' => 'Settings', 'sort_order' => 4],
            ['slug' => 'accessories', 'name_ar' => 'إكسسوارات', 'icon' => 'Layers', 'sort_order' => 5],
            ['slug' => 'large-format', 'name_ar' => 'طابعات عريضة', 'icon' => 'Monitor', 'sort_order' => 6],
        ];

        foreach ($main as $i => $row) {
            Category::updateOrCreate(
                ['slug' => $row['slug']],
                array_merge($row, ['sort_order' => $i + 1])
            );
        }

        $printersId = Category::where('slug', 'printers')->first()?->id;
        if (!$printersId) {
            return;
        }

        // Level 1: Direct children of "آلات الطباعة" (order as in image; sub-subcategories created in level2)
        $level1 = [
            ['slug' => 'flexo-printing', 'name_ar' => 'طابعات فلكس', 'sort_order' => 1],
            ['slug' => 'uv-printing', 'name_ar' => 'UV طابعات', 'sort_order' => 2],
            ['slug' => 'uv-dtf-printing', 'name_ar' => 'طابعة UV DTF', 'sort_order' => 3],
            ['slug' => 'flexo-laminating', 'name_ar' => 'ماكينات سلفان فلكس', 'sort_order' => 4],
            ['slug' => 'fiber-laser', 'name_ar' => 'ماكينات فايبر ليزر', 'sort_order' => 5],
            ['slug' => 'co2-laser', 'name_ar' => 'CO2 ماكينات ليزر', 'sort_order' => 6],
            ['slug' => 'cutter-plotter', 'name_ar' => 'قصاصات كتر', 'sort_order' => 7],
            ['slug' => 'office-cutters', 'name_ar' => 'مقاطع مكتبية', 'sort_order' => 8],
            ['slug' => 'heat-press', 'name_ar' => 'مكابس حرارية', 'sort_order' => 9],
            ['slug' => 'peeling-machines', 'name_ar' => 'ماكينات بشر', 'sort_order' => 10],
        ];

        foreach ($level1 as $row) {
            $cat = Category::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name_ar' => $row['name_ar'],
                    'parent_id' => $printersId,
                    'sort_order' => $row['sort_order'],
                ]
            );
        }

        // Level 2: Sub-subcategories (parent = one of the level-1 categories)
        $uvDtfId = Category::where('slug', 'uv-dtf-printing')->where('parent_id', $printersId)->first()?->id;
        $cutterId = Category::where('slug', 'cutter-plotter')->where('parent_id', $printersId)->first()?->id;
        $heatPressId = Category::where('slug', 'heat-press')->where('parent_id', $printersId)->first()?->id;
        $peelingId = Category::where('slug', 'peeling-machines')->where('parent_id', $printersId)->first()?->id;

        $level2 = [];
        if ($uvDtfId) {
            $level2[] = ['slug' => 'dtf-printing', 'name_ar' => 'DTF طابعات', 'parent_id' => $uvDtfId, 'sort_order' => 1];
        }
        if ($cutterId) {
            $level2[] = ['slug' => 'laminating-machines', 'name_ar' => 'ماكينات سلفان', 'parent_id' => $cutterId, 'sort_order' => 1];
        }
        if ($heatPressId) {
            $level2[] = ['slug' => 'date-stamps', 'name_ar' => 'مقبض طباعة تاريخ', 'parent_id' => $heatPressId, 'sort_order' => 1];
        }
        if ($peelingId) {
            $level2[] = ['slug' => 'paper-punching', 'name_ar' => 'آلات تخريم ورق', 'parent_id' => $peelingId, 'sort_order' => 1];
        }

        foreach ($level2 as $row) {
            Category::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name_ar' => $row['name_ar'],
                    'parent_id' => $row['parent_id'],
                    'sort_order' => $row['sort_order'],
                ]
            );
        }
    }
}
