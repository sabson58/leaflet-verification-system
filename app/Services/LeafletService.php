<?php

namespace App\Services;

use App\Enums\LeafletStatus;
use App\Models\Leaflet;
use App\Models\LeafletApproval;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Registration, editing and archiving of leaflet records. */
class LeafletService
{
    public const DISK = 'local'; // storage/app/private — never web accessible

    public function __construct(
        private ReferenceNumberGenerator $references,
        private AuditLogger $audit,
    ) {}

    public function create(array $data, UploadedFile $document, User $user, bool $submit = false): Leaflet
    {
        $stored = null;

        try {
            return DB::transaction(function () use ($data, $document, $user, $submit, &$stored) {
                $leaflet = new Leaflet;
                $leaflet->fill($data);
                $leaflet->uuid = (string) Str::uuid();
                $leaflet->reference_number = $this->references->next();
                $leaflet->status = LeafletStatus::Draft;
                $leaflet->created_by = $user->id;
                $leaflet->updated_by = $user->id;

                $stored = $this->storeDocument($leaflet, $document, 1);
                $leaflet->forceFill($stored);
                $leaflet->save();

                $this->history($leaflet, $user, 'created', null, LeafletStatus::Draft);
                $this->audit->log('leaflet.created', "Registered leaflet {$leaflet->reference_number}", $leaflet, [
                    'title' => $leaflet->title,
                ], $user);

                if ($submit) {
                    app(LeafletWorkflowService::class)->submit($leaflet, $user);
                }

                return $leaflet->fresh();
            });
        } catch (\Throwable $e) {
            if ($stored) {
                Storage::disk(self::DISK)->delete($stored['document_path']);
            }
            throw $e;
        }
    }

    public function update(Leaflet $leaflet, array $data, ?UploadedFile $document, User $user): Leaflet
    {
        return DB::transaction(function () use ($leaflet, $data, $document, $user) {
            $leaflet->fill($data);
            $leaflet->updated_by = $user->id;

            $fromStatus = $leaflet->status;
            // Editing a rejected leaflet returns it to draft so it can be corrected and resubmitted.
            if ($leaflet->status === LeafletStatus::Rejected) {
                $leaflet->status = LeafletStatus::Draft;
            }

            if ($document) {
                $leaflet->forceFill($this->storeDocument($leaflet, $document, $leaflet->document_version + 1));
            }

            $changes = $this->audit->diff($leaflet, ['updated_at', 'updated_by', 'document_path', 'document_hash']);
            $leaflet->save();

            $this->history($leaflet, $user, $document ? 'document_replaced' : 'updated', $fromStatus, $leaflet->status,
                $document ? "Document replaced (version {$leaflet->document_version})" : null);
            $this->audit->log('leaflet.updated', "Updated leaflet {$leaflet->reference_number}", $leaflet, ['changes' => $changes], $user);

            return $leaflet;
        });
    }

    /** Archive (soft delete). Only leaflets that never entered public circulation may be archived. */
    public function archive(Leaflet $leaflet, User $user): void
    {
        DB::transaction(function () use ($leaflet, $user) {
            $leaflet->delete();
            $this->audit->log('leaflet.archived', "Archived leaflet {$leaflet->reference_number}", $leaflet, [
                'status' => $leaflet->status->value,
            ], $user);
        });
    }

    public function restoreArchived(Leaflet $leaflet, User $user): void
    {
        $leaflet->restore();
        $this->audit->log('leaflet.unarchived', "Restored archived leaflet {$leaflet->reference_number}", $leaflet, [], $user);
    }

    /** @return array<string, mixed> document attributes for forceFill */
    public function storeDocument(Leaflet $leaflet, UploadedFile $file, int $version): array
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $name = sprintf('v%d-%s.%s', $version, Str::random(24), $extension);
        $path = $file->storeAs('leaflets/'.$leaflet->uuid, $name, self::DISK);

        return [
            'document_path' => $path,
            'document_original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
            'document_mime' => $file->getMimeType() ?: 'application/octet-stream',
            'document_size' => $file->getSize(),
            'document_hash' => hash_file('sha256', $file->getRealPath()),
            'document_version' => $version,
        ];
    }

    public function history(Leaflet $leaflet, ?User $user, string $action, ?LeafletStatus $from, ?LeafletStatus $to, ?string $comment = null): LeafletApproval
    {
        $entry = new LeafletApproval;
        $entry->forceFill([
            'leaflet_id' => $leaflet->id,
            'user_id' => $user?->id,
            'action' => $action,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'comment' => $comment,
            'created_at' => now(),
        ])->save();

        return $entry;
    }

    /** Distinct department names for filter dropdowns. */
    public function departments(): array
    {
        return Leaflet::query()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department')->all();
    }
}
