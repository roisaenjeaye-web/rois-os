<?php

namespace App\Models;

use Database\Factories\BudgetSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BudgetSetting extends Model
{
    /** @use HasFactory<BudgetSettingFactory> */
    use HasFactory;

    public const DEFAULT_DAILY_LIMIT = 50000;

    public const DEFAULT_WEEKLY_LIMIT = 350000;

    public const DEFAULT_MONTHLY_LIMIT = 1500000;

    public const DEFAULT_BIG_EXPENSE_THRESHOLD = 100000;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'daily_limit',
        'weekly_limit',
        'monthly_limit',
        'big_expense_threshold',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'daily_limit' => 'integer',
            'weekly_limit' => 'integer',
            'monthly_limit' => 'integer',
            'big_expense_threshold' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $flush = static function (): void {
            Cache::store('array')->forget('rois_budget_setting');
            Cache::store('array')->forget('rois_budget_usage_cache');
        };

        static::saved($flush);
        static::deleted($flush);
    }

    public static function current(): self
    {
        return Cache::store('array')->remember('rois_budget_setting', 60, static function (): self {
            $existing = self::query()->first();
            if ($existing !== null) {
                return $existing;
            }

            return self::query()->create([
                'daily_limit' => self::DEFAULT_DAILY_LIMIT,
                'weekly_limit' => self::DEFAULT_WEEKLY_LIMIT,
                'monthly_limit' => self::DEFAULT_MONTHLY_LIMIT,
                'big_expense_threshold' => self::DEFAULT_BIG_EXPENSE_THRESHOLD,
            ]);
        });
    }
}
