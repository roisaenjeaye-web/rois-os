<?php

namespace App\Models;

use Database\Factories\KingdomEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KingdomEvent extends Model
{
    /** @use HasFactory<KingdomEventFactory> */
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_DONE = 'done';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'external_ref',
        'event_type',
        'title',
        'amount',
        'status',
        'payload_url',
        'notes',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }
}
