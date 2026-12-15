<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTitle;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    use BelongsToTitle;

    protected $table = 'favorites';

    protected $fillable = [
        'user_id',
    ];
}
