<?php

namespace App\Support;

use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Ticket;

class KanvaSerializer
{
    public static function board(Board $board): array
    {
        $board->loadMissing('columns.tickets');

        return [
            'id' => (string) $board->id,
            'name' => $board->name,
            'description' => $board->description ?? '',
            'color' => $board->color,
            'columns' => $board->columns
                ->map(fn (BoardColumn $col) => self::column($col))
                ->values()
                ->all(),
            'createdAt' => $board->created_at?->toISOString() ?? now()->toISOString(),
            'updatedAt' => $board->updated_at?->toISOString() ?? now()->toISOString(),
        ];
    }

    public static function column(BoardColumn $column): array
    {
        return [
            'id' => (string) $column->id,
            'title' => $column->title,
            'color' => $column->color,
            'position' => (int) $column->position,
            'tickets' => $column->tickets
                ->map(fn (Ticket $ticket) => self::ticket($ticket))
                ->values()
                ->all(),
        ];
    }

    public static function ticket(Ticket $ticket): array
    {
        return [
            'id' => (string) $ticket->id,
            'title' => $ticket->title,
            'description' => $ticket->description ?? '',
            'priority' => $ticket->priority ?? 'medium',
            'tags' => array_values(array_filter(is_array($ticket->tags) ? $ticket->tags : [])),
            'dueDate' => $ticket->due_date ?? '',
            'position' => (int) $ticket->position,
            'createdAt' => $ticket->created_at?->toISOString() ?? now()->toISOString(),
            'updatedAt' => $ticket->updated_at?->toISOString() ?? now()->toISOString(),
        ];
    }
}
