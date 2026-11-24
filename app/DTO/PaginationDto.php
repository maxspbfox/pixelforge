<?php

namespace App\DTO;

final readonly class PaginationDto
{
    public function __construct(
        public ?int $limit = null,
        public ?string $status = null,
        public ?string $cursor = null,
    ) {}

    private function limit(): int
    {
        $dirtyLimit = $this->limit ?? config('pixelforge.limit');

        return max(1, min(100, (int) $dirtyLimit));
    }

    public function queryString(): string
    {
        return http_build_query([
            'limit' => $this->limit(),
            ...($this->status !== null ? ['status' => $this->status] : []),
            ...($this->cursor !== null ? ['cursor' => $this->cursor] : []),
        ]);
    }
}
