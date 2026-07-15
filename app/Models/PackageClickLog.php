<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PackageClickLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'consultation_package_id',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return BelongsTo<ConsultationPackage, $this>
     */
    public function consultationPackage(): BelongsTo
    {
        return $this->belongsTo(ConsultationPackage::class);
    }
}
