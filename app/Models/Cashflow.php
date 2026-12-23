<?php

namespace App\Models;

use Database\Factories\CashflowFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Cashflow extends Model
{
    /** @use HasFactory<CashflowFactory> */
    use HasFactory;

    public const TYPE_INCOME = 'income';

    public const TYPE_EXPENSE = 'expense';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'category',
        'amount',
        'notes',
        'logged_at',
    ];

    protected static function booted(): void
    {
        $flush = static function (): void {
            Cache::store('array')->forget('rois_budget_usage_cache');
        };

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'logged_at' => 'datetime',
        ];
    }
}
