<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    /** One rating per user and title: rating again replaces the previous score. */
    public function update(Request $request, string $type, Movie|Series $title)
    {
        $data = $request->validate(
            ['score' => 'required|integer|between:1,10'],
            ['score.required' => 'Choose a score from 1 to 10 first.'],
        );

        $title->ratings()->updateOrCreate(['user_id' => $request->user()->id], $data);

        return redirect($title->url())
            ->with('success', "You rated “{$title->title}” {$data['score']}/10.");
    }
}
