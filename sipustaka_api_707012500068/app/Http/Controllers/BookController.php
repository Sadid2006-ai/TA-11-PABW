<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'message' => 'Daftar buku',
            'data'    => Book::all(),
        ]);
    }

    public function show(Book $book): JsonResponse
    {
        return response()->json([
            'message' => 'Detail buku',
            'data'    => $book,
        ]);
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('cover')) {
            $data['cover'] = $request->file('cover')->store('covers', 'local');
        }

        $book = Book::create($data);

        return response()->json([
            'message' => 'Buku berhasil ditambahkan',
            'data'    => $book,
        ], 201);
    }

    public function update(UpdateBookRequest $request, Book $book): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('cover')) {
            // hapus sampul lama
            if ($book->cover) {
                Storage::disk('local')->delete($book->cover);
            }
            $data['cover'] = $request->file('cover')->store('covers', 'local');
        } else {
            unset($data['cover']);
        }

        $book->update($data);

        return response()->json([
            'message' => 'Buku berhasil diubah',
            'data'    => $book,
        ]);
    }

    public function destroy(Book $book): JsonResponse
    {
        if ($book->cover) {
            Storage::disk('local')->delete($book->cover);
        }

        $book->delete();

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    public function cover(Book $book)
    {
        if (! $book->cover || ! Storage::disk('local')->exists($book->cover)) {
            return response()->json(['message' => 'Sampul tidak ditemukan'], 404);
        }

        return Storage::disk('local')->response($book->cover);
    }
}