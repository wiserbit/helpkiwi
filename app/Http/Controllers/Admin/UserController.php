<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PlanQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        protected PlanQuotaService $quotas,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $planFilter = trim((string) $request->query('plan', ''));

        $users = User::query()
            ->withCount('sites')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($planFilter !== '', function ($query) use ($planFilter): void {
                $query->where('plan', $planFilter);
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'q' => $search,
                'plan' => $planFilter,
            ],
            'plans' => $this->planOptions(),
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        $user->load([
            'sites' => fn ($query) => $query
                ->withCount(['knowledgePages', 'knowledgeSnippets', 'conversations', 'leads'])
                ->latest(),
        ]);

        return Inertia::render('Admin/Users/Show', [
            'targetUser' => $user,
            'quota' => $this->quotas->summaryForUser($user),
            'plans' => $this->planOptions(),
            'isSelf' => $request->user()->id === $user->id,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $planKeys = array_keys(config('helpkiwi.plans', []));

        $validated = $request->validate([
            'plan' => ['required', Rule::in($planKeys)],
            'is_admin' => ['required', 'boolean'],
        ]);

        if ($request->user()->id === $user->id && ! (bool) $validated['is_admin']) {
            return back()->withErrors([
                'is_admin' => 'You cannot remove your own admin privileges.',
            ]);
        }

        $user->update([
            'plan' => $validated['plan'],
            'is_admin' => (bool) $validated['is_admin'],
        ]);

        return back()->with('status', "Updated {$user->name}'s account settings.");
    }

    /**
     * @return list<array{key: string, name: string, price_monthly: int}>
     */
    protected function planOptions(): array
    {
        $options = [];
        foreach (config('helpkiwi.plans', []) as $key => $plan) {
            $options[] = [
                'key' => (string) $key,
                'name' => (string) ($plan['name'] ?? ucfirst((string) $key)),
                'price_monthly' => (int) ($plan['price_monthly'] ?? 0),
            ];
        }

        return $options;
    }
}
