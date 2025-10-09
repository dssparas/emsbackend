<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $table = 'expense';

    protected $primaryKey = 'expense_id';

    public $timestamps = true;

    protected $fillable = [
        'head_user_id',
        'member_user_id',
        'category_id',
        'custom_category_id',
        'category_type',
        'amount',
        'description',
        'expense_date',
        'payment_method',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function headUser(): BelongsTo
    {
        return $this->belongsTo(ExpenseUser::class, 'head_user_id', 'user_id');
    }

    public function memberUser(): BelongsTo
    {
        return $this->belongsTo(ExpenseUser::class, 'member_user_id', 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id', 'category_id');
    }

    public function customCategory(): BelongsTo
    {
        return $this->belongsTo(CustomCategory::class, 'custom_category_id', 'custom_category_id');
    }

    public function getCategoryNameAttribute()
    {
        if ($this->category_type === 'custom' && $this->customCategory) {
            return $this->customCategory->category_name;
        } elseif ($this->category) {
            return $this->category->category_name;
        }

        return null;
    }
}
