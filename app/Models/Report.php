<?php

namespace App\Models;

use App\Support\Grc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $fillable = ['code', 'title', 'description', 'category', 'priority', 'status', 'reporter_id', 'assigned_to', 'incident_date', 'location', 'due_date', 'policy_document_id', 'resolution', 'resolved_at', 'closed_at', 'version'];

    protected function casts(): array
    {
        return ['incident_date' => 'date', 'due_date' => 'date', 'resolved_at' => 'datetime', 'closed_at' => 'datetime', 'version' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function policyDocument(): BelongsTo
    {
        return $this->belongsTo(PolicyDocument::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ReportComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ReportActivity::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isGrc() ? $query : $query->where('reporter_id', $user->id);
    }

    public function getIsClosedAttribute(): bool
    {
        return $this->status === 'closed';
    }

    public function getIsDoneAttribute(): bool
    {
        return in_array($this->status, ['resolved', 'closed'], true);
    }

    public function getIsOverdueAttribute(): bool
    {
        return ! $this->is_done && $this->due_date && $this->due_date->isBefore(today());
    }

    public function getStatusLabelAttribute(): string
    {
        return Grc::STATUSES[$this->status] ?? $this->status;
    }

    public function getPriorityLabelAttribute(): string
    {
        return Grc::PRIORITIES[$this->priority] ?? $this->priority;
    }
}
