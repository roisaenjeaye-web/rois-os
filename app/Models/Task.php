<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const SOURCE_KULIAH = 'kuliah';

    public const SOURCE_PRIBADI = 'pribadi';

    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'external_uid',
        'title',
        'source',
        'deadline',
        'status',
        'link',
        'reminded_level',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'reminded_level' => 'integer',
        ];
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeDone(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DONE);
    }
}
