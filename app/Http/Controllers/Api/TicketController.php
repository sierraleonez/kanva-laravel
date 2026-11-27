<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Ticket;
use App\Support\KanvaSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function store(Request $request, Board $board, BoardColumn $column): JsonResponse
    {
        abort_unless($column->board_id === $board->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
            'dueDate' => ['nullable', 'string', 'max:20'],
        ]);

        $maxPosition = $column->tickets()->max('position');
        $nextPosition = $maxPosition === null ? 0 : ((int) $maxPosition + 1);

        $tags = collect($data['tags'] ?? [])
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->values()
            ->all();

        $column->tickets()->create([
            'title' => trim($data['title']),
            'description' => trim((string) ($data['description'] ?? '')),
            'priority' => $data['priority'] ?? 'medium',
            'tags' => $tags,
            'due_date' => ! empty($data['dueDate']) ? trim($data['dueDate']) : null,
            'position' => $nextPosition,
        ]);

        $board->touch();

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ], 201);
    }

    public function update(Request $request, Board $board, Ticket $ticket): JsonResponse
    {
        $ticket->load('column');
        abort_unless($ticket->column && $ticket->column->board_id === $board->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
            'dueDate' => ['nullable', 'string', 'max:20'],
            'columnId' => ['nullable', 'integer'],
        ]);

        $tags = collect($data['tags'] ?? [])
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->values()
            ->all();

        DB::transaction(function () use ($board, $ticket, $data, $tags) {
            $sourceColumnId = $ticket->board_column_id;
            $targetColumnId = isset($data['columnId']) ? (int) $data['columnId'] : $sourceColumnId;

            if ($targetColumnId !== $sourceColumnId) {
                $targetColumn = $board->columns()->whereKey($targetColumnId)->first();
                abort_unless($targetColumn !== null, 422, 'Target column does not belong to this board.');

                $maxPos = $targetColumn->tickets()->max('position');
                $ticket->board_column_id = $targetColumn->id;
                $ticket->position = $maxPos === null ? 0 : ((int) $maxPos + 1);
            }

            $ticket->title = trim($data['title']);
            $ticket->description = trim((string) ($data['description'] ?? ''));
            $ticket->priority = $data['priority'] ?? $ticket->priority;
            $ticket->tags = $tags;
            $ticket->due_date = ! empty($data['dueDate']) ? trim($data['dueDate']) : null;
            $ticket->save();

            if ($targetColumnId !== $sourceColumnId) {
                $this->reindexColumn($sourceColumnId);
            }

            $board->touch();
        });

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ]);
    }

    public function move(Request $request, Board $board, Ticket $ticket): JsonResponse
    {
        $ticket->load('column');
        abort_unless($ticket->column && $ticket->column->board_id === $board->id, 404);

        $data = $request->validate([
            'targetColumnId' => ['required', 'integer'],
            'targetIndex' => ['nullable', 'integer', 'min:0'],
        ]);

        $targetColumn = $board->columns()->whereKey((int) $data['targetColumnId'])->first();
        abort_unless($targetColumn !== null, 422, 'Target column does not belong to this board.');

        DB::transaction(function () use ($board, $ticket, $targetColumn, $data) {
            $sourceColumnId = $ticket->board_column_id;

            if ($sourceColumnId === $targetColumn->id) {
                $siblings = $targetColumn->tickets()
                    ->whereKeyNot($ticket->id)
                    ->get()
                    ->values()
                    ->all();

                $insertAt = isset($data['targetIndex'])
                    ? max(0, min((int) $data['targetIndex'], count($siblings)))
                    : count($siblings);

                array_splice($siblings, $insertAt, 0, [$ticket]);

                foreach ($siblings as $pos => $item) {
                    $item->update(['position' => $pos]);
                }
            } else {
                $destTickets = $targetColumn->tickets()->get()->values()->all();

                $insertAt = isset($data['targetIndex'])
                    ? max(0, min((int) $data['targetIndex'], count($destTickets)))
                    : count($destTickets);

                $ticket->board_column_id = $targetColumn->id;
                $ticket->save();

                array_splice($destTickets, $insertAt, 0, [$ticket]);

                foreach ($destTickets as $pos => $item) {
                    $item->update(['position' => $pos]);
                }

                $this->reindexColumn($sourceColumnId);
            }

            $board->touch();
        });

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ]);
    }

    public function destroy(Board $board, Ticket $ticket): JsonResponse
    {
        $ticket->load('column');
        abort_unless($ticket->column && $ticket->column->board_id === $board->id, 404);

        DB::transaction(function () use ($board, $ticket) {
            $columnId = $ticket->board_column_id;
            $ticket->delete();
            $this->reindexColumn($columnId);
            $board->touch();
        });

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ]);
    }

    private function reindexColumn(int $columnId): void
    {
        $tickets = Ticket::where('board_column_id', $columnId)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        foreach ($tickets as $pos => $item) {
            if ((int) $item->position !== $pos) {
                $item->update(['position' => $pos]);
            }
        }
    }
}
