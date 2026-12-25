<?php
declare(strict_types=1);

namespace App\Support;

final class Paginator
{
    public readonly int $page;
    public readonly int $perPage;
    public readonly int $total;
    public readonly int $totalPages;

    public function __construct(int $total, int $page, int $perPage = 20)
    {
        $this->total = max(0, $total);
        $this->perPage = max(1, $perPage);
        $this->totalPages = max(1, (int) ceil($this->total / $this->perPage));
        $this->page = max(1, min($page, $this->totalPages));
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function hasPrev(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages;
    }

    public function rangeStart(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function rangeEnd(): int
    {
        return min($this->offset() + $this->perPage, $this->total);
    }

    public function pages(int $window = 2): array
    {
        $start = max(1, $this->page - $window);
        $end = min($this->totalPages, $this->page + $window);
        return range($start, $end);
    }
}