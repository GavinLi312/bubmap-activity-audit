<?php

namespace Workbench\App\Models;

use Bubmap\ActivityAudit\Concerns\AuditsParentRecord;
use Bubmap\ActivityAudit\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A child record edited inside its post's page.
 *
 * Rows are written against the parent post, so the post's timeline carries
 * them. The owner is looked up through the row's own columns first and falls
 * back to the relation when the columns are not filled.
 */
class PostImage extends Model
{
    use AuditsParentRecord;
    use HasAuditLog;

    /** @use HasFactory<\Workbench\Database\Factories\PostImageFactory> */
    use HasFactory;

    protected $fillable = ['post_type', 'post_id', 'path'];

    public function auditParent(): ?Model
    {
        return $this->auditParentOf('post_type', 'post_id') ?? $this->post;
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
