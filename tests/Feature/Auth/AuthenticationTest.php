<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticated();
});

test('public registration is available', function () {
    $response = $this->get('/register');

    $response->assertOk()->assertSee('Create an account');
});

test('users can register and receive an email verification notification', function () {
    Notification::fake();

    $response = $this->post(route('register.store'), [
        'name' => 'New Student',
        'email' => 'Student@Example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'student@example.com')->firstOrFail();
    $response->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

test('registration validates input and case insensitive email uniqueness', function () {
    User::factory()->create(['email' => 'student@example.com']);

    $this->post(route('register.store'), [
        'name' => '',
        'email' => 'STUDENT@example.com',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertInvalid(['name', 'email', 'password']);

    $this->assertGuest();
});

test('closing registration blocks the form and direct submissions without affecting login', function () {
    $owner = User::factory()->create();
    config(['app.portfolio_owner_id' => $owner->id]);
    $this->actingAs($owner)->patch(route('dashboard.registration'), ['registration_open' => '0'])->assertRedirect();
    $this->post(route('logout'));

    $this->get(route('register'))->assertOk()->assertSee('Registration is currently closed')->assertDontSee('name="password"', false);
    $this->post(route('register.store'), [
        'name' => 'New Student', 'email' => 'new@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ])->assertForbidden();
    expect(User::where('email', 'new@example.com')->exists())->toBeFalse();
    $this->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])->assertRedirect();
    $this->patch(route('dashboard.registration'), ['registration_open' => '1'])->assertRedirect();
    $this->post(route('logout'));
    $this->get(route('register'))->assertOk()->assertSee('name="password"', false);
    $this->post(route('register.store'), [
        'name' => 'New Student', 'email' => 'new@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();
    expect(User::where('email', 'new@example.com')->exists())->toBeTrue();
});

test('registration submissions are rate limited by ip', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('register.store'), ['email' => "student{$attempt}@example.com"])->assertInvalid();
    }

    $this->post(route('register.store'), ['email' => 'another@example.com'])->assertTooManyRequests();
});

test('authenticated users can open the landing page and see their profile link', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('home'));

    $response
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee(route('dashboard'));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});
