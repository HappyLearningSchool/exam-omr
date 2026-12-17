<?php

namespace App\Modules\Exams;

use App\Models\User;
use App\Modules\InstitutionalAccess\Institution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ExamDraft extends Model
{
    protected $fillable = ['course', 'subject', 'instructions', 'date', 'duration'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'duration' => 'float'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DraftItem::class, 'draft_id')->orderBy('position');
    }

    public function summary(): array
    {
        return [
            'id' => $this->id,
            'course' => $this->course,
            'subject' => $this->subject,
            'updatedAt' => $this->updated_at->toISOString(),
        ];
    }

    public function form(): array
    {
        return [
            'id' => $this->id,
            'course' => $this->course,
            'subject' => $this->subject,
            'instructions' => $this->instructions,
            'date' => $this->date?->toDateString(),
            'duration' => $this->duration,
            'items' => $this->items->map(fn (DraftItem $item) => $item->form())->all(),
        ];
    }
}
