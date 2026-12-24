<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ActivityLogger
{
    private const IGNORED_FIELDS = [
        'created_at',
        'updated_at',
        'deleted_at',
        'id',
        'password',
        'password_confirmation',
        'remember_token',
        'api_token',
        'access_token',
        'refresh_token',
        'secret',
        'client_secret',
    ];

    public function recordModelEvent(Model $subject, string $event): void
    {
        $changedFields = collect(array_keys($subject->getChanges()))
            ->reject(fn (string $field) => in_array(strtolower($field), self::IGNORED_FIELDS, true))
            ->values()
            ->all();

        $summary = Str::headline($event).' '.Str::headline(class_basename($subject));
        if ($subject->getKey() !== null) {
            $summary .= ' #'.$subject->getKey();
        }
        if ($event === 'updated' && $changedFields !== []) {
            $summary .= ' ('.implode(', ', $changedFields).')';
        }

        $this->record($subject, $event, $summary, $changedFields);
    }

    public function recordCustom(Model $subject, string $event, string $summary, array $changedFields = []): void
    {
        $this->record($subject, $event, $summary, $changedFields);
    }

    private function record(Model $subject, string $event, string $summary, array $changedFields): void
    {
        $causer = Auth::user();
        if ($causer === null) {
            return;
        }

        ActivityLog::query()->create([
            'causer_id' => $causer?->getAuthIdentifier(),
            'causer_name' => $causer?->name,
            'event' => $event,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey() === null ? null : (string) $subject->getKey(),
            'summary' => $summary,
            'changed_fields' => $changedFields,
            'created_at' => now(),
        ]);
    }
}
