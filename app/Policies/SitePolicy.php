<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;
use App\Services\PlanQuotaService;
use Illuminate\Auth\Access\Response;

class SitePolicy
{
    public function __construct(
        protected PlanQuotaService $quotas,
    ) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Site $site): bool
    {
        return $site->user_id === $user->id;
    }

    public function create(User $user): Response
    {
        if (! $this->quotas->canCreateSite($user)) {
            return Response::deny(
                sprintf(
                    'Your %s plan allows up to %d %s. Upgrade your plan to add more sites.',
                    $this->quotas->planConfig($user)['name'],
                    $this->quotas->maxSites($user),
                    $this->quotas->maxSites($user) === 1 ? 'site' : 'sites',
                )
            );
        }

        return Response::allow();
    }

    public function update(User $user, Site $site): bool
    {
        return $site->user_id === $user->id;
    }

    public function delete(User $user, Site $site): bool
    {
        return $site->user_id === $user->id;
    }
}
