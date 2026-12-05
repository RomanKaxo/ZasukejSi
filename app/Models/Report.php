<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    public const ALLEGATION_CATEGORIES = [
        'theft',
        'photo_mismatch',
        'fraud',
        'threats',
        'fake_profile',
        'inappropriate_behavior',
    ];

    protected $fillable = [
        'profile_id',
        'reporter_id',
        'reason',
        'allegations',
        'blocked_at',
    ];

    protected function casts(): array
    {
        return [
            'allegations' => 'array',
            'blocked_at' => 'datetime',
        ];
    }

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
}
