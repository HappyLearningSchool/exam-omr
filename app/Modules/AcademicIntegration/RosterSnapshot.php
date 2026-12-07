<?php

namespace App\Modules\AcademicIntegration;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class RosterSnapshot extends Model
{
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'teacher_link_id', 'course_offering_id', 'teacher_assignment_id',
        'operation_key', 'roster_generated_at', 'assignment_context', 'offering_context',
    ];

    protected function casts(): array
    {
        return ['assignment_context' => 'array', 'offering_context' => 'array', 'roster_generated_at' => 'immutable_datetime'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(RosterSnapshotEntry::class);
    }
}
