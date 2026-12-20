<?php

namespace Workbench\App\Models;

use Bubmap\ActivityAudit\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A curated record that is not in the subject registry.
 *
 * It carries credentials, so the suite uses it to prove the trait drops them
 * and falls back to a class-derived log name when no alias is configured.
 */
class Account extends Model
{
    use HasAuditLog;

    /** @use HasFactory<\Workbench\Database\Factories\AccountFactory> */
    use HasFactory;

    protected $fillable = ['name', 'password', 'remember_token'];

    protected $hidden = ['password', 'remember_token'];

    /**
     * A host model with a boot hook of its own keeps logging, because the
     * package boots through the trait's own boot method.
     */
    protected static function booted(): void
    {
        static::creating(function (Account $account): void {
            $account->name = trim((string) $account->name);
        });
    }
}
