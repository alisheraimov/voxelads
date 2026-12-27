<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AvatarStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AvatarController extends Controller
{
    public function __construct(private readonly AvatarStorageService $avatars) {}

    public function store(Request $request): UserResource
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);

        $path = $this->avatars->store($request->file('avatar'));

        try {
            [$user, $previousPath] = DB::transaction(function () use ($request, $path): array {
                $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                $previousPath = $user->avatar_path;
                $user->forceFill(['avatar_path' => $path])->save();

                return [$user, $previousPath];
            });
        } catch (Throwable $error) {
            $this->avatars->delete($path);
            throw $error;
        }

        if ($previousPath) {
            $this->avatars->delete($previousPath);
        }

        return UserResource::make($user->load(['advertiserAccount', 'publisherAccount']));
    }

    public function destroy(Request $request): UserResource
    {
        [$user, $previousPath] = DB::transaction(function () use ($request): array {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $previousPath = $user->avatar_path;
            $user->forceFill(['avatar_path' => null])->save();

            return [$user, $previousPath];
        });

        if ($previousPath) {
            $this->avatars->delete($previousPath);
        }

        return UserResource::make($user->load(['advertiserAccount', 'publisherAccount']));
    }
}
