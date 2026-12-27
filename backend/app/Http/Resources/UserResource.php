<?php

namespace App\Http\Resources;

use App\Services\AvatarStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $avatarUrl = $this->avatar_path ? Storage::temporaryUrl($this->avatar_path, now()->addMinutes(30)) : $this->avatar_url;
        $smallPath = $this->avatar_path ? AvatarStorageService::smallPath($this->avatar_path) : null;
        $smallAvatarUrl = $smallPath && $smallPath !== $this->avatar_path
            ? Storage::temporaryUrl($smallPath, now()->addMinutes(30))
            : $avatarUrl;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'admin_role' => $this->role === 'admin' ? $this->roles->pluck('name')->first() : null,
            'status' => $this->status,
            'avatar_url' => $avatarUrl,
            'avatar_url_small' => $smallAvatarUrl,
            'has_uploaded_avatar' => $this->avatar_path !== null,
            'email_verified_at' => $this->email_verified_at,
            'google_connected' => $this->google_id !== null,
            'permissions' => $this->role === 'admin'
                ? $this->getAllPermissions()->pluck('name')->values()
                : [],
            'advertiser_account' => $this->whenLoaded('advertiserAccount', fn () => $this->advertiserAccount ? [
                'id' => $this->advertiserAccount->id,
                'name' => $this->name,
                'status' => $this->advertiserAccount->status,
            ] : null),
            'publisher_account' => $this->whenLoaded('publisherAccount', fn () => $this->publisherAccount ? [
                'id' => $this->publisherAccount->id,
                'name' => $this->name,
            ] : null),
        ];
    }
}
