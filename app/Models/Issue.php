<?php

namespace App\Models;

use App\Enums\IssueSeverity;
use App\Enums\IssueType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Issue extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'fingerprint',
        'code',
        'type',
        'severity',
        'message',
        'context',
        'exception',
        'file',
        'line',
        'trace',
        'occurrences',
        'first_seen_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => IssueType::class,
            'severity' => IssueSeverity::class,
            'context' => 'array',
            'line' => 'integer',
            'occurrences' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }
}
