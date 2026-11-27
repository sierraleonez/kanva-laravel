<?php

use App\Http\Controllers\Api\BoardController;
use App\Http\Controllers\Api\ColumnController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

// Boards CRUD
Route::get('/boards', [BoardController::class, 'index']);
Route::post('/boards', [BoardController::class, 'store']);
Route::put('/boards/{board}', [BoardController::class, 'update']);
Route::delete('/boards/{board}', [BoardController::class, 'destroy']);

// Columns CRUD & reorder
Route::post('/boards/{board}/columns', [ColumnController::class, 'store']);
Route::put('/boards/{board}/columns/{column}', [ColumnController::class, 'update']);
Route::patch('/boards/{board}/columns/{column}/move', [ColumnController::class, 'move']);
Route::delete('/boards/{board}/columns/{column}', [ColumnController::class, 'destroy']);

// Tickets CRUD & drag-and-drop move
Route::post('/boards/{board}/columns/{column}/tickets', [TicketController::class, 'store']);
Route::put('/boards/{board}/tickets/{ticket}', [TicketController::class, 'update']);
Route::patch('/boards/{board}/tickets/{ticket}/move', [TicketController::class, 'move']);
Route::delete('/boards/{board}/tickets/{ticket}', [TicketController::class, 'destroy']);
