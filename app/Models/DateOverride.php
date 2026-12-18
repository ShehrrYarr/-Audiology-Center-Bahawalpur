<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DateOverride extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date', 'is_closed' => 'boolean', 'max_bookings' => 'integer'];
    }
}
