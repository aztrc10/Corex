<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->role,
            'status' => $this->isActive() ? 'active' : 'inactive',
            'has_completed_onboarding' => $this->has_completed_onboarding,
            /** @var array{goal: 'interview'|'competitive'|'both', level: 'beginner'|'intermediate'|'advanced', platforms: list<string>, ratings: array<string, int>, known_pattern_ids: list<int>}|null */
            'practice' => $this->practice,
            'email_verified_at' => $this->email_verified_at,
            'last_login_at' => $this->last_login_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
