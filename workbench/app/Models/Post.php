<?php

namespace Workbench\App\Models;

use Bubmap\ActivityAudit\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The curated record every trail in the suite hangs off.
 */
class Post extends Model
{
    use HasAuditLog;

    /** @use HasFactory<\Workbench\Database\Factories\PostFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = ['title', 'body', 'status'];

    /**
     * @return HasMany<PostImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class);
    }
}
