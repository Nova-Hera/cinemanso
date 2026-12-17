<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FrontendSwitch extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'seconds_on_from' => 'integer',
        ];
    }
}
