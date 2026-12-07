<?php

namespace App\Modules\InstitutionalAccess;

use Illuminate\Database\Eloquent\Model;

final class TeacherLink extends Model
{
    protected $fillable = ['institution_id', 'user_id', 'external_teacher_id', 'verified_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['verified_at' => 'immutable_datetime', 'revoked_at' => 'immutable_datetime'];
    }
}
