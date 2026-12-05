<?php

namespace App\Http\Controllers;

use App\Http\Requests\IdeaRequest;
use App\Http\Requests\StatusRequest;
use App\Models\Idea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IdeaController extends Controller
{
    // PUBLIK
    public function index()
    {
        $ideas = Idea::with('user:id,name')
            ->withCount('comments')
            ->latest()
            ->get();

        return response()->json($ideas);
    }

    // PUBLIK
    public function show(Idea $idea)
    {
        $idea->load('user:id,name')->loadCount('comments');

        return response()->json($idea);
    }

    // WAJIB LOGIN
    public function store(IdeaRequest $request)
    {
        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('gambar');
        }

        if ($request->hasFile('dokumen')) {
            $data['dokumen'] = $request->file('dokumen')->store('dokumen');
        }

        $idea = Idea::create($data);

        return response()->json([
            'message' => 'Ide berhasil ditambahkan',
            'data' => $idea,
        ], 201);
    }

    // WAJIB LOGIN + PEMILIK
    public function update(IdeaRequest $request, Idea $idea)
    {
        if ($idea->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah ide ini'], 403);
        }

        $data = $request->validated();

        if ($request->hasFile('gambar')) {
            if ($idea->gambar) {
                Storage::delete($idea->gambar); // hapus gambar lama
            }
            $data['gambar'] = $request->file('gambar')->store('gambar');
        }

        if ($request->hasFile('dokumen')) {
            if ($idea->dokumen) {
                Storage::delete($idea->dokumen); // hapus dokumen lama
            }
            $data['dokumen'] = $request->file('dokumen')->store('dokumen');
        }

        $idea->update($data);

        return response()->json([
            'message' => 'Ide berhasil diubah',
            'data' => $idea,
        ]);
    }

    // WAJIB LOGIN + PEMILIK (atau admin)
    public function destroy(Request $request, Idea $idea)
    {
        $user = $request->user();

        if ($idea->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Anda tidak berhak menghapus ide ini'], 403);
        }

        if ($idea->gambar) {
            Storage::delete($idea->gambar);
        }
        if ($idea->dokumen) {
            Storage::delete($idea->dokumen);
        }

        $idea->delete();

        return response()->json(['message' => 'Ide berhasil dihapus']);
    }

    // WAJIB LOGIN + ADMIN
    public function updateStatus(StatusRequest $request, Idea $idea)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Hanya admin yang boleh mengubah status'], 403);
        }

        $idea->update(['status' => $request->status]);

        return response()->json([
            'message' => 'Status ide berhasil diubah',
            'data' => $idea,
        ]);
    }

    // PUBLIK: buka gambar dari folder private
    public function gambar(Idea $idea)
    {
        if (! $idea->gambar || ! Storage::exists($idea->gambar)) {
            return response()->json(['message' => 'Gambar tidak ditemukan'], 404);
        }

        return Storage::response($idea->gambar);
    }

    // PUBLIK: buka dokumen dari folder private
    public function dokumen(Idea $idea)
    {
        if (! $idea->dokumen || ! Storage::exists($idea->dokumen)) {
            return response()->json(['message' => 'Dokumen tidak ditemukan'], 404);
        }

        return Storage::response($idea->dokumen);
    }
}