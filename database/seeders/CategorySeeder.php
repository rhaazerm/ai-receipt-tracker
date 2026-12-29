<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Meals & Dining', 'color_hex' => '#F97316'],
            ['name' => 'Groceries', 'color_hex' => '#10B981'],
            ['name' => 'Software & SaaS', 'color_hex' => '#6366F1'],
            ['name' => 'Travel & Transport', 'color_hex' => '#0EA5E9'],
            ['name' => 'Office Supplies', 'color_hex' => '#EC4899'],
            ['name' => 'Equipment & Hardware', 'color_hex' => '#8B5CF6'],
            ['name' => 'Utilities & Internet', 'color_hex' => '#14B8A6'],
            ['name' => 'Miscellaneous', 'color_hex' => '#64748B'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['user_id' => null, 'name' => $category['name']],
                ['color_hex' => $category['color_hex']]
            );
        }
    }
}
