<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'title' => 'Policy',
                'description' => 'Company policies and regulations'
            ],
            [
                'title' => 'Report',
                'description' => 'Business and financial reports'
            ],
            [
                'title' => 'Template',
                'description' => 'Reusable document templates'
            ],
            [
                'title' => 'Guide',
                'description' => 'Instructional and help guides'
            ],
            [
                'title' => 'Form',
                'description' => 'Official company forms'
            ],
            [
                'title' => 'Other',
                'description' => 'Miscellaneous documents'
            ],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
