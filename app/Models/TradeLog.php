<?php

namespace App\Models;

use Database\Factories\TradeLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TradeLog extends Model
{
    /** @use HasFactory<TradeLogFactory> */
    use HasFactory;

    public const RESULT_WIN = 'win';

    public const RESULT_LOSS = 'loss';

    public const RESULT_BE = 'be';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pair',
        'result',
        'pnl_amount',
        'notes',
        'traded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pnl_amount' => 'decimal:2',
            'traded_at' => 'datetime',
        ];
    }
}
