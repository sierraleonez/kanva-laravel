<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Support\KanvaSerializer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class BoardController extends Controller
{
    public function index(): JsonResponse
    {
        $boards = Board::with(['columns.tickets'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'boards' => $boards
                ->map(fn (Board $board) => KanvaSerializer::board($board))
                ->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'color' => ['nullable', 'string', 'max:20'],
            'withDefaultColumns' => ['nullable', 'boolean'],
        ]);

        $board = DB::transaction(function () use ($data) {
            $board = Board::create([
                'name' => trim($data['name']),
                'description' => trim((string) ($data['description'] ?? '')),
                'color' => $data['color'] ?? '#4f46e5',
            ]);

            if ($data['withDefaultColumns'] ?? false) {
                $defaults = [
                    ['title' => 'To Do', 'color' => '#64748b', 'position' => 0],
                    ['title' => 'In Progress', 'color' => '#3b82f6', 'position' => 1],
                    ['title' => 'Done', 'color' => '#10b981', 'position' => 2],
                ];
                foreach ($defaults as $col) {
                    $board->columns()->create($col);
                }
            }

            return $board;
        });

        return response()->json([
            'board' => KanvaSerializer::board($board->load('columns.tickets')),
        ], 201);
    }

    public function update(Request $request, Board $board): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $board->update([
            'name' => trim($data['name']),
            'description' => trim((string) ($data['description'] ?? '')),
            'color' => $data['color'] ?? $board->color,
        ]);

        return response()->json([
            'board' => KanvaSerializer::board($board->fresh(['columns.tickets'])),
        ]);
    }

    public function destroy(Board $board): Response
    {
        $board->delete();

        return response()->noContent();
    }
}
