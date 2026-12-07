<?php

namespace Database\Seeders;

use App\Enums\LeafletStatus;
use App\Enums\VerificationMethod;
use App\Enums\VerificationResult;
use App\Models\Leaflet;
use App\Models\LeafletCategory;
use App\Models\User;
use App\Models\VerificationLog;
use App\Services\LeafletService;
use App\Services\LeafletWorkflowService;
use App\Services\SettingsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates sample leaflets by running them through the real services
 * (registration → submission → review), so every record has a genuine
 * document, history entries, QR credentials and audit trail.
 */
class DemoLeafletSeeder extends Seeder
{
    public function run(LeafletService $leaflets, LeafletWorkflowService $workflow): void
    {
        if (Leaflet::withTrashed()->exists()) {
            $this->command?->warn('Leaflets already exist — demo leaflets skipped.');

            return;
        }

        $admin = User::where('email', 'admin@leaflet.test')->firstOrFail();
        $super = User::where('email', 'superadmin@leaflet.test')->firstOrFail();
        $staff = User::where('email', 'staff@leaflet.test')->firstOrFail();
        $staff2 = User::where('email', 'staff2@leaflet.test')->firstOrFail();
        $cat = fn (string $name) => LeafletCategory::where('name', $name)->value('id');

        $samples = [
            // [title, category, faculty, department, office, issue offset days, expiry offset days|null, final state, creator, months ago, public doc]
            ['2026/2027 Undergraduate Admission – First Batch List', 'Admission Announcements', null, null, 'Admissions Office', -20, 90, 'active', $staff2, 0, true],
            ['Second Semester Examination Timetable', 'Examination Announcements', 'Faculty of Science', 'Computer Science', 'Examinations and Records', -10, 60, 'active', $staff, 0, true],
            ['2026/2027 Academic Calendar (Approved by Senate)', 'Academic Calendar', null, null, 'Office of the Registrar', -60, 300, 'active', $staff, 2, true],
            ['Course Registration Deadline Extension', 'Registration Notices', null, null, 'Academic Affairs', -5, 25, 'active', $staff2, 0, false],
            ['37th Convocation Ceremony Arrangements', 'Convocation Announcements', null, null, 'Ceremonies Unit', -15, 45, 'active', $staff, 1, true],
            ['Vice-Chancellor Merit Scholarship 2026', 'Scholarship Announcements', null, null, 'Student Affairs Division', -30, 30, 'active', $staff2, 1, false],
            ['Department of Electrical Engineering Seminar Series', 'Departmental Notices', 'Faculty of Engineering', 'Electrical Engineering', 'Head of Department', -40, 120, 'active', $staff, 3, true],
            ['Faculty of Arts Orientation Programme', 'Faculty Announcements', 'Faculty of Arts', 'English and Literary Studies', 'Dean, Faculty of Arts', -120, -60, 'expired', $staff2, 5, false],
            ['2025 Supplementary Admission Screening', 'Admission Announcements', null, null, 'Admissions Office', -200, -100, 'expired', $staff, 7, false],
            ['Inaugural Lecture: Renewable Energy Futures', 'Official Event Leaflets', 'Faculty of Engineering', 'Mechanical Engineering', 'Public Relations Unit', 10, 40, 'approved', $staff, 0, true],
            ['Hostel Allocation Notice (Withdrawn)', 'General Publications', null, null, 'Student Affairs Division', -25, 60, 'revoked', $staff2, 1, false],
            ['Change of Venue: Mathematics Examinations', 'Examination Announcements', 'Faculty of Science', 'Mathematics', 'Examinations and Records', -3, 14, 'pending', $staff, 0, false],
            ['Postgraduate Admission Interview Schedule', 'Admission Announcements', 'School of Postgraduate Studies', null, 'Postgraduate School', 2, 30, 'pending', $staff2, 0, false],
            ['Sports Week Fee Waiver (Unverified Draft)', 'General Publications', null, null, 'Sports Council', -1, 20, 'rejected', $staff, 0, false],
            ['Library Opening Hours – Examination Period', 'General Publications', null, null, 'University Library', 0, 30, 'draft', $staff2, 0, false],
            ['Departmental Dues Payment Guidelines', 'Departmental Notices', 'Faculty of Management Sciences', 'Accounting', 'Head of Department', -50, 200, 'active', $staff2, 4, false],
            ['Students\' Union Election Timetable', 'Official Event Leaflets', null, null, 'Dean of Student Affairs', -70, 150, 'active', $staff, 6, true],
            ['Medical Screening for Fresh Students', 'Registration Notices', null, null, 'University Health Services', -90, 120, 'active', $staff, 8, false],
        ];

        foreach ($samples as $i => [$title, $category, $faculty, $department, $office, $issueOffset, $expiryOffset, $state, $creator, $monthsAgo, $public]) {
            $createdAt = now()->subMonths($monthsAgo)->subDays(random_int(0, 20))->setTime(random_int(8, 16), random_int(0, 59));
            $issueDate = now()->addDays($issueOffset)->startOfDay();
            $expiryDate = $expiryOffset === null ? null : now()->addDays($expiryOffset)->startOfDay();

            $file = $this->makeDocument($title, $office, $issueDate);

            // Time-travel so records, history and audit trail carry realistic timestamps.
            Carbon::setTestNow($createdAt);
            // Expired samples are approved while still valid, then expired by the scheduler sync.
            $approveAsOf = $state === 'expired' ? $issueDate->copy()->addDay()->setTime(10, 0) : null;

            $leaflet = $leaflets->create([
                'title' => $title,
                'description' => "Official notice issued by the {$office}. Members of the public and students should verify this leaflet using the reference number or QR code before acting on it.",
                'leaflet_category_id' => $cat($category),
                'faculty' => $faculty,
                'department' => $department,
                'issuing_office' => $office,
                'issue_date' => $issueDate->toDateString(),
                'expiry_date' => $expiryDate?->toDateString(),
                'document_is_public' => $public,
            ], $file, $creator);

            if ($state !== 'draft') {
                Carbon::setTestNow($createdAt->copy()->addHours(2));
                $workflow->submit($leaflet, $creator);
            }

            $reviewer = $i % 3 === 0 ? $super : $admin;
            Carbon::setTestNow(($approveAsOf ?? $createdAt->copy()->addDay()));

            match ($state) {
                'active', 'approved', 'expired', 'revoked' => $workflow->approve($leaflet, $reviewer, 'Content and document verified against the original.'),
                'rejected' => $workflow->reject($leaflet, $reviewer, 'The fee waiver was not authorised by the Bursary. Please do not circulate.'),
                default => null,
            };

            if ($state === 'revoked') {
                Carbon::setTestNow($createdAt->copy()->addDays(5));
                $workflow->revoke($leaflet->fresh(), $reviewer, 'Allocation list superseded by a corrected list from Student Affairs.');
            }

            // Keep created_at at the original registration time even when approval was time-shifted.
            DB::table('leaflets')->where('id', $leaflet->id)->update(['created_at' => $createdAt]);
            Carbon::setTestNow();
        }

        $workflow->syncScheduledStatuses();
        $this->seedVerifications();

        $this->command?->info('Demo leaflets created. Try verifying: '.Leaflet::where('status', 'active')->value('reference_number'));
    }

