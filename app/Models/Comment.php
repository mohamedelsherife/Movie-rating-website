<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTitle;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use BelongsToTitle;

    protected $table = 'comments';

    protected $fillable = [
        'user_id',
        'body',
    ];
}
