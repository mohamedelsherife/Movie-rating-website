<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTitle;
use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    use BelongsToTitle;

    protected $table = 'ratings';

    protected $fillable = [
        'user_id',
        'score',
    ];

    protected $casts = [
        'score' => 'integer',
    ];
}
