<?php

namespace Workbench\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Workbench\App\Models\Post;
use Workbench\App\Models\PostImage;

/**
 * @extends Factory<PostImage>
 */
class PostImageFactory extends Factory
{
    protected $model = PostImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => 'images/'.Str::uuid().'.jpg',
        ];
    }

    /**
     * Attach the image to a post the way the host's form stores it.
     */
    public function forPost(Post $post): static
    {
        return $this->state([
            'post_type' => Post::class,
            'post_id' => $post->getKey(),
        ]);
    }
}
