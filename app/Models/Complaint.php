<?php

namespace App\Models;

use App\Enums\AttachmentKind;
use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tracking_id', 'user_id', 'category_id', 'location_id', 'house_no', 'title',
        'description', 'priority', 'status', 'assigned_to', 'assigned_by', 'assigned_at',
        'started_at', 'resolved_at', 'closed_at', 'resolution_remarks',
        'parent_complaint_id', 'is_duplicate', 'reopened_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => ComplaintStatus::class,
            'priority' => ComplaintPriority::class,
            'is_duplicate' => 'boolean',
            'assigned_at' => 'datetime',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'reopened_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'tracking_id';
    }

    /* ------------------------------------------------------------- Relations */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'parent_complaint_id');
    }

    public function duplicates(): HasMany
    {
        return $this->hasMany(Complaint::class, 'parent_complaint_id');
    }

    public function timeline(): HasMany
    {
        return $this->hasMany(ComplaintComment::class)->orderBy('created_at')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ComplaintComment::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class);
    }

    public function evidence(): HasMany
    {
        return $this->attachments()->where('kind', AttachmentKind::Evidence->value);
    }

    public function completionProofs(): HasMany
    {
        return $this->attachments()->where('kind', AttachmentKind::CompletionProof->value);
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class);
    }

    /* ---------------------------------------------------------------- Scopes */

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ComplaintStatus::activeValues());
    }

    /**
     * Apply the shared search filters (tracking ID, status, category, block, priority,
     * duplicate flag, assignee and date range) from a request query array.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $q, $term) {
                $q->where(function (Builder $q) use ($term) {
                    $q->where('tracking_id', 'like', '%'.trim($term).'%')
                        ->orWhere('title', 'like', '%'.trim($term).'%');
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($filters['category'] ?? null, fn (Builder $q, $v) => $q->where('category_id', $v))
            ->when($filters['location'] ?? null, fn (Builder $q, $v) => $q->where('location_id', $v))
            ->when($filters['priority'] ?? null, fn (Builder $q, $v) => $q->where('priority', $v))
            ->when($filters['assignee'] ?? null, fn (Builder $q, $v) => $v === 'none' ? $q->whereNull('assigned_to') : $q->where('assigned_to', $v))
            ->when(($filters['duplicate'] ?? '') !== '', function (Builder $q) use ($filters) {
                $q->where('is_duplicate', $filters['duplicate'] === '1');
            })
            ->when($filters['from'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn (Builder $q, $v) => $q->whereDate('created_at', '<=', $v));
    }

    /* --------------------------------------------------------------- Helpers */

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function rootComplaint(): Complaint
    {
        return $this->parent ?? $this;
    }

    public function unitLabel(): string
    {
        return trim(($this->location?->name ?? '—').' · '.($this->house_no ?? ''), ' ·');
    }

    public function resolutionHours(): ?float
    {
        if (! $this->resolved_at) {
            return null;
        }

        return round($this->created_at->diffInMinutes($this->resolved_at) / 60, 1);
    }
}
