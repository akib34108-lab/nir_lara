<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

class ActivityLogObserver
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function handle(string $event, array $payload): void
    {
        if (! preg_match('/^eloquent\.(created|updated|deleted|restored|forceDeleted): /', $event, $matches)) {
            return;
        }

        $model = $payload[0] ?? null;
        if (! $model instanceof Model || $model instanceof ActivityLog) {
            return;
        }

        $this->activityLogger->recordModelEvent($model, $matches[1]);
    }
}
