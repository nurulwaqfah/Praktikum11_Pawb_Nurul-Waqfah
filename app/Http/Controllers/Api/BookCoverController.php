<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookCoverController extends Controller
{
    // Upload atau mengganti cover buku
    public function store(Request $request, $id)
    {
        $request->validate([
            'cover' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $book = Book::find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak ditemukan.'
            ], 404);
        }

        // Simpan file cover baru ke penyimpanan privat
        $path = $request->file('cover')->store('covers', 'local');

        // Hapus cover lama jika sebelumnya sudah ada
        if ($book->cover_path) {
            Storage::disk('local')->delete($book->cover_path);
        }

        // Simpan informasi cover ke database
        $book->cover_path = $path;
        $book->cover_name = $request->file('cover')->getClientOriginalName();
        $book->save();

        return response()->json([
            'success' => true,
            'message' => 'Cover buku berhasil diunggah.',
            'data' => [
                'book_id' => $book->id,
                'cover_name' => $book->cover_name,
                'cover_path' => $book->cover_path,
            ]
        ], 201);
    }

    // Menampilkan cover buku
    
public function show($id)
{
    $book = Book::find($id);

    if (!$book || !$book->cover_path) {
        return response()->json([
            'success' => false,
            'message' => 'Cover buku tidak ditemukan.'
        ], 404);
    }

    $path = Storage::disk('local')->path($book->cover_path);

    if (!file_exists($path)) {
        return response()->json([
            'success' => false,
            'message' => 'File cover tidak tersedia.'
        ], 404);
    }

    $mimeType = mime_content_type($path);

    return response()->file($path, [
        'Content-Type' => $mimeType,
        'Content-Disposition' => 'inline; filename="' .
            basename($book->cover_name) . '"'
    ]);
}


    // Menghapus cover buku
    public function destroy($id)
    {
        $book = Book::find($id);

        if (!$book) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak ditemukan.'
            ], 404);
        }

        if ($book->cover_path) {
            Storage::disk('local')->delete($book->cover_path);
        }

        $book->cover_path = null;
        $book->cover_name = null;
        $book->save();

        return response()->json([
            'success' => true,
            'message' => 'Cover buku berhasil dihapus.'
        ]);
    }
}
