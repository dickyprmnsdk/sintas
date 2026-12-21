<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateProfilePhotoRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Profile photos uploaded by users. They live on the private disk and are
 * served to signed-in users only; without an upload the SIAKAD Cloud photo
 * is shown instead.
 */
class ProfilePhotoController extends Controller
{
    public function show(User $user): StreamedResponse
    {
        abort_if($user->avatar_path === null || ! Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path, headers: [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function update(UpdateProfilePhotoRequest $request): RedirectResponse
    {
        $user = $request->user();
        $previous = $user->avatar_path;

        $user->forceFill(['avatar_path' => $request->file('photo')->store('avatars', 'local')])->save();

        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.profilePhotoUpdated']);

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path !== null) {
            Storage::disk('local')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.profilePhotoRemoved']);

        return back();
    }
}
