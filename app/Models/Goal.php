<?php

namespace App\Models;

use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory;

    public const CATEGORY_FINANCE = 'finance';

    public const CATEGORY_KNOWLEDGE = 'knowledge';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'title',
        'target_value',
        'current_value',
        'unit',
        'target_date',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_value' => 'integer',
            'current_value' => 'integer',
            'target_date' => 'date',
        ];
    }

    public function progressPercentage(): float
    {
        if ($this->target_value <= 0) {
            return 0.0;
        }

        return min(100.0, round(($this->current_value / $this->target_value) * 100, 1));
    }

    public function remainingValue(): int
    {
        return max(0, $this->target_value - $this->current_value);
    }

    public function formatValue(int $value): string
    {
        if (mb_strtolower(trim($this->unit)) === 'rp') {
            return 'Rp '.number_format($value, 0, ',', '.');
        }

        return number_format($value, 0, ',', '.').' '.$this->unit;
    }

    public function addProgress(int $delta): self
    {
        $this->current_value = max(0, $this->current_value + $delta);
        if ($this->current_value >= $this->target_value && $this->target_value > 0) {
            $this->status = self::STATUS_COMPLETED;
        }
        $this->save();

        return $this;
    }

    public function renderBar(int $width = 10): string
    {
        $filled = (int) round(($this->progressPercentage() / 100) * $width);
        $filled = max(0, min($width, $filled));

        return str_repeat('█', $filled).str_repeat('░', $width - $filled);
    }

    /**
     * @param  Builder<Goal>  $query
     * @return Builder<Goal>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}
