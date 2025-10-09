<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomCategory extends Model
{
    protected $table = 'custom_categories';

    protected $primaryKey = 'custom_category_id';

    public $timestamps = true;

    protected $fillable = [
        'category_name',
        'user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(ExpenseUser::class, 'user_id', 'user_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'custom_category_id', 'custom_category_id');
    }

    // Scope for current user's categories
    public function scopeForCurrentUser($query)
    {
        return $query->where('user_id', auth()->id());
    }
}