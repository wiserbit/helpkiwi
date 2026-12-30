<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\ActivityLogService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ProfileController extends Controller
{
    public function __construct(
        protected ActivityLogService $activity,
    ) {}
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->activity->record(
            user: $user,
            event: 'profile.updated',
            title: 'Updated account profile',
            site: null,
            summary: $emailChanged
                ? "Updated profile details and changed email to {$user->email}."
                : "Updated profile details for {$user->name}.",
            metadata: [
                'name' => $user->name,
                'email' => $user->email,
                'email_changed' => $emailChanged,
            ],
            ipAddress: $request->ip(),
        );

        return Redirect::route('author.profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): SymfonyResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location('/');
    }
}
