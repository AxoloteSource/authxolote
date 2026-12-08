<?php

namespace App\Http\Resources\Issue;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Issue
 */
class IssueIndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'type' => $this->type->value,
            'severity' => $this->severity->value,
            'message' => $this->message,
            'occurrences' => $this->occurrences,
            'first_seen_at' => $this->first_seen_at,
            'last_seen_at' => $this->last_seen_at,
            'context' => $this->context,
            'created_at' => $this->created_at,
        ];
    }
}
