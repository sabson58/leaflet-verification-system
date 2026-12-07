<?php

namespace App\Services;

use App\Models\Leaflet;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Generates reference numbers like UNI/LEAF/2026/000001.
 *
 * A per-year counter row is locked (SELECT ... FOR UPDATE) inside a
 * transaction so concurrent registrations never receive the same number.
 * The unique index on leaflets.reference_number is the final safeguard.
 */
class ReferenceNumberGenerator
{
    public function __construct(private SettingsService $settings) {}

    public function next(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        return DB::transaction(function () use ($year) {
            DB::table('reference_sequences')->insertOrIgnore([
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('reference_sequences')->where('year', $year)->lockForUpdate()->first();
            $number = (int) $row->last_number;

            // Skip any number that already exists (e.g. after a prefix change or manual import).
            for ($attempt = 0; $attempt < 1000; $attempt++) {
                $number++;
                $reference = $this->format($year, $number);
                if (! Leaflet::withTrashed()->where('reference_number', $reference)->exists()) {
                    DB::table('reference_sequences')->where('year', $year)->update([
                        'last_number' => $number,
                        'updated_at' => now(),
                    ]);

                    return $reference;
                }
            }

            throw new RuntimeException('Unable to allocate a unique reference number.');
        });
    }

    public function format(int $year, int $number): string
    {
        $prefix = trim((string) $this->settings->get('reference_prefix', 'UNI/LEAF'), '/ ');
        $padding = max(3, min(10, (int) $this->settings->get('reference_padding', 6)));

        return sprintf('%s/%d/%s', strtoupper($prefix), $year, str_pad((string) $number, $padding, '0', STR_PAD_LEFT));
    }

    /** Normalise user input before lookups (trim, uppercase, unify separators). */
    public static function normalise(string $input): string
    {
        $value = strtoupper(trim($input));
        $value = preg_replace('/\s+/', '', $value);

        return str_replace('\\', '/', $value);
    }
}
