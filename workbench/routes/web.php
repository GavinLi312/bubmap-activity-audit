<?php

use Illuminate\Support\Facades\Route;

/*
 * A host page a trail row links to. The suite only generates URLs for it, so
 * the page itself is a stub.
 */
Route::get('/admin/posts/{post}/edit', fn (string $post): string => 'Edit post '.$post)
    ->name('admin.posts.edit');
