<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $favorites = $request->user()->favorites()
            ->with(['movie' => fn ($query) => $query->forCards(), 'series' => fn ($query) => $query->forCards()])
            ->latest()->orderByDesc('id')
            ->paginate(20);

        return view('user.favorites', compact('favorites'));
    }

    public function store(Request $request, string $type, Movie|Series $title)
    {
        // firstOrCreate: adding the same title twice never creates a duplicate.
        $title->favorites()->firstOrCreate(['user_id' => $request->user()->id]);

        return back()->with('success', "“{$title->title}” was added to your favorites.");
    }

    public function destroy(Request $request, string $type, Movie|Series $title)
    {
        $title->favorites()->where('user_id', $request->user()->id)->delete();

        return back()->with('success', "“{$title->title}” was removed from your favorites.");
    }
}
