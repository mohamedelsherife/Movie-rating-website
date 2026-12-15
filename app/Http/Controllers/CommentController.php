<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

/** Comment moderation for admins: read and delete, never edit. */
class CommentController extends Controller
{
    private const TYPES = ['all' => 'All', 'movies' => 'Movies', 'series' => 'TV Series'];

    public function index(Request $request)
    {
        $type = is_string($request->type) && isset(self::TYPES[$request->type]) ? $request->type : 'all';

        $comments = Comment::with(['user', 'movie', 'series'])
            ->when($type === 'movies', fn ($query) => $query->whereNotNull('movie_id'))
            ->when($type === 'series', fn ($query) => $query->whereNotNull('series_id'))
            ->latest()->orderByDesc('id')
            ->paginate(20)->withQueryString();

        // The last comment of the last page was deleted: show the page before it.
        if ($comments->isEmpty() && $comments->currentPage() > 1) {
            return redirect($comments->url($comments->lastPage()))->with('success', session('success'));
        }

        return view('admin.comments.index', ['comments' => $comments, 'type' => $type, 'types' => self::TYPES]);
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back()->with('success', 'Comment deleted successfully');
    }
}
