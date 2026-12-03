<?php

namespace Sazeh\Core\Tenancy\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Sazeh\Core\Models\Workspace;
use Sazeh\Core\Tenancy\CurrentContext;

/**
 * جداسازی اجباری چندمستأجری در سطح Query، ایجاد، ویرایش، حذف و بررسی مالکیت URL.
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $builder): void {
            $wsId = static::resolveActiveWorkspaceIdForTenant();
            if ($wsId !== null) {
                $builder->where($builder->qualifyColumn('workspace_id'), $wsId);
            }
        });

        static::creating(function (Model $model): void {
            $wsId = static::resolveActiveWorkspaceIdForTenant();
            if ($wsId === null) {
                return;
            }

            $current = $model->getAttribute('workspace_id');
            if ($current === null || $current === '' || (int) $current === 0) {
                $model->setAttribute('workspace_id', $wsId);
                return;
            }

            if ((int) $current !== $wsId) {
                abort(403, 'دسترسی غیرمجاز برای ایجاد رکورد در فضای کاری دیگر.');
            }
        });

        static::updating(function (Model $model): void {
            $wsId = static::resolveActiveWorkspaceIdForTenant();
            if ($wsId === null) {
                return;
            }

            $originalWs = (int) ($model->getOriginal('workspace_id') ?? $model->getAttribute('workspace_id') ?? 0);
            $targetWs = (int) ($model->getAttribute('workspace_id') ?? $originalWs);

            if ($originalWs !== $wsId || $targetWs !== $wsId) {
                abort(403, 'دسترسی غیرمجاز برای ویرایش یا انتقال رکورد متعلق به فضای کاری دیگر.');
            }
        });

        static::deleting(function (Model $model): void {
            $wsId = static::resolveActiveWorkspaceIdForTenant();
            if ($wsId === null) {
                return;
            }

            $originalWs = (int) ($model->getOriginal('workspace_id') ?? $model->getAttribute('workspace_id') ?? 0);
            if ($originalWs !== $wsId) {
                abort(403, 'دسترسی غیرمجاز برای حذف رکورد متعلق به فضای کاری دیگر.');
            }
        });
    }

    public static function resolveActiveWorkspaceIdForTenant(): ?int
    {
        try {
            if (app()->runningUnitTests() && app()->bound('sazeh.tenancy.test_workspace_id')) {
                $forced = app('sazeh.tenancy.test_workspace_id');
                return is_numeric($forced) && (int) $forced > 0 ? (int) $forced : null;
            }

            if (class_exists(CurrentContext::class) && app()->bound(CurrentContext::class)) {
                /** @var CurrentContext $ctx */
                $ctx = app(CurrentContext::class);
                if ($ctx->has()) {
                    if ($ctx->isPlatform()) {
                        return null;
                    }
                    $ws = $ctx->workspace();
                    return $ws ? (int) $ws->getKey() : null;
                }
            }
        } catch (\Throwable) {
        }

        return null;
    }

    public function scopeForWorkspace(Builder $query, int|Workspace $workspace): Builder
    {
        $wsId = $workspace instanceof Workspace ? (int) $workspace->getKey() : $workspace;

        return $query->withoutGlobalScope('workspace')
            ->where($query->qualifyColumn('workspace_id'), $wsId);
    }

    public function belongsToWorkspaceId(int $workspaceId): bool
    {
        return (int) $this->getAttribute('workspace_id') === $workspaceId;
    }

    public function assertOwnedByCurrentWorkspace(): static
    {
        $wsId = static::resolveActiveWorkspaceIdForTenant();
        if ($wsId !== null && ! $this->belongsToWorkspaceId($wsId)) {
            abort(403, 'این منبع متعلق به فضای کاری فعال شما نیست.');
        }

        return $this;
    }
}