    private function makeDocument(string $title, string $office, Carbon $issueDate): UploadedFile
    {
        $settings = app(SettingsService::class);
        $pdf = Pdf::loadView('pdf.demo-leaflet', compact('title', 'office', 'issueDate', 'settings'))->output();
        $path = tempnam(sys_get_temp_dir(), 'leaf').'.pdf';
        file_put_contents($path, $pdf);

        return new UploadedFile($path, Str::slug($title).'.pdf', 'application/pdf', null, true);
    }

    /** Generates 60 days of plausible verification history against the demo leaflets. */
    private function seedVerifications(): void
    {
        $leaflets = Leaflet::with('currentQrCode')->get();
        $agents = [
            'Mozilla/5.0 (Linux; Android 14; SM-A546E) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 Version/18.1 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0 Safari/537.36',
        ];
        $rows = [];

        for ($day = 59; $day >= 0; $day--) {
            $count = random_int(2, 9);
            for ($n = 0; $n < $count; $n++) {
                $at = now()->subDays($day)->setTime(random_int(7, 21), random_int(0, 59), random_int(0, 59));
                $method = random_int(1, 100) <= 60 ? VerificationMethod::Qr : VerificationMethod::Manual;

                if (random_int(1, 100) <= 18) {
                    $fake = sprintf('UNI/LEAF/%d/%06d', $at->year, random_int(500, 999));
                    $rows[] = $this->row(null, $method === VerificationMethod::Manual ? $fake : null, $method, VerificationResult::Invalid,
                        $method === VerificationMethod::Qr ? 'token_not_found' : 'reference_not_found', $at, $agents);

                    continue;
                }

                $leaflet = $leaflets->random();
                if ($leaflet->created_at->gt($at)) {
                    continue;
                }
                [$result, $reason] = match ($leaflet->status) {
                    LeafletStatus::Active => [VerificationResult::Valid, 'authentic'],
                    LeafletStatus::Expired => [VerificationResult::Expired, 'expired'],
                    LeafletStatus::Revoked => [VerificationResult::Revoked, 'revoked'],
                    LeafletStatus::Rejected => [VerificationResult::Rejected, 'rejected'],
                    LeafletStatus::Approved => [VerificationResult::Pending, 'not_yet_active'],
                    default => [VerificationResult::Pending, 'not_approved'],
                };
                $qrMethod = $method === VerificationMethod::Qr && $leaflet->currentQrCode;
                $rows[] = $this->row($leaflet, $qrMethod ? $leaflet->reference_number : $leaflet->reference_number,
                    $qrMethod ? VerificationMethod::Qr : VerificationMethod::Manual, $result, $reason, $at, $agents, $qrMethod ? $leaflet->currentQrCode->id : null);
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            VerificationLog::insert($chunk);
        }
    }

    private function row(?Leaflet $leaflet, ?string $ref, VerificationMethod $method, VerificationResult $result, string $reason, Carbon $at, array $agents, ?int $qrId = null): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'leaflet_id' => $leaflet?->id,
            'leaflet_qr_code_id' => $qrId,
            'submitted_reference' => $ref,
            'method' => $method->value,
            'result' => $result->value,
            'reason' => $reason,
            'ip_address' => '102.89.'.random_int(1, 254).'.'.random_int(1, 254),
            'user_agent' => $agents[array_rand($agents)],
            'created_at' => $at,
        ];
    }
}
