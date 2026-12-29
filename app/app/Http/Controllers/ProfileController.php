<?php

namespace App\Http\Controllers;

use App\Support\Picture;
use GdImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    private const AVATAR_SIZE = 256;

    public function edit(Request $request): Response
    {
        return Inertia::render('Profile', [
            'profile' => $request->user('web')->only(['name', 'surname', 'email']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'remove_avatar' => ['boolean'],
        ]);
        $user = $request->user('web');
        $old = $user->avatar_path;

        $user->fill(['name' => $data['name'], 'surname' => $data['surname']]);
        if ($file = $request->file('avatar')) {
            $user->avatar_path = $this->store($file);
        } elseif ($data['remove_avatar'] ?? false) {
            $user->avatar_path = null;
        }
        $user->save();

        if ($old && $old !== $user->avatar_path) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('status', __('site.profile_saved'));
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', Password::min(8), 'max:255', 'confirmed'],
        ]);
        $user = $request->user('web');
        $user->password = $data['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->endSessions(except: $request->session()->getId());

        return back()->with('status', __('site.password_saved'));
    }

    /** Rasm qayta chiziladi: ichidagi joylashuv kabi yashirin ma'lumot saqlanmaydi. */
    private function store(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) $file->get());

        if (! $source instanceof GdImage) {
            throw ValidationException::withMessages(['avatar' => __('site.avatar_unreadable')]);
        }

        $source = Picture::upright($source, $file->getRealPath());
        $side = min(imagesx($source), imagesy($source));
        $avatar = imagecreatetruecolor(self::AVATAR_SIZE, self::AVATAR_SIZE);
        imagefill($avatar, 0, 0, imagecolorallocate($avatar, 255, 255, 255));
        imagecopyresampled(
            $avatar, $source, 0, 0,
            intdiv(imagesx($source) - $side, 2), intdiv(imagesy($source) - $side, 2),
            self::AVATAR_SIZE, self::AVATAR_SIZE, $side, $side,
        );

        ob_start();
        imagejpeg($avatar, null, 88);
        $path = 'avatars/'.Str::random(40).'.jpg';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }
}
