<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Support\Facades\URL;
use Carbon\Carbon;

class ExpenseUser extends Authenticatable implements JWTSubject, MustVerifyEmail
{
    use Notifiable;

    protected $table = 'expense_user';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'user_name',
        'email',
        'mobile',
        'password',
        'role_id',
        'is_solo_user',
        'converted_to_family_at',
    ];

    protected $hidden = [
        'password',
        // remember_token removed since we're using JWT refresh tokens
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'converted_to_family_at' => 'datetime',
        'is_solo_user' => 'boolean',
    ];

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     */
    public function getJWTCustomClaims()
    {
        return [
            'user_name' => $this->user_name,
            'email' => $this->email,
            'role_id' => $this->role_id,
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function headFamily(): HasOne
    {
        return $this->hasOne(FamilyUser::class, 'head_user_id', 'user_id');
    }

    public function memberFamily(): HasOne
    {
        return $this->hasOne(FamilyUser::class, 'member_user_id', 'user_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'member_user_id', 'user_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id', 'user_id');
    }

    public function isSoloUser(): bool
    {
        return $this->role->role_name === 'Solo User' && 
               $this->is_solo_user === true &&
               !$this->memberFamily;
    }

    public function isFamilyHead(): bool
    {
        return $this->role->role_name === 'Family Head' && 
               $this->converted_to_family_at !== null;
    }

    public function canConvertToFamily(): bool
    {
        return $this->isSoloUser() && 
               !$this->memberFamily && 
               $this->hasVerifiedEmail();
    }

    public function wasConvertedFromSolo(): bool
    {
        return $this->converted_to_family_at !== null;
    }

    public function getUserStatus()
    {
        return [
            'can_convert_to_family' => $this->canConvertToFamily(),
            'is_solo_user' => $this->isSoloUser(),
            'is_family_head' => $this->isFamilyHead(),
            'was_converted_from_solo' => $this->wasConvertedFromSolo(),
            'email_verified' => $this->hasVerifiedEmail(),
        ];
    }

    protected function verificationUrl($notifiable)
    {
        // Create backend signed URL
        $backendUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        // Extract the query parameters from the backend URL
        preg_match('/verify\/(\d+)\/([a-f0-9]+)/', $backendUrl, $matches);
        $id = $matches[1];
        $hash = $matches[2];
        // Build frontend URL with all parameters preserved
        return config('app.frontend_url') . "/verify-email/{$id}/{$hash}?redirect=" . urlencode($backendUrl);
    }

    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject('Verify Email Address')
            ->line('Please click the button below to verify your email address.')
            ->action('Verify Email Address', $verificationUrl)
            ->line('If you did not create an account, no further action is required.')
            ->line('Thank you for using our application!');
    }
}
