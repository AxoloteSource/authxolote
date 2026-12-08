<?php

namespace App\Logics\Issue;

use App\Data\Issue\IssueStoreData;
use App\Models\Issue;
use AxoloteSource\Logics\Logics\StoreLogic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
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
        $this->fingerprint = sha1($this->input->code.'|'.$this->input->exception);
        $this->input->context = $this->maskContext($this->input->context);
        $this->input->trace = is_string($this->input->trace)
            ? Str::limit($this->input->trace, 8192, '')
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
        return [
            'code' => $this->input->code,
            'type' => $this->input->type,
            'severity' => $this->input->severity,
            'message' => $this->input->message,
            'context' => $this->input->context,
            'exception' => $this->input->exception,
            'file' => $this->input->file,
            'line' => $this->input->line,
            'trace' => $this->input->trace,
        ];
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
