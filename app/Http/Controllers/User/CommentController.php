<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    private const RULES = 'required|string|max:2000';

    public function store(Request $request, string $type, Movie|Series $title)
    {
        $data = $request->validate(['body' => self::RULES], [], ['body' => 'comment']);

        $title->comments()->create($data + ['user_id' => $request->user()->id]);

        return redirect($title->url() . '#comments')->with('success', 'Your comment was posted.');
    }

    // Edit forms use their own field name, so their errors never show up in the "new comment" form.
    public function update(Request $request, Comment $comment)
    {
        $data = $request->validate(['edit_body' => self::RULES], [], ['edit_body' => 'comment']);

        $comment->update(['body' => $data['edit_body']]);

        // The details page saves in place (public/js/user.js).
        if ($request->expectsJson()) {
            return response()->json([
                'body'   => $comment->body,
                'edited' => $comment->wasChanged() || $comment->updated_at->gt($comment->created_at),
            ]);
        }

        return back()->withFragment('comments')->with('success', 'Your comment was updated.');
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back()->withFragment('comments')->with('success', 'Your comment was deleted.');
    }
}
