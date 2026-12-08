<?php

namespace App\Logics\Issue;

use App\Data\Issue\IssueShowData;
use App\Http\Resources\Issue\IssueShowResource;
use App\Models\Issue;
use AxoloteSource\Logics\Logics\ShowLogic;
use Illuminate\Http\JsonResponse;
use Spatie\LaravelData\Data;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IssueShowLogic extends ShowLogic
{
    public IssueShowData|Data $input;

    public function __construct(Issue $model)
    {
        parent::__construct($model);
    }

    public function run(IssueShowData|Data $input): JsonResponse|StreamedResponse
    {
        return $this->logic($input);
    }

    protected function withResource(): IssueShowResource
    {
        return new IssueShowResource($this->model);
    }
}
