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

    public const SOURCE_JANJI = 'janji';

    public const SOURCE_URGENT = 'urgent';

    /**
     * @var array<string, string>
     */
    public const SOURCES = [
        self::SOURCE_KULIAH => 'Kuliah',
        self::SOURCE_PRIBADI => 'Pribadi',
        self::SOURCE_JANJI => 'Janji',
        self::SOURCE_URGENT => 'Urgent',
    ];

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
        'reminded_stage',
        'last_reminded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'reminded_level' => 'integer',
            'last_reminded_at' => 'datetime',
        ];
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? ucfirst((string) $this->source);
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
