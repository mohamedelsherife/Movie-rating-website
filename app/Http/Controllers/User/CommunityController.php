<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;

class CommunityController extends Controller
{
    /** Everyone who rated or reviewed something, most active first. Ranks come from the query, nothing is stored. */
    public function index()
    {
        return view('user.community.index', ['users' => User::ranked()->paginate(20)]);
    }

    /** Public profile. Only for ranked users, and without private details such as the email or favorites. */
    public function show(int $id)
    {
        $user = User::ranked()->findOrFail($id);

        return view('user.community.show', ['user' => $user] + $user->activityPages());
    }
}
