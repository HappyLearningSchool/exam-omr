<?php

namespace App\Modules\Exams;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DraftItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['position', 'content'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'content' => 'array'];
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(ExamDraft::class);
    }

    public function form(): array
    {
        $data = $this->content;
        if (isset($data['settings'])) {
            $data['settings'] = (object) $data['settings'];
        }

        return ['id' => $this->id] + $data;
    }
}
