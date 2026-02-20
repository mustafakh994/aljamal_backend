<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::insert([
            [
                'name' => 'فرع سرمدا',
                'location' => 'ادلب – سرمدا',
                'description' => 'فرعنا الرئيسي في سرمدا يقدم جميع خدمات الطباعة والتصميم',
                'working_hours' => 'السبت - الخميس: 9:00 ص - 6:00 م',
                'phones' => json_encode(['+963 949 605 528', '+963 959 637 308']),
                'map_url' => null,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'فرع أعزاز',
                'location' => 'حلب – أعزاز',
                'description' => 'فرعنا في أعزاز يوفر خدمات الطباعة والتصميم بجودة عالية',
                'working_hours' => 'السبت - الخميس: 9:00 ص - 6:00 م',
                'phones' => json_encode(['+963 949 605 528', '+963 959 637 308']),
                'map_url' => null,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
