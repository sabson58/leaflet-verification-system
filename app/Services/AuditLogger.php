<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Records administrative actions. Sensitive attributes (passwords, tokens,
 * secrets) are always stripped from the stored properties.
 */
class AuditLogger
{
    private const SENSITIVE = [
        'password', 'password_confirmation', 'current_password', 'remember_token',
        'token', 'token_hash', 'token_encrypted', '_token',
    ];

    public function log(string $action, string $description, ?Model $subject = null, array $properties = [], ?User $user = null): ActivityLog
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return ActivityLog::query()->forceCreate([
            'user_id' => ($user ?? Auth::user())?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subject ? $this->labelFor($subject) : null,
            'description' => Str::limit($description, 495),
            'properties' => $this->scrub($properties) ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
        ]);
    }

    /** Build an old/new diff of the model's dirty attributes (call before save). */
    public function diff(Model $model, array $ignore = ['updated_at']): array
    {
        $changes = [];
        foreach (Arr::except($model->getDirty(), array_merge($ignore, self::SENSITIVE)) as $key => $new) {
            $old = $model->getOriginal($key);
            $changes[$key] = [
                'old' => $old instanceof \BackedEnum ? $old->value : ($old instanceof \DateTimeInterface ? $old->format('Y-m-d') : $old),
                'new' => $new instanceof \BackedEnum ? $new->value : $new,
            ];
        }

        return $changes;
    }

    private function scrub(array $properties): array
    {
        foreach ($properties as $key => $value) {
            if (in_array($key, self::SENSITIVE, true)) {
                unset($properties[$key]);
            } elseif (is_array($value)) {
                $properties[$key] = $this->scrub($value);
            }
        }

        return $properties;
    }

    private function labelFor(Model $subject): string
    {
        foreach (['reference_number', 'name', 'title', 'email', 'key'] as $attr) {
            if (! empty($subject->getAttribute($attr))) {
                return (string) $subject->getAttribute($attr);
            }
        }

        return class_basename($subject).' #'.$subject->getKey();
    }
}
