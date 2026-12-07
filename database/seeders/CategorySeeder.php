<?php

namespace Database\Seeders;

use App\Models\LeafletCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Admission Announcements' => 'Admission lists, screening schedules and admission-related notices.',
        'Registration Notices' => 'Course and student registration deadlines and procedures.',
        'Academic Calendar' => 'Session calendars, semester dates and academic timelines.',
        'Examination Announcements' => 'Examination timetables, venues and exam-related instructions.',
        'Departmental Notices' => 'Notices issued by academic departments.',
        'Faculty Announcements' => 'Announcements issued by faculties or schools.',
        'Convocation Announcements' => 'Convocation ceremonies, gown collection and graduation notices.',
        'Scholarship Announcements' => 'Scholarships, bursaries and financial-aid opportunities.',
        'Official Event Leaflets' => 'Official institutional events, lectures and ceremonies.',
        'General Publications' => 'General institutional publications and circulars.',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name => $description) {
            $category = LeafletCategory::query()->firstOrNew(['slug' => Str::slug($name)]);
            if (! $category->exists) {
                $category->fill(['name' => $name, 'description' => $description]);
                $category->is_active = true;
                $category->save();
            }
        }
    }
}
