<?php

namespace Database\Seeders;

use App\Models\Board;
use Illuminate\Database\Seeder;

class KanvaSeeder extends Seeder
{
    public function run(): void
    {
        if (Board::query()->exists()) {
            return;
        }

        $board = Board::create([
            'name' => 'Product Roadmap',
            'description' => 'Track upcoming features, active work, and shipped milestones.',
            'color' => '#4f46e5',
        ]);

        $todo = $board->columns()->create([
            'title' => 'To Do',
            'color' => '#64748b',
            'position' => 0,
        ]);

        $inProgress = $board->columns()->create([
            'title' => 'In Progress',
            'color' => '#3b82f6',
            'position' => 1,
        ]);

        $done = $board->columns()->create([
            'title' => 'Done',
            'color' => '#10b981',
            'position' => 2,
        ]);

        $todo->tickets()->createMany([
            [
                'title' => 'Design onboarding checklist',
                'description' => 'Draft a concise first-run experience highlighting boards, columns, and ticket drag-and-drop.',
                'priority' => 'medium',
                'tags' => ['design', 'ux'],
                'due_date' => null,
                'position' => 0,
            ],
            [
                'title' => 'Add keyboard shortcuts',
                'description' => 'Support Escape to close modals and quick Enter submission on inline forms.',
                'priority' => 'low',
                'tags' => ['enhancement'],
                'due_date' => null,
                'position' => 1,
            ],
        ]);

        $inProgress->tickets()->create([
            'title' => 'Build Kanban board workspace',
            'description' => 'Full CRUD for boards, columns, and tickets backed by Laravel and SQLite.',
            'priority' => 'high',
            'tags' => ['laravel', 'core'],
            'due_date' => null,
            'position' => 0,
        ]);

        $done->tickets()->create([
            'title' => 'Set up SQLite persistence',
            'description' => 'Zero external database server required — everything persists directly to SQLite.',
            'priority' => 'medium',
            'tags' => ['sqlite'],
            'due_date' => null,
            'position' => 0,
        ]);
    }
}
