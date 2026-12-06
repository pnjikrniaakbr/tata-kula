<?php

declare(strict_types=1);

use App\Models\User;

test('registration screen is not available', function () {
    $this->get('/register')->assertNotFound();
});

test('public registration endpoint is not available', function () {
    $this->post('/register', [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertStatus(404);

    expect(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
    $this->assertGuest();
});

test('login screen does not link to registration', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('/register');
});
