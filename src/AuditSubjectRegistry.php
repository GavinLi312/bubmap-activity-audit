<?php

namespace Bubmap\ActivityAudit;

use Illuminate\Database\Eloquent\Model;

/**
 * The auditable models, read once from config.
 *
 * Everything the trail needs to know about a model it has never heard of lives
 * here: its alias, its label and how to reach it.
 */
final class AuditSubjectRegistry
{
    /**
     * @var array<string, AuditSubject>|null
     */
    private ?array $subjects = null;

    /**
     * @return array<string, AuditSubject>
     */
    public function all(): array
    {
        return $this->subjects ??= collect(config('audit.subjects', []))
            ->map(fn (array $definition, string $alias): AuditSubject => new AuditSubject(
                alias: $alias,
                modelClass: $definition['model'],
                labelKey: $definition['label'],
                editRoute: $definition['edit_route'] ?? null,
            ))
            ->all();
    }

    public function find(string $alias): ?AuditSubject
    {
        return $this->all()[$alias] ?? null;
    }

    /**
     * The definition a stored `subject_type` belongs to.
     *
     * A row written under a class that is no longer audited resolves to null,
     * and the row still reads by its class name.
     */
    public function forSubjectType(string $subjectType): ?AuditSubject
    {
        foreach ($this->all() as $subject) {
            if ($subject->modelClass === $subjectType) {
                return $subject;
            }
        }

        return null;
    }

    public function aliasFor(Model|string $subject): ?string
    {
        $class = $subject instanceof Model ? $subject::class : $subject;

        foreach ($this->all() as $definition) {
            if ($definition->modelClass === $class) {
                return $definition->alias;
            }
        }

        return null;
    }

    /**
     * The alias a facet posts, mapped back to the class the column stores.
     *
     * An unknown alias maps to null, so a forged value narrows the list to
     * nothing instead of widening it to everything.
     */
    public function classFor(string $alias): ?string
    {
        return $this->find($alias)?->modelClass;
    }

    /**
     * Drop the memoized definitions.
     *
     * Tests and long-running workers change config between requests; the
     * registry must not keep answering from the config it first saw.
     */
    public function refresh(): void
    {
        $this->subjects = null;
    }
}
