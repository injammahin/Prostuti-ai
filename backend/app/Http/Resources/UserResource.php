<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'main_exam' => $this->main_exam,
            'track' => $this->track,
            'admission' => $this->admission,
            'is_admin' => $this->is_admin,
            'is_pro' => $this->isPro(),
            'pro_until' => $this->pro_until,
            'has_google' => $this->google_id !== null,
            // Review requests already made to this account are never repeated, on any device.
            'site_review_done' => $this->siteReviewDone(),
            'pro_review_due' => $this->proReviewDue(),
            'created_at' => $this->created_at,
        ];
    }
}
