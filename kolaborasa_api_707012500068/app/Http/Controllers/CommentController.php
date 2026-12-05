<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Idea;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    // PUBLIK
    public function index(Idea $idea)
    {
        $comments = $idea->comments()->with('user:id,name')->latest()->get();

        return response()->json($comments);
    }

    // WAJIB LOGIN
    public function store(CommentRequest $request, Idea $idea)
    {
        $comment = Comment::create([
            'idea_id' => $idea->id,
            'user_id' => $request->user()->id,
            'isi' => $request->isi,
        ]);

        return response()->json([
            'message' => 'Komentar berhasil ditambahkan',
            'data' => $comment,
        ], 201);
    }

    // WAJIB LOGIN + PEMILIK
    public function update(CommentRequest $request, Comment $comment)
    {
        if ($comment->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah komentar ini'], 403);
        }

        $comment->update(['isi' => $request->isi]);

        return response()->json([
            'message' => 'Komentar berhasil diubah',
            'data' => $comment,
        ]);
    }

    // WAJIB LOGIN + PEMILIK
    public function destroy(Request $request, Comment $comment)
    {
        if ($comment->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus komentar ini'], 403);
        }

        $comment->delete();

        return response()->json(['message' => 'Komentar berhasil dihapus']);
    }
}