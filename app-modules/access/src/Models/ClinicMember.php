<?php

declare(strict_types=1);

namespace Modules\Access\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Access\Models\Concerns\BelongsToClinic;

class ClinicMember extends Model
{
    use BelongsToClinic;

    protected $table = 'clinic_user';

    protected $fillable = [
        'user_id',
        'status',
        'joined_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'clinic_id' => 'integer',
            'user_id' => 'integer',
            'joined_at' => 'datetime',
        ];
    }
}
