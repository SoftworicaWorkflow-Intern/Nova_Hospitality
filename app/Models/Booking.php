<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'reference',
        'room_name',
        'name',
        'email',
        'phone',
        'check_in',
        'check_out',
        'guests',
        'total_price',
        'payment_method',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'guests' => 'integer',
            'total_price' => 'integer',
        ];
    }
}
