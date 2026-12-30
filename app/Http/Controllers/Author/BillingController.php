<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use App\Services\PlanQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function __construct(
        protected PlanQuotaService $quotas,
        protected ActivityLogService $activity,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Author/Plans', [
            'currentPlan' => $user->planKey(),
            'plans' => config('helpkiwi.plans', []),
            'quota' => $this->quotas->summaryForUser($user),
            'canSimulate' => app()->environment(['local', 'testing']),
        ]);
    }

    public function checkout(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'plan' => ['required', Rule::in(['starter', 'pro'])],
            'provider' => ['required', Rule::in(['stripe', 'paypal'])],
        ]);

        $planConfig = config("helpkiwi.plans.{$validated['plan']}");
        $providerLabel = $validated['provider'] === 'stripe' ? 'Stripe' : 'PayPal';
        $message = sprintf(
            '%s checkout for the %s ($%d/mo) plan is ready once %s API keys are configured in .env.',
            $providerLabel,
            $planConfig['name'],
            $planConfig['price_monthly'],
            $providerLabel,
        );

        $this->activity->record(
            user: $request->user(),
            event: 'plan.checkout_started',
            title: "Started {$providerLabel} checkout for {$planConfig['name']} plan",
            site: null,
            summary: $message,
            metadata: [
                'plan' => $validated['plan'],
                'provider' => $validated['provider'],
                'price_monthly' => $planConfig['price_monthly'] ?? null,
            ],
            outcome: 'info',
            ipAddress: $request->ip(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'provider' => $validated['provider'],
                'plan' => $validated['plan'],
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('author.plans.index')
            ->with('status', $message);
    }

    public function simulate(Request $request): RedirectResponse
    {
        if (! app()->environment(['local', 'testing'])) {
            abort(403, 'Plan simulation is only available in local or testing environments.');
        }

        $validated = $request->validate([
            'plan' => ['required', Rule::in(['free', 'starter', 'pro'])],
        ]);

        $user = $request->user();
        $previousPlan = $user->planKey();

        $user->update([
            'plan' => $validated['plan'],
            'billing_provider' => $validated['plan'] === 'free' ? null : 'local_sim',
        ]);

        $planName = config("helpkiwi.plans.{$validated['plan']}.name", ucfirst($validated['plan']));

        $this->activity->record(
            user: $user,
            event: 'plan.changed',
            title: "Changed plan to {$planName}",
            site: null,
            summary: "Switched account plan from {$previousPlan} to {$validated['plan']}.",
            metadata: [
                'from_plan' => $previousPlan,
                'to_plan' => $validated['plan'],
                'provider' => $validated['plan'] === 'free' ? null : 'local_sim',
            ],
            ipAddress: $request->ip(),
        );

        return redirect()
            ->route('author.plans.index')
            ->with('status', "Switched account to the {$planName} plan (local dev mode).");
    }

    public function stripeWebhook(Request $request): JsonResponse
    {
        return response()->json([
            'received' => true,
            'provider' => 'stripe',
        ]);
    }

    public function paypalWebhook(Request $request): JsonResponse
    {
        return response()->json([
            'received' => true,
            'provider' => 'paypal',
        ]);
    }
}
