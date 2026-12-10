<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use App\Enums\TimelineEntryType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ComplaintComment extends Model
{
    protected $fillable = ['complaint_id', 'user_id', 'type', 'body', 'from_status', 'to_status'];

    protected function casts(): array
    {
        return [
            'type' => TimelineEntryType::class,
            'from_status' => ComplaintStatus::class,
            'to_status' => ComplaintStatus::class,
        ];
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class, 'comment_id');
    }

    public function isComment(): bool
    {
        return $this->type === TimelineEntryType::Comment;
    }

    /**
     * Split the stored body into a translated system line and the free-text note.
     * System bodies look like "timeline.<key>|<value>\n<optional note>".
     *
     * @return array{system: ?string, note: ?string}
     */
    public function present(): array
    {
        $body = (string) $this->body;

        if (! str_starts_with($body, 'timeline.')) {
            return ['system' => null, 'note' => $body !== '' ? $body : null];
        }

        [$first, $note] = array_pad(explode("\n", $body, 2), 2, null);
        [$key, $value] = array_pad(explode('|', $first, 2), 2, '');

        return [
            'system' => __('app.'.$key, ['value' => $value]),
            'note' => filled($note) ? trim($note) : null,
        ];
    }
}
