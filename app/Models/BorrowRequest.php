<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BorrowRequest extends Model
{
    protected $fillable = [
        'reader_name',
        'book_title',
        'request_date',
        'status',
        'note',
    ];

    protected $casts = [
        'request_date' => 'date',
    ];
}
