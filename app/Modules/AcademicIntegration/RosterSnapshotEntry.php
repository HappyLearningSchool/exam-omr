<?php

namespace App\Modules\AcademicIntegration;

use Illuminate\Database\Eloquent\Model;

final class RosterSnapshotEntry extends Model
{
    public $timestamps = false;

    protected $fillable = ['student_id', 'enrollment_id', 'enrollment_no', 'enrollment_status', 'source_data'];

    protected function casts(): array
    {
        return ['source_data' => 'array'];
    }
}
