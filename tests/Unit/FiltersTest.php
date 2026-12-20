<?php

namespace Tests\Unit;

use Bubmap\ActivityAudit\Models\Activity;
use Bubmap\ActivityAudit\QueryBuilder\Filters\KeywordFilter;
use Bubmap\ActivityAudit\QueryBuilder\Filters\SubjectTypeFilter;
use Illuminate\Support\Collection;
use Tests\TestCase;
use Workbench\App\Models\Account;
use Workbench\App\Models\Post;
use Workbench\App\Models\PostImage;

class FiltersTest extends TestCase
{
    public function test_the_keyword_filter_matches_description_record_key_and_log_name(): void
    {
        $this->keywordRows();

        // LIKE is case-insensitive, so both spellings are matched.
        $this->assertSame(['Post #412 renamed', 'Renamed, archived'], $this->keyword('renamed')->pluck('description')->all());
        $this->assertSame(['Post #412 renamed'], $this->keyword('412')->pluck('description')->all());
        $this->assertSame(['File replaced'], $this->keyword('20')->pluck('description')->all());
        $this->assertSame(['File replaced'], $this->keyword('media')->pluck('description')->all());
    }

    public function test_the_keyword_filter_ignores_an_empty_keyword(): void
    {
        $this->keywordRows();

        $this->assertCount(4, $this->keyword(''));
        $this->assertCount(4, $this->keyword('   '));
    }

    public function test_the_keyword_filter_joins_a_comma_split_value_back_together(): void
    {
        $this->keywordRows();

        // The query builder splits the request value on commas, so a keyword
        // holding one arrives as an array.
        $this->assertSame(
            ['Renamed, archived'],
            $this->keyword(['Renamed', ' archived'])->pluck('description')->all(),
        );

        $this->assertCount(
            2,
            $this->keyword(['renamed', ['ignored']]),
        );
    }

    public function test_the_subject_type_filter_maps_aliases_back_to_classes(): void
    {
        $this->subjectTypeRows();

        $this->assertSame([Post::class], $this->subjectType('post')->pluck('subject_type')->all());
        $this->assertSame(
            [Post::class, PostImage::class],
            $this->subjectType(['post', 'post_image'])->pluck('subject_type')->all(),
        );
        $this->assertSame(
            [Post::class, PostImage::class],
            $this->subjectType('post,post_image')->pluck('subject_type')->all(),
        );
        $this->assertSame([Post::class], $this->subjectType(['post', 'ghost'])->pluck('subject_type')->all());
    }

    public function test_an_unknown_alias_narrows_the_query_to_nothing(): void
    {
        $this->subjectTypeRows();

        $this->assertCount(0, $this->subjectType('ghost'));
    }

    private function keyword(mixed $value): Collection
    {
        $query = Activity::query();

        (new KeywordFilter)($query, $value, 'keyword');

        return $query->orderBy('id')->get();
    }

    private function subjectType(mixed $value): Collection
    {
        $query = Activity::query();

        (new SubjectTypeFilter(app(\Bubmap\ActivityAudit\AuditSubjectRegistry::class)))($query, $value, 'subject_type');

        return $query->orderBy('id')->get();
    }

    private function keywordRows(): void
    {
        $this->row(['log_name' => 'post', 'description' => 'Post #412 renamed', 'subject_type' => Post::class, 'subject_id' => 412]);
        $this->row(['log_name' => 'media', 'description' => 'File replaced', 'subject_type' => PostImage::class, 'subject_id' => 20]);
        $this->row(['log_name' => 'default', 'description' => 'Nightly maintenance', 'subject_type' => null, 'subject_id' => null]);
        $this->row(['log_name' => 'post', 'description' => 'Renamed, archived', 'subject_type' => Post::class, 'subject_id' => 9]);
    }

    private function subjectTypeRows(): void
    {
        $this->row(['subject_type' => Post::class, 'subject_id' => 1]);
        $this->row(['subject_type' => PostImage::class, 'subject_id' => 2]);
        $this->row(['subject_type' => Account::class, 'subject_id' => 3]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function row(array $attributes): Activity
    {
        return Activity::create(array_merge([
            'log_name' => 'post',
            'description' => 'Post #1 updated',
            'event' => 'updated',
            'subject_type' => Post::class,
            'subject_id' => 1,
        ], $attributes));
    }
}
