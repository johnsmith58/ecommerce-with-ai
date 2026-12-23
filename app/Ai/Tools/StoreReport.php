<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

abstract class StoreReport implements Tool
{
    protected const MODES = ['list'];

    public function schema(JsonSchema $schema): array
    {
        return [
            'mode' => $schema->string()->enum(static::MODES)->required(),
            'search' => $schema->string()->description('Optional literal name or invoice number')->nullable(),
            'from' => $schema->string()->description('Inclusive YYYY-MM-DD')->nullable(),
            'to' => $schema->string()->description('Inclusive YYYY-MM-DD')->nullable(),
        ];
    }

    final public function handle(Request $request): string
    {
        $filters = $request->validate([
            'mode' => ['required', 'in:'.implode(',', static::MODES)],
            'search' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...(($request['from'] ?? null) ? ['after_or_equal:from'] : [])],
            'below' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ]);

        return json_encode(['filters' => $filters, 'list_limit' => 25, 'result' => $this->report($filters)], JSON_THROW_ON_ERROR);
    }

    protected function period($query, array $filters, string $column = 'purchased_at')
    {
        if ($filters['from'] ?? null) {
            $query->where($column, '>=', $filters['from']);
        }
        if ($filters['to'] ?? null) {
            $query->where($column, '<', Carbon::parse($filters['to'])->addDay());
        }

        return $query;
    }

    abstract protected function report(array $filters): array;
}
