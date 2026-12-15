<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Afree\Base\Contracts\Audit\AuditTrail;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Base\Identity\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class AccountSettingsController
{
    public function edit(Request $request, Navigation $navigation): View
    {
        $user = $this->user($request);

        return view('account.profile', [
            'navigation' => $navigation->for($user),
            'user' => $user,
        ]);
    }

    public function update(Request $request, AuditTrail $audit): RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'locale' => ['nullable', 'string', 'in:fr,en'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ], [], [
            'profile_photo' => __('ui.account.profile_photo'),
        ]);
        $locale = $validated['locale'] ?? null;
        $newPhotoPath = null;
        $previousPhotoPath = null;

        if (($validated['profile_photo'] ?? null) instanceof UploadedFile) {
            $newPhotoPath = $validated['profile_photo']->store('profile-photos', 'local');
            if (! is_string($newPhotoPath)) {
                throw new RuntimeException('Unable to store the profile photo.');
            }
        }

        try {
            DB::transaction(function () use ($user, $validated, $locale, $audit, $newPhotoPath, &$previousPhotoPath): void {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $previousPhotoPath = $lockedUser->profile_photo_path;
                $before = [
                    'name' => $lockedUser->name,
                    'locale' => $lockedUser->locale,
                    'has_profile_photo' => $previousPhotoPath !== null,
                ];
                $lockedUser->forceFill([
                    'name' => $validated['name'],
                    'locale' => $locale,
                    'profile_photo_path' => $newPhotoPath ?? $previousPhotoPath,
                ])->save();
                $audit->record('base.user.settings_updated', 'base_user', $lockedUser->id, [
                    'before' => $before,
                    'after' => [
                        'name' => $lockedUser->name,
                        'locale' => $lockedUser->locale,
                        'has_profile_photo' => $lockedUser->profile_photo_path !== null,
                    ],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newPhotoPath !== null) {
                $this->deleteProfilePhoto($newPhotoPath);
            }

            throw $exception;
        }

        if ($newPhotoPath !== null && $previousPhotoPath !== null) {
            $this->deleteProfilePhoto($previousPhotoPath);
        }

        $user->refresh();

        if ($locale === null) {
            $request->session()->forget('locale');
            $organizationLocale = DB::table('base_organizations')
                ->where('id', $user->organization_id)
                ->value('locale');
            App::setLocale(is_string($organizationLocale) ? $organizationLocale : config('app.locale'));
        } else {
            $request->session()->put('locale', $locale);
            App::setLocale($locale);
        }

        return redirect()->route('account.profile')->with('status', __('ui.account.saved'));
    }

    public function photo(Request $request): StreamedResponse
    {
        $path = $this->user($request)->profile_photo_path;
        abort_unless(is_string($path) && str_starts_with($path, 'profile-photos/'), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    private function deleteProfilePhoto(string $path): void
    {
        if (! Storage::disk('local')->delete($path)) {
            Log::warning('Unable to delete an obsolete profile photo.', ['path' => $path]);
        }
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
