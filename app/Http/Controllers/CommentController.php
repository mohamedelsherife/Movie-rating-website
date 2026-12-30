<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

/** Comment moderation for admins: read and delete, never edit. */
class CommentController extends Controller
{
    private const TYPES = ['all' => 'All types', 'movies' => 'Movies', 'series' => 'TV Series'];

    public function index(Request $request)
    {
        $type = is_string($request->type) && isset(self::TYPES[$request->type]) ? $request->type : 'all';
        $search = is_string($request->q) ? trim($request->q) : '';

        $comments = Comment::with(['user', 'movie', 'series'])
            ->when($type === 'movies', fn ($query) => $query->whereNotNull('movie_id'))
            ->when($type === 'series', fn ($query) => $query->whereNotNull('series_id'))
            ->when($search !== '', function ($query) use ($search) {
                // The inner where() puts the OR conditions in brackets, so the type filter still applies.
                $query->where(function ($query) use ($search) {
                    $query->where('body', 'LIKE', "%{$search}%")
                        ->orWhereRelation('user', 'name', 'LIKE', "%{$search}%")
                        ->orWhereRelation('user', 'email', 'LIKE', "%{$search}%")
                        ->orWhereRelation('movie', 'title', 'LIKE', "%{$search}%")
                        ->orWhereRelation('series', 'title', 'LIKE', "%{$search}%");
                });
            })
            ->latest()->orderByDesc('id')
            ->paginate(20)->withQueryString();

        // The last comment of the last page was deleted: show the page before it.
        if ($comments->isEmpty() && $comments->currentPage() > 1) {
            return redirect($comments->url($comments->lastPage()))->with('success', session('success'));
        }

        // The dropdown needs each option as an id and a name.
        $types = collect(self::TYPES)->map(fn ($name, $id) => ['id' => $id, 'name' => $name]);

        return view('admin.comments.index', compact('comments', 'type', 'types', 'search'));
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return back()->with('success', 'Comment deleted successfully');
    }
}
