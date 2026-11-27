<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->default('');
            $table->string('color', 20)->default('#4f46e5');
            $table->timestamps();
        });

        Schema::create('board_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
            $table->string('title');
            $table->string('color', 20)->default('#64748b');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['board_id', 'position']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_column_id')->constrained('board_columns')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->default('');
            $table->string('priority', 20)->default('medium');
            $table->json('tags')->nullable();
            $table->string('due_date', 20)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['board_column_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('board_columns');
        Schema::dropIfExists('boards');
    }
};
