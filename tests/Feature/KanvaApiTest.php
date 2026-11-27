<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KanvaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_crud_lifecycle_for_boards_columns_and_tickets(): void
    {
        // Create board with default columns
        $createBoard = $this->postJson('/api/boards', [
            'name' => 'Sprint 1',
            'description' => 'Core milestones',
            'color' => '#4f46e5',
            'withDefaultColumns' => true,
        ]);

        $createBoard->assertCreated()
            ->assertJsonPath('board.name', 'Sprint 1')
            ->assertJsonCount(3, 'board.columns');

        $boardId = $createBoard->json('board.id');
        $todoColId = $createBoard->json('board.columns.0.id');
        $inProgressColId = $createBoard->json('board.columns.1.id');

        // Update board
        $this->putJson("/api/boards/{$boardId}", [
            'name' => 'Sprint 1 Updated',
            'description' => 'Updated desc',
            'color' => '#10b981',
        ])->assertOk()->assertJsonPath('board.name', 'Sprint 1 Updated');

        // Create column
        $addCol = $this->postJson("/api/boards/{$boardId}/columns", [
            'title' => 'Review',
            'color' => '#8b5cf6',
        ]);
        $addCol->assertCreated()->assertJsonCount(4, 'board.columns');
        $reviewColId = $addCol->json('board.columns.3.id');

        // Update column
        $this->putJson("/api/boards/{$boardId}/columns/{$reviewColId}", [
            'title' => 'Code Review',
            'color' => '#ec4899',
        ])->assertOk()->assertJsonPath('board.columns.3.title', 'Code Review');

        // Move column left
        $this->patchJson("/api/boards/{$boardId}/columns/{$reviewColId}/move", [
            'direction' => 'left',
        ])->assertOk()->assertJsonPath('board.columns.2.id', $reviewColId);

        // Create ticket
        $addTicket = $this->postJson("/api/boards/{$boardId}/columns/{$todoColId}/tickets", [
            'title' => 'Ship SQLite backend',
            'description' => 'Use Eloquent models',
            'priority' => 'high',
            'tags' => ['laravel', 'sqlite'],
            'dueDate' => '2026-12-01',
        ]);
        $addTicket->assertCreated()
            ->assertJsonPath('board.columns.0.tickets.0.title', 'Ship SQLite backend');

        $ticketId = $addTicket->json('board.columns.0.tickets.0.id');

        // Update ticket
        $this->putJson("/api/boards/{$boardId}/tickets/{$ticketId}", [
            'title' => 'Ship SQLite backend v2',
            'description' => 'Updated notes',
            'priority' => 'urgent',
            'tags' => ['sqlite'],
            'dueDate' => '2026-12-05',
        ])->assertOk()
            ->assertJsonPath('board.columns.0.tickets.0.priority', 'urgent');

        // Move ticket to In Progress
        $this->patchJson("/api/boards/{$boardId}/tickets/{$ticketId}/move", [
            'targetColumnId' => (int) $inProgressColId,
            'targetIndex' => 0,
        ])->assertOk()
            ->assertJsonCount(0, 'board.columns.0.tickets')
            ->assertJsonCount(1, 'board.columns.1.tickets');

        // Delete ticket
        $this->deleteJson("/api/boards/{$boardId}/tickets/{$ticketId}")
            ->assertOk()
            ->assertJsonCount(0, 'board.columns.1.tickets');

        // Delete column
        $this->deleteJson("/api/boards/{$boardId}/columns/{$reviewColId}")
            ->assertOk()
            ->assertJsonCount(3, 'board.columns');

        // Delete board
        $this->deleteJson("/api/boards/{$boardId}")->assertNoContent();
        $this->getJson('/api/boards')->assertOk()->assertJsonCount(0, 'boards');
    }
}
