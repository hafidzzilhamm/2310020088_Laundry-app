<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserBranch extends Model
{
    use HasFactory;

    protected $fillable = [
        'is_default',
    ];

    protected $table = 'user_branch';

    protected $primaryKey = null; // Composite primary key

    public $incrementing = false;

    public $timestamps = true;

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }
}
