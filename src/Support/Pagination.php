<?php

declare(strict_types=1);

namespace ReniBabu\ApiResponse\Support;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;

/**
 * Extracts metadata and navigation links from Laravel paginators.
 *
 * Supports length-aware (paginate()), simple (simplePaginate()) and cursor
 * (cursorPaginate()) paginators, through their contracts, so custom
 * implementations work as well.
 *
 * @internal
 */
final class Pagination
{
    /**
     * @phpstan-assert-if-true Paginator<array-key, mixed>|CursorPaginator<array-key, mixed> $value
     */
    public static function supports(mixed $value): bool
    {
        return $value instanceof Paginator || $value instanceof CursorPaginator;
    }

    /**
     * The items on the current page, re-indexed as a list.
     *
     * @param  Paginator<array-key, mixed>|CursorPaginator<array-key, mixed>  $paginator
     * @return list<mixed>
     */
    public static function items(Paginator|CursorPaginator $paginator): array
    {
        return array_values($paginator->items());
    }

    /**
     * @param  Paginator<array-key, mixed>|CursorPaginator<array-key, mixed>  $paginator
     * @return array<string, mixed>
     */
    public static function meta(Paginator|CursorPaginator $paginator): array
    {
        if ($paginator instanceof CursorPaginator) {
            return [
                'per_page' => $paginator->perPage(),
                'next_cursor' => $paginator->nextCursor()?->encode(),
                'prev_cursor' => $paginator->previousCursor()?->encode(),
                'has_more_pages' => $paginator->nextCursor() !== null,
            ];
        }

        if ($paginator instanceof LengthAwarePaginator) {
            return [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'has_more_pages' => $paginator->hasMorePages(),
            ];
        }

        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
            'has_more_pages' => $paginator->hasMorePages(),
        ];
    }

    /**
     * @param  Paginator<array-key, mixed>|CursorPaginator<array-key, mixed>  $paginator
     * @return array<string, string|null>
     */
    public static function links(Paginator|CursorPaginator $paginator): array
    {
        if ($paginator instanceof CursorPaginator) {
            return [
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ];
        }

        $links = ['first' => $paginator->url(1)];

        if ($paginator instanceof LengthAwarePaginator) {
            $links['last'] = $paginator->url(max($paginator->lastPage(), 1));
        }

        $links['prev'] = $paginator->previousPageUrl();
        $links['next'] = $paginator->nextPageUrl();

        return $links;
    }
}
