<?php

namespace App\Logics\Issue;

use App\Data\Issue\IssueIndexData;
use App\Http\Resources\Issue\IssueIndexResource;
use App\Models\Issue;
use AxoloteSource\Logics\Classes\Filter;
use AxoloteSource\Logics\Logics\IndexLogic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Spatie\LaravelData\Data;

class IssueIndexLogic extends IndexLogic
{
    public Issue|Model $model;

    public IssueIndexData|Data $input;

    protected array $allowOrderByFields = [
        'last_seen_at',
        'occurrences',
        'code',
        'created_at',
    ];

    protected array $allowedFilterProperties = [
        'code',
        'type',
        'severity',
        'last_seen_at',
        'occurrences',
        'created_at',
    ];

    public function __construct(Issue $model)
    {
        parent::__construct($model);
    }

    public function run(IssueIndexData|Data $input): JsonResponse
    {
        return parent::logic($input);
    }

    protected function customFilters(): array
    {
        return [
            'search' => function (Filter $filter): void {
                $this->queryBuilder->where(function (Builder $query) use ($filter): void {
                    $query->where('code', 'like', "%{$filter->value}%")
                        ->orWhere('message', 'like', "%{$filter->value}%");
                });
            },
        ];
    }

    protected function tableHeaders(): array
    {
        return [
            'code' => __('Código'),
            'type' => __('Tipo'),
            'severity' => __('Severidad'),
            'message' => __('Mensaje'),
            'occurrences' => __('Ocurrencias'),
            'last_seen_at' => __('Última ocurrencia'),
        ];
    }

    protected function withResource(): mixed
    {
        return IssueIndexResource::collection($this->response);
    }
}
