<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One entry on the Uses page: a piece of hardware, software or desk kit. */
class UsesItem extends Model
{
    protected $fillable = ['category', 'name', 'description', 'url', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }
}
