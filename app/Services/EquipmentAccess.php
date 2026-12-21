<?php

namespace App\Services;

use App\Models\Projects;
use App\Models\Sites;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EquipmentAccess
{
    public function hasUnrestrictedAccess(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Company Admin'])
            || $user->can('equipment-edit');
    }

    public function projects(User $user)
    {
        return Projects::query()
            ->when(!$this->hasUnrestrictedAccess($user), fn (Builder $query) => $query->where('project_manager_id', $user->id))
            ->orderBy('project_name')
            ->get();
    }

    public function sites(User $user)
    {
        return Sites::query()
            ->when(!$this->hasUnrestrictedAccess($user), function (Builder $query) use ($user) {
                $query->whereHas('managerAssignments', fn (Builder $assignments) => $assignments
                    ->where('user_id', $user->id)
                    ->whereDate('starts_on', '<=', today()->toDateString())
                    ->where(fn (Builder $active) => $active->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()->toDateString())));
            })
            ->orderBy('project_name')
            ->get();
    }

    public function scopeToTargets(Builder $query, User $user): Builder
    {
        if ($this->hasUnrestrictedAccess($user)) {
            return $query;
        }

        $projectIds = $this->projects($user)->modelKeys();
        $siteIds = $this->sites($user)->modelKeys();

        return $query->where(function (Builder $targets) use ($projectIds, $siteIds) {
            $targets->whereIn('project_id', $projectIds)
                ->orWhereIn('site_id', $siteIds);
        });
    }

    public function canAccessTarget(User $user, ?int $projectId, ?int $siteId): bool
    {
        if ($this->hasUnrestrictedAccess($user)) {
            return true;
        }

        if ($projectId !== null) {
            return $this->projects($user)->contains('id', $projectId);
        }

        return $siteId !== null && $this->sites($user)->contains('id', $siteId);
    }
}
