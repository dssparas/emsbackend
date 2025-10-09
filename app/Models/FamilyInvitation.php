<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FamilyInvitation extends Model
{
    use HasFactory;

    protected $table = 'family_invitations';

    protected $primaryKey = 'id';

    protected $fillable = [
        'head_user_id',
        'email',
        'user_name',
        'token',
        'expires_at',
        'accepted_at',
        'accepted_user_id',
        'invited_role_id',
        'relation',
        'mobile',
        'monthly_budget_limit',
        'profile_picture',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'monthly_budget_limit' => 'decimal:2',
    ];

    /**
     * Relationships
     */

    // Head user who sent the invitation
    public function headUser()
    {
        return $this->belongsTo(ExpenseUser::class, 'head_user_id', 'user_id');
    }

    // User who accepted the invitation
    public function acceptedUser()
    {
        return $this->belongsTo(ExpenseUser::class, 'accepted_user_id', 'user_id');
    }

    // Role assigned to invited member
    public function invitedRole()
    {
        return $this->belongsTo(Role::class, 'invited_role_id', 'role_id');
    }

    /**
     * Optional: Accessor for profile picture full URL
     */
    public function getProfilePictureUrlAttribute()
    {
        return $this->profile_picture
            ? url('storage/'.$this->profile_picture)
            : null;
    }
}
