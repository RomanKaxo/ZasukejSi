<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileReport extends Model
{
    protected $fillable = [
        'profile_id',
        'reporter_id',
        'email',
        'message',
        'screenshot_path',
    ];

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /** Present submitted reports through the existing member case cards. */
    public function getReasonAttribute(): string
    {
        return $this->message;
    }

    public function getAllegationsAttribute(): array
    {
        return [];
    }
}
