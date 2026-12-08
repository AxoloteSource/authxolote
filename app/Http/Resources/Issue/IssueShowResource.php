<?php

namespace App\Http\Resources\Issue;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Issue
 */
class IssueShowResource extends JsonResource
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
            'exception' => $this->exception,
            'file' => $this->file,
            'line' => $this->line,
            'trace' => $this->trace,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
