<?php

namespace App\Models;

use Database\Factories\LifestyleLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LifestyleLog extends Model
{
    /** @use HasFactory<LifestyleLogFactory> */
    use HasFactory;

    public const CATEGORY_WORKOUT = 'workout';

    public const CATEGORY_GAMING = 'gaming';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'activity',
        'duration_minutes',
        'notes',
        'logged_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'logged_at' => 'datetime',
        ];
    }
}
