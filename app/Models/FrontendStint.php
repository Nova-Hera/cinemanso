<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FrontendStint extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_mobile'      => 'boolean',
            'started_at'     => 'datetime',
            'last_seen_at'   => 'datetime',
            'active_seconds' => 'integer',
            'page_views'     => 'integer',
        ];
    }
}
