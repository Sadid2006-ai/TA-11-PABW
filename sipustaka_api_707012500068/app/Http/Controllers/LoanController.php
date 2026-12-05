<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $loans = Loan::with('book')
            ->where('user_id', $request->user()->id)
            ->get();

        return response()->json([
            'message' => 'Daftar peminjaman',
            'data'    => $loans,
        ]);
    }

    public function show(Request $request, Loan $loan): JsonResponse
    {
        if ($loan->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak mengakses peminjaman ini'], 403);
        }

        return response()->json([
            'message' => 'Detail peminjaman',
            'data'    => $loan->load('book'),
        ]);
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $book = Book::findOrFail($request->book_id);

        if ($book->stok < 1) {
            return response()->json([
                'message' => 'Data tidak valid',
                'errors'  => ['book_id' => ['Stok buku habis']],
            ], 422);
        }

        $loan = DB::transaction(function () use ($request, $book) {
            $book->decrement('stok');

            return Loan::create([
                'book_id'         => $book->id,
                'user_id'         => $request->user()->id,
                'tanggal_pinjam'  => $request->tanggal_pinjam,
                'tanggal_kembali' => $request->tanggal_kembali,
                'status'          => 'Dipinjam',
            ]);
        });

        return response()->json([
            'message' => 'Peminjaman berhasil dicatat',
            'data'    => $loan->load('book'),
        ], 201);
    }

    public function update(UpdateLoanRequest $request, Loan $loan): JsonResponse
    {
        if ($loan->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah peminjaman ini'], 403);
        }

        $data = $request->validated();

        DB::transaction(function () use ($loan, &$data) {
            // kalau baru dikembalikan: stok bertambah, tanggal kembali diisi
            if (($data['status'] ?? null) === 'Dikembalikan' && $loan->status === 'Dipinjam') {
                $loan->book->increment('stok');
                $data['tanggal_kembali'] = $data['tanggal_kembali'] ?? now()->toDateString();
            }

            $loan->update($data);
        });

        return response()->json([
            'message' => 'Peminjaman berhasil diubah',
            'data'    => $loan->fresh()->load('book'),
        ]);
    }

    public function destroy(Request $request, Loan $loan): JsonResponse
    {
        if ($loan->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus peminjaman ini'], 403);
        }

        DB::transaction(function () use ($loan) {
            // kalau masih dipinjam, kembalikan stoknya
            if ($loan->status === 'Dipinjam') {
                $loan->book->increment('stok');
            }
            $loan->delete();
        });

        return response()->json(['message' => 'Peminjaman berhasil dihapus']);
    }
}