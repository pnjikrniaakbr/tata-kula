<?php

declare(strict_types=1);
use App\Models\User;

test('root url redirects guests to login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('root url redirects authenticated users to their home route', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});
