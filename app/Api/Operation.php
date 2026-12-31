<?php

namespace App\Api;

use Closure;

/** REST ve MCP'nin ortak işlemi. */
final readonly class Operation
{
    /**
     * @param  array<string, array<string, mixed>>  $input  alan => JSON Schema
     * @param  list<string>  $required
     * @param  Closure(array<string, mixed>): array<string, mixed>  $run
     */
    public function __construct(
        public string $name,
        public string $title,
        public string $description,
        public Scope $scope,
        public Closure $run,
        public array $input = [],
        public array $required = [],
        public bool $destructive = false,
    ) {}

    public function readOnly(): bool
    {
        return in_array($this->scope, [Scope::ReadContent, Scope::ReadSettings], true);
    }
}
