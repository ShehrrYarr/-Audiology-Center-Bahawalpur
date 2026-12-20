<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'phone', 'message', 'locale', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /** Phone in international digits for WhatsApp/tel links, e.g. 923001234567. */
    public function phoneDigits(): string
    {
        $digits = preg_replace('/\D+/', '', $this->phone);

        return str_starts_with($digits, '0') ? '92'.substr($digits, 1) : $digits;
    }
}
