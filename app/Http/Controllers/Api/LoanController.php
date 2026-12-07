<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    // Menampilkan peminjaman milik pengguna yang login
    public function index(Request $request)
    {
        $loans = Loan::with('book')
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data peminjaman berhasil ditampilkan',
            'data' => $loans
        ], 200);
    }

    // Menampilkan detail peminjaman
    public function show(Request $request, $id)
    {
        $loan = Loan::with('book')
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (!$loan) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjaman tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail peminjaman berhasil ditampilkan',
            'data' => $loan
        ], 200);
    }

    // Menambahkan peminjaman
    public function store(StoreLoanRequest $request)
    {
        $validated = $request->validated();

        $loan = DB::transaction(function () use ($request, $validated) {
            $book = Book::where('id', $validated['book_id'])
                ->lockForUpdate()
                ->first();

            if (!$book || $book->stok < 1) {
                return null;
            }

            $book->decrement('stok');

            return Loan::create([
                'book_id' => $book->id,
                'user_id' => $request->user()->id,
                'tanggal_pinjam' => $validated['tanggal_pinjam'],
                'tanggal_kembali' => null,
                'status' => 'Dipinjam',
            ]);
        });

        if (!$loan) {
            return response()->json([
                'success' => false,
                'message' => 'Stok buku tidak tersedia'
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Peminjaman berhasil ditambahkan',
            'data' => $loan->load('book')
        ], 201);
    }

    // Mengubah data peminjaman
    public function update(UpdateLoanRequest $request, $id)
    {
        $loan = Loan::where('user_id', $request->user()->id)
            ->find($id);

        if (!$loan) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjaman tidak ditemukan'
            ], 404);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($loan, $validated) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->first();

            if (
                isset($validated['status']) &&
                $validated['status'] === 'Dikembalikan' &&
                $loan->status !== 'Dikembalikan'
            ) {
                $book = Book::whereKey($loan->book_id)
                    ->lockForUpdate()
                    ->first();

                if ($book) {
                    $book->increment('stok');
                }

                $loan->tanggal_kembali = $validated['tanggal_kembali']
                    ?? now()->toDateString();
            }

            if (
                isset($validated['status']) &&
                $validated['status'] === 'Dipinjam' &&
                $loan->status === 'Dikembalikan'
            ) {
                $book = Book::whereKey($loan->book_id)
                    ->lockForUpdate()
                    ->first();

                if (!$book || $book->stok < 1) {
                    abort(422, 'Stok buku tidak tersedia.');
                }

                $book->decrement('stok');
                $loan->tanggal_kembali = null;
            }

            if (isset($validated['tanggal_kembali'])) {
                $loan->tanggal_kembali = $validated['tanggal_kembali'];
            }

            if (isset($validated['status'])) {
                $loan->status = $validated['status'];
            }

            $loan->save();
        });

        return response()->json([
            'success' => true,
            'message' => 'Data peminjaman berhasil diperbarui',
            'data' => $loan->fresh()->load('book')
        ], 200);
    }

    // Menghapus data peminjaman
    public function destroy(Request $request, $id)
    {
        $loan = Loan::where('user_id', $request->user()->id)
            ->find($id);

        if (!$loan) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjaman tidak ditemukan'
            ], 404);
        }

        DB::transaction(function () use ($loan) {
            $loan = Loan::whereKey($loan->id)->lockForUpdate()->first();

            if ($loan->status === 'Dipinjam') {
                $book = Book::whereKey($loan->book_id)
                    ->lockForUpdate()
                    ->first();

                if ($book) {
                    $book->increment('stok');
                }
            }

            $loan->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Data peminjaman berhasil dihapus'
        ], 200);
    }
}
