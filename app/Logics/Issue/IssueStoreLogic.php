<?php

namespace App\Logics\Issue;

use App\Data\Issue\IssueStoreData;
use App\Models\Issue;
use AxoloteSource\Logics\Logics\StoreLogic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

class IssueStoreLogic extends StoreLogic
{
    public IssueStoreData|Data $input;

    public Issue|Model $model;

    protected string $fingerprint;

    public function __construct(Issue $model)
    {
        parent::__construct($model);
    }

    public function run(IssueStoreData|Data $input): JsonResponse
    {
        return parent::logic($input);
    }

    protected function initializer(): bool
    {
        $input = $this->data();

        $this->fingerprint = sha1($input->code.'|'.$input->exception);
        $input->context = $this->maskContext($input->context);
        $input->trace = is_string($input->trace)
            ? Str::limit($input->trace, 8192, '')
            : null;

        return true;
    }

    public function action(): self
    {
        $this->model = $this->persist();
        $this->response = collect($this->model->toArray());

        return $this;
    }

    private function persist(): Issue
    {
        $values = $this->values();

        try {
            $issue = Issue::query()->firstOrCreate(
                ['fingerprint' => $this->fingerprint],
                $values + [
                    'occurrences' => 1,
                    'first_seen_at' => now(),
                    'last_seen_at' => now(),
                ],
            );
        } catch (UniqueConstraintViolationException) {
            $issue = Issue::query()
                ->where('fingerprint', $this->fingerprint)
                ->firstOrFail();
        }

        if ($issue->wasRecentlyCreated) {
            return $issue;
        }

        $issue->increment('occurrences');
        $issue->update($values + ['last_seen_at' => now()]);

        return $issue->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function values(): array
    {
        $input = $this->data();

        return [
            'code' => $input->code,
            'type' => $input->type,
            'severity' => $input->severity,
            'message' => $input->message,
            'context' => $input->context,
            'exception' => $input->exception,
            'file' => $input->file,
            'line' => $input->line,
            'trace' => $input->trace,
        ];
    }

    private function data(): IssueStoreData
    {
        if (! $this->input instanceof IssueStoreData) {
            throw new InvalidArgumentException('IssueStoreLogic expects an IssueStoreData input.');
        }

        return $this->input;
    }

    /**
     * @return array<string, mixed>
     */
    private function maskContext(array $context): array
    {
        if (isset($context['destination']) && is_string($context['destination'])) {
            $context['destination'] = $this->maskDestination($context['destination']);
        }

        return $context;
    }

    private function maskDestination(string $destination): string
    {
        if (str_contains($destination, '@')) {
            [$local, $domain] = explode('@', $destination, 2);

            return ($local === '' ? '***' : mb_substr($local, 0, 1).'***').'@'.$domain;
        }

        $digits = preg_replace('/\D/', '', $destination) ?? '';

        if ($digits === '') {
            return '***';
        }

        $prefix = str_starts_with($destination, '+') ? '+' : '';

        return $prefix.str_repeat('*', max(0, strlen($digits) - 4)).substr($digits, -4);
    }
}
