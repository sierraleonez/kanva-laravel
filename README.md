# Kanva — Laravel + SQLite Project Management

A simple Kanban project management web app built with **Laravel**, **SQLite** (zero external database server), and **React + TypeScript + Vite**.

## Scope
- **CRUD Boards**: Create, view, switch, edit, and delete boards (with accent colors and optional starter columns).
- **CRUD Board Columns**: Add, rename/recolor, reorder left/right, and delete columns.
- **CRUD Tickets**: Quick-add or create with details (priority, tags, due date, description), edit, drag-and-drop across/within columns, search/filter, and delete.
- **SQLite-only storage**: Persists all data in a single SQLite file (`database/database.sqlite`) with foreign key cascades enabled.

## Running with Docker
```bash
docker build -t kanva-laravel .
docker run --rm -p 8000:8000 kanva-laravel
```
Open `http://localhost:8000`.

## Running Locally (PHP 8.3+, Composer, Node 20+)
```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

## Tests
```bash
php artisan test
```
