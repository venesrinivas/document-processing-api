<?php

namespace App\DTO\Request;

class SearchDocumentRequest
{
    public function __construct(
        private string $query = '',
        private ?string $status = null,
        private int $page = 1,
        private int $limit = 20,
    ) {}

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }
}
