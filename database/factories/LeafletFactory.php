<?php

namespace Database\Factories;

use App\Enums\LeafletStatus;
use App\Models\Leaflet;
use App\Models\LeafletCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory for tests. It writes rows directly (bypassing services), so it is
 * used for arranging state; real flows go through LeafletService.
 *
 * @extends Factory<Leaflet>
 */
class LeafletFactory extends Factory
{
    protected $model = Leaflet::class;

    public function definition(): array
    {
        static $seq = 0;
        $seq++;

        return [
            'uuid' => (string) Str::uuid(),
            'reference_number' => sprintf('TEST/LEAF/%d/%06d', now()->year, $seq + random_int(100000, 899999)),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'leaflet_category_id' => LeafletCategory::factory(),
            'faculty' => 'Faculty of Science',
            'department' => 'Computer Science',
            'issuing_office' => 'Office of the Registrar',
            'issue_date' => now()->subDays(5)->toDateString(),
            'expiry_date' => now()->addMonths(3)->toDateString(),
            'document_path' => 'leaflets/test.pdf',
            'document_original_name' => 'leaflet.pdf',
            'document_mime' => 'application/pdf',
            'document_size' => 1024,
            'document_hash' => hash('sha256', Str::random(32)),
            'document_version' => 1,
            'document_is_public' => false,
            'status' => LeafletStatus::Draft,
            'created_by' => User::factory(),
        ];
    }

    public function status(LeafletStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
