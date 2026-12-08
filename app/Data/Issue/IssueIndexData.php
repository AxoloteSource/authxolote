<?php

namespace App\Data\Issue;

use AxoloteSource\Logics\Data\IndexData;

class IssueIndexData extends IndexData
{
    public ?string $order = 'desc';

    public ?string $order_by = 'last_seen_at';
}
