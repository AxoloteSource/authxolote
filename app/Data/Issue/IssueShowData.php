<?php

namespace App\Data\Issue;

use Spatie\LaravelData\Attributes\FromRouteParameter;
use Spatie\LaravelData\Attributes\Validation\Rule;
use Spatie\LaravelData\Data;

class IssueShowData extends Data
{
    public function __construct(
        #[FromRouteParameter('id')]
        #[Rule('required|uuid')]
        public string $id,
    ) {}
}
