<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AppointmentSupportCaseNote extends Model
{
    protected $fillable = [
        'appointment_support_case_id',
        'author_user_id',
        'visibility',
        'body',
    ];

    public function supportCase(): BelongsTo
    {
        return $this->belongsTo(AppointmentSupportCase::class, 'appointment_support_case_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
