<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyUser extends Model
{
    protected $table = 'family_user';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'head_user_id',
        'member_user_id',
    ];

    public function headUser(): BelongsTo
    {
        return $this->belongsTo(ExpenseUser::class, 'head_user_id', 'user_id');
    }

    public function memberUser(): BelongsTo
    {
        return $this->belongsTo(ExpenseUser::class, 'member_user_id', 'user_id');
    }
}
