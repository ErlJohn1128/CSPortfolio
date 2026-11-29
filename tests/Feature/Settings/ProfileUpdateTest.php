<?php

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get('/settings/profile')->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->patch(route('profile.update'), ['name' => 'Test User', 'email' => 'test@example.com']);

    $response->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $this->patch(route('profile.update'), ['name' => 'Test User', 'email' => 'Test@Example.com'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toEqual('test@example.com');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'Test@Example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->create());

    $this->patch(route('profile.update'), ['name' => 'Test User', 'email' => 'Taken@Example.com'])
        ->assertInvalid(['email']);
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->patch(route('profile.update'), ['name' => 'Test User', 'email' => $user->email]);

    $response->assertSessionHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->delete(route('profile.destroy'), ['password' => 'password']);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('deleting an account removes its existing project images', function () {
    config(['filesystems.profile_storage' => 'local']);
    Storage::fake('public');
    $user = User::factory()->create();
    $project = Project::factory()->for($user)->create();
    foreach ($project->preview_images as $path) {
        Storage::disk('public')->put($path, 'image');
    }

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertModelMissing($project);
    foreach ($project->preview_images as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->delete(route('profile.destroy'), ['password' => 'wrong-password']);

    $response->assertSessionHasErrorsIn('deleteAccount', ['password']);

    expect($user->fresh())->not->toBeNull();
});

test('profile updates and account deletion require authentication', function () {
    $this->patch(route('profile.update'), ['name' => 'Guest', 'email' => 'guest@example.com'])
        ->assertRedirect(route('login'));
    $this->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('login'));
});

test('unverified users cannot delete their account', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('verification.notice'));

    $this->assertModelExists($user);
});
