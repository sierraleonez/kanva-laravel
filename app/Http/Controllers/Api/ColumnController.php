<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Support\KanvaSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ColumnController extends Controller
{
    public function store(Request $request, Board $board): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $maxPosition = $board->columns()->max('position');
        $nextPosition = $maxPosition === null ? 0 : ((int) $maxPosition + 1);

        $board->columns()->create([
            'title' => trim($data['title']),
            'color' => $data['color'] ?? '#64748b',
            'position' => $nextPosition,
        ]);

        $board->touch();

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ], 201);
    }

    public function update(Request $request, Board $board, BoardColumn $column): JsonResponse
    {
        abort_unless($column->board_id === $board->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $column->update([
            'title' => trim($data['title']),
            'color' => $data['color'] ?? $column->color,
        ]);

        $board->touch();

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ]);
    }

    public function move(Request $request, Board $board, BoardColumn $column): JsonResponse
    {
        abort_unless($column->board_id === $board->id, 404);

        $data = $request->validate([
            'direction' => ['required', 'in:left,right'],
        ]);

        DB::transaction(function () use ($board, $column, $data) {
            $columns = $board->columns()->get()->values();
            $index = $columns->search(fn (BoardColumn $c) => $c->id === $column->id);

            if ($index === false) {
                return;
            }

            $targetIndex = $data['direction'] === 'left' ? $index - 1 : $index + 1;
            if ($targetIndex < 0 || $targetIndex >= $columns->count()) {
                return;
            }

            $ordered = $columns->all();
            [$moved] = array_splice($ordered, $index, 1);
            array_splice($ordered, $targetIndex, 0, [$moved]);

            foreach ($ordered as $pos => $col) {
                $col->update(['position' => $pos]);
            }

            $board->touch();
        });

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ]);
    }

    public function destroy(Board $board, BoardColumn $column): JsonResponse
    {
        abort_unless($column->board_id === $board->id, 404);

        DB::transaction(function () use ($board, $column) {
            $column->delete();

            $remaining = $board->columns()->get()->values();
            foreach ($remaining as $pos => $col) {
                $col->update(['position' => $pos]);
            }

            $board->touch();
        });

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ]);
    }
}
