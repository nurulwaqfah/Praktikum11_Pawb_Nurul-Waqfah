<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    // Menampilkan seluruh data buku
    public function index()
    {
        $books = Book::all();

        return response()->json([
            'message' => 'Data buku berhasil ditampilkan',
            'data' => $books
        ], 200);
    }

    // Menyimpan data buku baru
    public function store(StoreBookRequest $request)
    {
        $book = Book::create($request->validated());

        return response()->json([
            'message' => 'Buku berhasil ditambahkan',
            'data' => $book
        ], 201);
    }

    // Menampilkan detail satu buku
    public function show($id)
    {
        $book = Book::find($id);

        if (!$book) {
            return response()->json([
                'message' => 'Data buku tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'message' => 'Detail buku berhasil ditampilkan',
            'data' => $book
        ], 200);
    }

    // Mengubah data buku
    public function update(UpdateBookRequest $request, $id)
    {
        $book = Book::find($id);

        if (!$book) {
            return response()->json([
                'message' => 'Data buku tidak ditemukan'
            ], 404);
        }

        $book->update($request->validated());

        return response()->json([
            'message' => 'Buku berhasil diperbarui',
            'data' => $book
        ], 200);
    }

    // Menghapus data buku
    public function destroy($id)
{
    $book = Book::find($id);

    if (!$book) {
        return response()->json([
            'success' => false,
            'message' => 'Buku tidak ditemukan.'
        ], 404);
    }

    // Hapus file cover jika tersedia
    if ($book->cover_path) {
        Storage::disk('local')->delete($book->cover_path);
    }

    // Hapus data buku
    $book->delete();

    return response()->json([
        'success' => true,
        'message' => 'Buku berhasil dihapus.'
    ]);
}
}