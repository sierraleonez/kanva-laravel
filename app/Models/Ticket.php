<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'board_column_id',
        'title',
        'description',
        'priority',
        'tags',
        'due_date',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'position' => 'integer',
        ];
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class, 'board_column_id');
    }
}
