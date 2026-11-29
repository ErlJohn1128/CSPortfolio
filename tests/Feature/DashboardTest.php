<?php

use App\Models\Project;
use App\Models\User;
use App\Services\ProfileImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;

function existingPortfolioPreviews(): array
{
    return [
        'desktop_1' => 'portfolio-previews/desktop-1.png',
        'desktop_2' => 'portfolio-previews/desktop-2.png',
        'desktop_3' => 'portfolio-previews/desktop-3.png',
        'mobile_1' => 'portfolio-previews/mobile-1.png',
        'mobile_2' => 'portfolio-previews/mobile-2.png',
        'mobile_3' => 'portfolio-previews/mobile-3.png',
    ];
}

function validPortfolioDetails(): array
{
    return [
        'portfolio_repository_url' => 'https://github.com/example/portfolio',
        'portfolio_site_url' => 'https://portfolio.example.com',
        'project_description' => 'A portfolio showcasing my work.',
    ];
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk()
        ->assertSee('Edit your profile')
        ->assertSee('Profile picture')
        ->assertSee('Portfolio previews')
        ->assertSee('Block')
        ->assertSee('BS Computer Science 2A')
        ->assertSee('Bio')
        ->assertSee('Project description')
        ->assertSee('LinkedIn')
        ->assertSee('GitHub')
        ->assertSee('Facebook')
        ->assertSee('Instagram')
        ->assertSee('Email');
});

test('unverified users cannot view or update the dashboard', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->post(route('dashboard.store'), ['name' => 'Changed'])->assertRedirect(route('verification.notice'));
    $this->patch(route('dashboard.listing'), ['is_listed' => '0'])->assertRedirect(route('verification.notice'));
    $this->patch(route('dashboard.users.listing', $user), ['is_hidden_by_admin' => '1'])->assertRedirect(route('verification.notice'));
    expect($user->fresh()->name)->toBe($user->name);
});

test('listing changes require authentication and a valid choice', function () {
    $user = User::factory()->create();

    $this->patch(route('dashboard.listing'), ['is_listed' => '0'])->assertRedirect(route('login'));
    $this->actingAs($user)->patch(route('dashboard.listing'), ['is_listed' => 'invalid'])->assertInvalid(['is_listed']);
    expect($user->fresh()->is_listed)->toBeTrue();
});

test('only the configured owner can manage other listings', function () {
    $owner = User::factory()->create();
    $student = User::factory()->create();
    $other = User::factory()->create();
    config(['app.portfolio_owner_id' => $owner->id]);

    $this->actingAs($student)->get(route('dashboard'))->assertOk()->assertDontSee('Manage user listings');
    $this->patch(route('dashboard.users.listing', $other), ['is_hidden_by_admin' => '1'])->assertForbidden();
    expect($other->fresh()->is_hidden_by_admin)->toBeFalse();

    $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertSee('Manage user listings')->assertSee($student->email);
    $this->patch(route('dashboard.users.listing', $owner), ['is_hidden_by_admin' => '1'])->assertForbidden();
});

test('listing administration is disabled when no owner is configured', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    config(['app.portfolio_owner_id' => null]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Manage user listings');
    $this->patch(route('dashboard.users.listing', $other), ['is_hidden_by_admin' => '1'])->assertForbidden();
    expect($other->fresh()->is_hidden_by_admin)->toBeFalse();
});

test('only the owner can change registration or delete another account', function () {
    $owner = User::factory()->create();
    $student = User::factory()->create();
    config(['app.portfolio_owner_id' => $owner->id]);

    $this->patch(route('dashboard.registration'), ['registration_open' => '0'])->assertRedirect(route('login'));
    $this->delete(route('dashboard.users.delete', $student), ['password' => 'password', 'confirmation' => 'DELETE'])->assertRedirect(route('login'));
    $this->actingAs($student)->patch(route('dashboard.registration'), ['registration_open' => '0'])->assertForbidden();
    $this->delete(route('dashboard.users.delete', $owner), ['password' => 'password', 'confirmation' => 'DELETE'])->assertForbidden();
    $this->actingAs($owner)->delete(route('dashboard.users.delete', $owner), ['password' => 'password', 'confirmation' => 'DELETE'])->assertForbidden();
    $this->patch(route('dashboard.registration'), ['registration_open' => 'invalid'])->assertInvalid(['registration_open']);
    expect(User::whereKey($owner->id)->exists())->toBeTrue();
});

test('deletion requires the owner password and explicit confirmation and removes user data and images', function () {
    config(['filesystems.profile_storage' => 'local']);
    Storage::fake('public');
    $owner = User::factory()->create();
    $student = User::factory()->create([
        'profile_photo_path' => 'profile-pictures/student.png',
        'preview_images' => ['desktop_1' => 'portfolio-previews/student.png'],
    ]);
    $project = Project::factory()->create(['user_id' => $student->id, 'preview_images' => ['desktop_1' => 'project-previews/student.png']]);
    $student->socials()->create(['platform' => 'github', 'url' => 'https://github.com/student']);
    DB::table('password_reset_tokens')->insert(['email' => $student->email, 'token' => 'old-token']);
    foreach (['profile-pictures/student.png', 'portfolio-previews/student.png', 'project-previews/student.png'] as $path) {
        Storage::disk('public')->put($path, 'image');
    }
    config(['app.portfolio_owner_id' => $owner->id]);

    $this->actingAs($owner)->delete(route('dashboard.users.delete', $student), ['password' => 'wrong', 'confirmation' => 'DELETE'])->assertInvalid(['password']);
    $this->delete(route('dashboard.users.delete', $student), ['password' => 'password', 'confirmation' => 'no'])->assertInvalid(['confirmation']);
    expect(User::whereKey($student->id)->exists())->toBeTrue();
    $this->delete(route('dashboard.users.delete', $student), ['password' => 'password', 'confirmation' => 'DELETE'])->assertRedirect(route('dashboard'))->assertSessionHas('success');
    $this->assertDatabaseMissing('users', ['id' => $student->id]);
    $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    $this->assertDatabaseMissing('socials', ['user_id' => $student->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $student->email]);
    foreach (['profile-pictures/student.png', 'portfolio-previews/student.png', 'project-previews/student.png'] as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('a failed image cleanup is reported after account deletion', function () {
    $owner = User::factory()->create();
    $student = User::factory()->create(['profile_photo_path' => 'profile-pictures/student.png']);
    config(['app.portfolio_owner_id' => $owner->id]);
    $this->mock(ProfileImages::class, function (MockInterface $mock): void {
        $mock->shouldReceive('delete')->once()->andReturn(false);
    });

    $this->actingAs($owner)->delete(route('dashboard.users.delete', $student), ['password' => 'password', 'confirmation' => 'DELETE'])
        ->assertRedirect()->assertSessionHas('warning');
    $this->assertDatabaseMissing('users', ['id' => $student->id]);
});

test('an administrator can hide and restore listings without overriding the student choice', function () {
    $owner = User::factory()->create();
    $student = User::factory()->create([
        ...validPortfolioDetails(),
        'name' => 'Moderated Student',
        'block' => 'BSCS-2A',
        'bio' => 'Student bio',
        'profile_photo_path' => 'profile-pictures/student.png',
        'preview_images' => existingPortfolioPreviews(),
    ]);
    config(['app.portfolio_owner_id' => $owner->id]);

    $this->actingAs($owner)->patch(route('dashboard.users.listing', $student), ['is_hidden_by_admin' => '1'])
        ->assertRedirect(route('dashboard'));
    expect($student->fresh()->is_hidden_by_admin)->toBeTrue();
    $this->get(route('home'))->assertOk()->assertDontSee('Moderated Student');
    $this->get(route('profile.student', $student))->assertOk()->assertSee('Moderated Student');

    $this->actingAs($student)->patch(route('dashboard.listing'), ['is_listed' => '0', 'is_hidden_by_admin' => '0']);
    expect($student->fresh()->is_hidden_by_admin)->toBeTrue();
    $this->actingAs($owner)->patch(route('dashboard.users.listing', $student), ['is_hidden_by_admin' => '0'])
        ->assertRedirect(route('dashboard'));
    $this->get(route('home'))->assertOk()->assertDontSee('Moderated Student');

    $this->actingAs($student)->patch(route('dashboard.listing'), ['is_listed' => '1']);
    $this->get(route('home'))->assertOk()->assertSee('Moderated Student');
});

test('portfolio links are required and accept only web urls', function () {
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $details = ['name' => $user->name, 'block' => 'BSCS-2A', 'socials' => ['email' => '']];

    $this->actingAs($user)->post(route('dashboard.store'), $details)
        ->assertInvalid(['portfolio_repository_url', 'portfolio_site_url']);
    $this->post(route('dashboard.store'), [
        ...$details,
        'portfolio_repository_url' => 'javascript:alert(1)',
        'portfolio_site_url' => 'not-a-url',
    ])->assertInvalid(['portfolio_repository_url', 'portfolio_site_url']);
});

test('portfolio project descriptions are required and limited to 2000 characters', function () {
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $details = [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
    ];

    $this->actingAs($user)->post(route('dashboard.store'), [...$details, 'project_description' => ' '])
        ->assertInvalid(['project_description']);
    $this->post(route('dashboard.store'), [...$details, 'project_description' => str_repeat('a', 2001)])
        ->assertInvalid(['project_description']);
    expect($user->fresh()->project_description)->toBeNull();
});

test('portfolio repository links must identify a GitHub repository', function (string $url) {
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);

    $this->actingAs($user)->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'portfolio_repository_url' => $url,
    ])->assertInvalid(['portfolio_repository_url']);
})->with([
    'profile only' => 'https://github.com/student',
    'other host' => 'https://example.com/student/portfolio',
    'insecure scheme' => 'http://github.com/student/portfolio',
    'repository subpage' => 'https://github.com/student/portfolio/issues',
]);

test('a profile update only affects the signed-in user', function () {
    $owner = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $other = User::factory()->create();

    $this->actingAs($owner)->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'id' => $other->id,
        'email' => $other->email,
        'name' => 'Changed owner',
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
    ])->assertSessionHasNoErrors();

    expect($owner->fresh()->name)->toBe('Changed owner')
        ->and($other->fresh()->name)->toBe($other->name);
});

test('users can update their profile and supported social links', function () {
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $user->socials()->create([
        'platform' => 'facebook',
        'url' => 'https://facebook.com/old-profile',
    ]);

    $response = $this->actingAs($user)->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => 'Updated Name',
        'block' => 'BSCS-2A',
        'bio' => 'I enjoy building software.',
        'socials' => [
            'linkedin' => 'https://linkedin.com/in/example',
            'github' => 'https://github.com/example',
            'facebook' => '',
            'instagram' => 'https://instagram.com/example',
            'email' => 'example@example.com',
        ],
    ]);

    $response->assertRedirect(route('dashboard'))
        ->assertSessionHas('success', 'Profile updated.');

    expect($user->fresh()->name)->toBe('Updated Name');
    expect($user->fresh()->block)->toBe('BSCS-2A');
    expect($user->fresh()->bio)->toBe('I enjoy building software.');
    expect($user->fresh()->project_description)->toBe('A portfolio showcasing my work.');
    expect($user->fresh()->portfolio_repository_url)->toBe('https://github.com/example/portfolio');
    expect($user->fresh()->portfolio_site_url)->toBe('https://portfolio.example.com');

    $this->assertDatabaseHas('socials', [
        'user_id' => $user->id,
        'platform' => 'linkedin',
        'url' => 'https://linkedin.com/in/example',
    ]);
    $this->assertDatabaseHas('socials', [
        'user_id' => $user->id,
        'platform' => 'email',
        'url' => 'example@example.com',
    ]);
    $this->assertDatabaseMissing('socials', [
        'user_id' => $user->id,
        'platform' => 'facebook',
    ]);

    $user->update(['profile_photo_path' => 'profile-pictures/photo.png']);
    $this->get(route('home'))
        ->assertSee('Updated Name')
        ->assertSee('BSCS-2A')
        ->assertSee('I enjoy building software.')
        ->assertSee('A portfolio showcasing my work.')
        ->assertSee('https://linkedin.com/in/example')
        ->assertSee('https://github.com/example')
        ->assertSee('https://instagram.com/example')
        ->assertSee(asset('images/github-icon.svg'))
        ->assertSee(asset('images/instagram-icon.svg'))
        ->assertSee('mailto:example@example.com');

    $this->get(route('profile.student', $user))
        ->assertSee('Updated Name')
        ->assertSee('BSCS-2A')
        ->assertSee('I enjoy building software.')
        ->assertSee('A portfolio showcasing my work.')
        ->assertSee('https://github.com/example')
        ->assertSee('mailto:example@example.com');
});

test('users can upload and replace a profile picture', function () {
    Storage::fake('public');
    $user = User::factory()->create(['block' => 'BSCS-2A', 'bio' => 'Hello there', 'preview_images' => existingPortfolioPreviews()]);
    $details = [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'bio' => $user->bio,
        'socials' => ['email' => ''],
    ];

    $this->actingAs($user)->post(route('dashboard.store'), [
        ...$details,
        'profile_photo' => UploadedFile::fake()->image('first.png'),
    ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

    $firstPhoto = $user->fresh()->profile_photo_path;
    expect($firstPhoto)->not->toBeNull();
    Storage::disk('public')->assertExists($firstPhoto);

    $this->get(route('home'))->assertSee(asset('storage/'.$firstPhoto));
    $this->get(route('dashboard'))->assertSee(asset('storage/'.$firstPhoto));
    $this->get(route('profile.student', $user))->assertSee(asset('storage/'.$firstPhoto));

    $this->post(route('dashboard.store'), $details)->assertRedirect(route('dashboard'));
    expect($user->fresh()->profile_photo_path)->toBe($firstPhoto);
    Storage::disk('public')->assertExists($firstPhoto);

    $this->post(route('dashboard.store'), [
        ...$details,
        'profile_photo' => UploadedFile::fake()->image('second.jpg'),
    ])->assertRedirect(route('dashboard'));

    $secondPhoto = $user->fresh()->profile_photo_path;
    expect($secondPhoto)->not->toBe($firstPhoto);
    Storage::disk('public')->assertExists($secondPhoto);
    Storage::disk('public')->assertMissing($firstPhoto);
});

test('profile pictures must be supported images no larger than two megabytes', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $details = [
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
    ];

    $this->actingAs($user)->post(route('dashboard.store'), [
        ...$details,
        'profile_photo' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
    ])->assertInvalid(['profile_photo']);

    $this->post(route('dashboard.store'), [
        ...$details,
        'profile_photo' => UploadedFile::fake()->image('large.jpg')->size(2049),
    ])->assertInvalid(['profile_photo']);

    expect($user->fresh()->profile_photo_path)->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('guests cannot upload profile pictures', function () {
    Storage::fake('public');

    $this->post(route('dashboard.store'), [
        'name' => 'Guest',
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'profile_photo' => UploadedFile::fake()->image('guest.png'),
    ])->assertRedirect(route('login'));

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('users cannot submit unsupported social platforms', function () {
    $user = User::factory()->create();
    $originalName = $user->name;

    $response = $this->actingAs($user)->post(route('dashboard.store'), [
        'name' => 'Updated Name',
        'block' => 'BSCS-2A',
        'socials' => [
            'linkedin' => '',
            'github' => '',
            'facebook' => '',
            'instagram' => '',
            'email' => '',
            'mastodon' => 'https://mastodon.social/@example',
        ],
    ]);

    $response->assertInvalid(['socials']);

    expect($user->fresh()->name)->toBe($originalName);
    $this->assertDatabaseMissing('socials', [
        'user_id' => $user->id,
        'platform' => 'mastodon',
    ]);
});

test('users must provide a valid url for social links', function () {
    $user = User::factory()->create();
    $originalName = $user->name;

    $response = $this->actingAs($user)->post(route('dashboard.store'), [
        'name' => 'Updated Name',
        'block' => 'BSCS-2A',
        'socials' => [
            'linkedin' => 'not-a-url',
            'github' => '',
            'facebook' => '',
            'instagram' => '',
            'email' => '',
        ],
    ]);

    $response->assertInvalid(['socials.linkedin']);

    expect($user->fresh()->name)->toBe($originalName);
    $this->assertDatabaseMissing('socials', [
        'user_id' => $user->id,
        'platform' => 'linkedin',
    ]);
});

test('users can clear their bio and disappear from the home page', function () {
    $user = User::factory()->create([...validPortfolioDetails(), 'name' => 'Visible Student', 'block' => 'BSCS-2A', 'bio' => 'Hello there', 'profile_photo_path' => 'profile-pictures/photo.png', 'preview_images' => existingPortfolioPreviews()]);

    $this->get(route('home'))->assertSee('Visible Student');

    $this->actingAs($user)->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'bio' => '   ',
        'socials' => ['email' => ''],
    ])->assertRedirect(route('dashboard'));

    expect($user->fresh()->bio)->toBeNull();
    $this->get(route('home'))->assertDontSee('Visible Student');
    $this->get(route('profile.student', $user))->assertNotFound();
});

test('three desktop previews are required for an incomplete profile', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('dashboard.store'), [
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
    ])->assertInvalid([
        'previews.desktop_1', 'previews.desktop_2', 'previews.desktop_3',
    ])->assertSessionDoesntHaveErrors(['previews.mobile_1', 'previews.mobile_2', 'previews.mobile_3']);

    expect($user->fresh()->preview_images)->toBeNull();
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('existing mobile previews are preserved when desktop previews are replaced', function () {
    Storage::fake('public');
    $user = User::factory()->create(['bio' => 'A student bio.', 'profile_photo_path' => 'profile-pictures/photo.png']);
    $details = [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'bio' => $user->bio,
        'socials' => ['email' => ''],
    ];
    $uploads = [];

    foreach (['desktop', 'mobile'] as $type) {
        foreach (range(1, 3) as $index) {
            $uploads[$type.'_'.$index] = UploadedFile::fake()->image($type.'-'.$index.'.png');
        }
    }

    $this->actingAs($user)->post(route('dashboard.store'), [
        ...$details,
        'previews' => $uploads,
    ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

    $savedPreviews = $user->fresh()->preview_images;
    expect($savedPreviews)->toHaveCount(6);
    foreach ($savedPreviews as $path) {
        Storage::disk('public')->assertExists($path);
    }

    $home = $this->get(route('home'))->assertOk();
    $profile = $this->get(route('profile.student', $user))->assertOk();
    foreach ($savedPreviews as $type => $path) {
        if (str_starts_with($type, 'desktop_')) {
            $home->assertSee(asset('storage/'.$path));
            $profile->assertSee(asset('storage/'.$path));
        } else {
            $home->assertDontSee(asset('storage/'.$path));
            $profile->assertDontSee(asset('storage/'.$path));
        }
    }
    $home->assertSee('Next portfolio preview');
    $profile->assertSee('Next portfolio preview');
    $home->assertSeeInOrder([
        asset('storage/'.$savedPreviews['desktop_1']),
        asset('storage/'.$savedPreviews['desktop_2']),
        asset('storage/'.$savedPreviews['desktop_3']),
    ]);
    $profile->assertSeeInOrder([
        asset('storage/'.$savedPreviews['desktop_1']),
        asset('storage/'.$savedPreviews['desktop_2']),
        asset('storage/'.$savedPreviews['desktop_3']),
    ]);

    $this->post(route('dashboard.store'), [
        ...$details,
        'previews' => ['desktop_2' => UploadedFile::fake()->image('replacement.jpg')],
    ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

    $updatedPreviews = $user->fresh()->preview_images;
    expect($updatedPreviews['desktop_2'])->not->toBe($savedPreviews['desktop_2']);
    expect($updatedPreviews['mobile_2'])->toBe($savedPreviews['mobile_2']);
    Storage::disk('public')->assertMissing($savedPreviews['desktop_2']);
    Storage::disk('public')->assertExists($updatedPreviews['desktop_2']);
    Storage::disk('public')->assertExists($updatedPreviews['mobile_2']);
});

test('users can save three desktop previews without mobile images', function () {
    Storage::fake('public');
    $user = User::factory()->create(['profile_photo_path' => 'profile-pictures/photo.png']);
    $uploads = [];
    foreach (range(1, 3) as $index) {
        $uploads['desktop_'.$index] = UploadedFile::fake()->image('desktop-'.$index.'.png');
    }

    $this->actingAs($user)->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'bio' => 'A student bio.',
        'socials' => ['email' => ''],
        'previews' => $uploads,
    ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

    $previews = $user->fresh()->preview_images;
    expect($previews)->toHaveCount(3);
    foreach ($previews as $path) {
        Storage::disk('public')->assertExists($path);
    }
    $this->get(route('home'))->assertSee($user->name);
    $this->get(route('profile.student', $user))->assertOk()->assertSee(asset('storage/'.$previews['desktop_1']));
    $this->get(route('dashboard'))->assertOk()
        ->assertSee('name="previews[desktop_1]"', false)
        ->assertDontSee('name="previews[mobile_1]"', false);
});

test('newly uploaded images are removed if the profile update fails', function () {
    Storage::fake('public');
    $previews = existingPortfolioPreviews();
    $user = User::factory()->create(['preview_images' => $previews]);
    Storage::disk('public')->put($previews['desktop_1'], 'existing image');
    Event::listen('eloquent.updating: '.User::class, function () {
        throw new RuntimeException('Update failed.');
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($user)->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'profile_photo' => UploadedFile::fake()->image('photo.png'),
        'previews' => ['desktop_1' => UploadedFile::fake()->image('replacement.png')],
    ]))->toThrow(RuntimeException::class, 'Update failed.');

    expect($user->fresh()->preview_images)->toBe($previews);
    expect(Storage::disk('public')->allFiles())->toBe([$previews['desktop_1']]);
});

test('invalid preview uploads do not replace existing previews', function () {
    Storage::fake('public');
    $previews = existingPortfolioPreviews();
    $user = User::factory()->create(['preview_images' => $previews]);
    Storage::disk('public')->put($previews['desktop_1'], 'existing image');

    $this->actingAs($user)->post(route('dashboard.store'), [
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'previews' => [
            'desktop_1' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
            'mobile_1' => UploadedFile::fake()->image('large.jpg')->size(2049),
        ],
    ])->assertInvalid(['previews.desktop_1', 'previews.mobile_1']);

    expect($user->fresh()->preview_images)->toBe($previews);
    Storage::disk('public')->assertExists($previews['desktop_1']);
});

test('profile updates reject unsupported blocks and overly long bios', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('dashboard.store'), [
        'name' => $user->name,
        'block' => 'BSCS-2B',
        'bio' => str_repeat('a', 2001),
        'socials' => ['email' => ''],
    ])->assertInvalid(['block', 'bio']);

    expect($user->fresh()->block)->toBeNull();
    expect($user->fresh()->bio)->toBeNull();
});

test('a block must be selected even when a program was previously saved', function () {
    $user = User::factory()->create([...validPortfolioDetails(), 'program' => 'BSCS', 'bio' => 'A student bio.', 'profile_photo_path' => 'profile-pictures/photo.png', 'preview_images' => existingPortfolioPreviews()]);

    $this->get(route('home', ['block' => '']))->assertSee('Block not provided');
    $this->actingAs($user)->post(route('dashboard.store'), [
        'name' => $user->name,
        'bio' => $user->bio,
        'socials' => ['email' => ''],
    ])->assertInvalid(['block']);

    expect($user->fresh()->program)->toBe('BSCS');
    expect($user->fresh()->block)->toBeNull();
});

test('only verified users can request a direct image upload', function () {
    config(['filesystems.profile_storage' => 'supabase']);

    $this->postJson(route('dashboard.upload-url'), ['slot' => 'profile_photo', 'mime' => 'image/png'])
        ->assertUnauthorized();

    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->postJson(route('dashboard.upload-url'), ['slot' => 'profile_photo', 'mime' => 'image/png'])
        ->assertForbidden();
});

test('a missing storage key reports environment presence without exposing its value', function () {
    $user = User::factory()->create();
    $processKey = getenv('AWS_ACCESS_KEY_ID');
    $serverKey = $_SERVER['AWS_ACCESS_KEY_ID'] ?? null;
    $envKey = $_ENV['AWS_ACCESS_KEY_ID'] ?? null;
    putenv('AWS_ACCESS_KEY_ID=test-sensitive-value');
    $_SERVER['AWS_ACCESS_KEY_ID'] = 'test-sensitive-value';
    $_ENV['AWS_ACCESS_KEY_ID'] = 'test-sensitive-value';
    config(['filesystems.profile_storage' => 'supabase', 'filesystems.disks.s3.key' => null]);
    Exceptions::fake();
    Log::shouldReceive('error')->once()->with('Supabase access key configuration diagnostics', [
        'configuration_cached' => false,
        'process_key_present' => true,
        'server_key_present' => true,
        'env_key_present' => true,
    ]);

    try {
        $this->actingAs($user)->postJson(route('dashboard.upload-url'), ['slot' => 'profile_photo', 'mime' => 'image/png'])
            ->assertInternalServerError();
        Exceptions::assertReported(RuntimeException::class);
    } finally {
        $processKey === false ? putenv('AWS_ACCESS_KEY_ID') : putenv('AWS_ACCESS_KEY_ID='.$processKey);
        if ($serverKey === null) {
            unset($_SERVER['AWS_ACCESS_KEY_ID']);
        } else {
            $_SERVER['AWS_ACCESS_KEY_ID'] = $serverKey;
        }
        if ($envKey === null) {
            unset($_ENV['AWS_ACCESS_KEY_ID']);
        } else {
            $_ENV['AWS_ACCESS_KEY_ID'] = $envKey;
        }
    }
});

test('a direct upload URL is restricted to an allowed image slot and type', function () {
    $user = User::factory()->create();
    $this->mock(ProfileImages::class, function (MockInterface $images) use ($user) {
        $images->shouldReceive('usesDirectUploads')->andReturnTrue();
        $images->shouldReceive('cleanupTemporary')->once()->with($user->id);
        $images->shouldReceive('temporaryUploadUrl')->once()
            ->withArgs(fn (string $path, string $mime) => str_starts_with($path, $user->id.'/') && $mime === 'image/png')
            ->andReturn('https://uploads.example.com/signed');
    });

    $this->actingAs($user)->postJson(route('dashboard.upload-url'), ['slot' => 'profile_photo', 'mime' => 'image/png'])
        ->assertOk()
        ->assertJsonPath('url', 'https://uploads.example.com/signed');

    expect(session('profile_uploads.profile_photo.user_id'))->toBe($user->id);
    $this->postJson(route('dashboard.upload-url'), ['slot' => 'other', 'mime' => 'text/html'])
        ->assertUnprocessable()
        ->assertInvalid(['slot', 'mime']);
});

test('a staged image is validated and saved to the profile', function () {
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $image = UploadedFile::fake()->image('photo.png');
    $contents = file_get_contents($image->getRealPath());
    $path = $user->id.'/staged-image';

    $this->mock(ProfileImages::class, function (MockInterface $images) use ($path, $contents) {
        $images->shouldReceive('usesDirectUploads')->andReturnTrue();
        $images->shouldReceive('downloadTemporary')->once()->with($path, 'profile_photo')->andReturn($contents);
        $images->shouldReceive('store')->once()
            ->withArgs(fn (UploadedFile $file, string $directory) => $file->getMimeType() === 'image/png' && $directory === 'profile-pictures')
            ->andReturn('profile-pictures/saved.png');
        $images->shouldReceive('deleteTemporary')->once()->with($path);
    });

    $this->actingAs($user)->withSession(['profile_uploads' => [
        'profile_photo' => ['user_id' => $user->id, 'path' => $path, 'mime' => 'image/png', 'expires_at' => now()->addMinutes(10)->timestamp],
    ]])->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'staged' => ['profile_photo' => '1'],
    ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

    expect($user->fresh()->profile_photo_path)->toBe('profile-pictures/saved.png');
    expect(session('profile_uploads.profile_photo'))->toBeNull();
});

test('all six staged portfolio previews can be saved together', function () {
    $user = User::factory()->create();
    $image = UploadedFile::fake()->image('preview.png');
    $contents = file_get_contents($image->getRealPath());
    $staged = [];
    $uploads = [];
    foreach (['desktop', 'mobile'] as $type) {
        foreach (range(1, 3) as $index) {
            $slot = $type.'_'.$index;
            $staged[$slot] = '1';
            $uploads[$slot] = ['user_id' => $user->id, 'path' => $user->id.'/'.$slot, 'mime' => 'image/png', 'expires_at' => now()->addMinutes(10)->timestamp];
        }
    }

    $this->mock(ProfileImages::class, function (MockInterface $images) use ($contents) {
        $images->shouldReceive('usesDirectUploads')->andReturnTrue();
        $images->shouldReceive('downloadTemporary')->times(6)->andReturn($contents);
        $images->shouldReceive('store')->times(6)->andReturn(
            'portfolio-previews/1.png', 'portfolio-previews/2.png', 'portfolio-previews/3.png',
            'portfolio-previews/4.png', 'portfolio-previews/5.png', 'portfolio-previews/6.png',
        );
        $images->shouldReceive('deleteTemporary')->times(6);
    });

    $this->actingAs($user)->withSession(['profile_uploads' => $uploads])->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'staged' => $staged,
    ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

    expect($user->fresh()->preview_images)->toHaveCount(6);
    expect(session('profile_uploads'))->toBeEmpty();
});

test('three staged desktop previews can be saved without mobile previews', function () {
    $user = User::factory()->create();
    $image = UploadedFile::fake()->image('preview.png');
    $contents = file_get_contents($image->getRealPath());
    $staged = [];
    $uploads = [];
    foreach (range(1, 3) as $index) {
        $slot = 'desktop_'.$index;
        $staged[$slot] = '1';
        $uploads[$slot] = ['user_id' => $user->id, 'path' => $user->id.'/'.$slot, 'mime' => 'image/png', 'expires_at' => now()->addMinutes(10)->timestamp];
    }

    $this->mock(ProfileImages::class, function (MockInterface $images) use ($contents) {
        $images->shouldReceive('usesDirectUploads')->andReturnTrue();
        $images->shouldReceive('downloadTemporary')->times(3)->andReturn($contents);
        $images->shouldReceive('store')->times(3)->andReturn('portfolio-previews/1.png', 'portfolio-previews/2.png', 'portfolio-previews/3.png');
        $images->shouldReceive('deleteTemporary')->times(3);
    });

    $this->actingAs($user)->withSession(['profile_uploads' => $uploads])->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'staged' => $staged,
    ])->assertRedirect(route('dashboard'))->assertSessionHas('success');

    expect($user->fresh()->preview_images)->toHaveCount(3);
    expect(session('profile_uploads'))->toBeEmpty();
});

test('another users staged image cannot be attached to a profile', function () {
    $owner = User::factory()->create();
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $this->mock(ProfileImages::class, function (MockInterface $images) {
        $images->shouldReceive('usesDirectUploads')->andReturnTrue();
        $images->shouldNotReceive('downloadTemporary');
        $images->shouldNotReceive('store');
    });

    $this->actingAs($user)->withSession(['profile_uploads' => [
        'profile_photo' => ['user_id' => $owner->id, 'path' => 'other/image', 'mime' => 'image/png', 'expires_at' => now()->addMinutes(10)->timestamp],
    ]])->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'staged' => ['profile_photo' => '1'],
    ])->assertInvalid(['profile_photo']);

    expect($user->fresh()->profile_photo_path)->toBeNull();
});

test('expired staged images cannot be attached to a profile', function () {
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $this->mock(ProfileImages::class, function (MockInterface $images) {
        $images->shouldReceive('usesDirectUploads')->andReturnTrue();
        $images->shouldNotReceive('downloadTemporary');
    });

    $this->actingAs($user)->withSession(['profile_uploads' => [
        'profile_photo' => ['user_id' => $user->id, 'path' => $user->id.'/expired', 'mime' => 'image/png', 'expires_at' => now()->subSecond()->timestamp],
    ]])->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'staged' => ['profile_photo' => '1'],
    ])->assertInvalid(['profile_photo']);

    expect($user->fresh()->profile_photo_path)->toBeNull();
});

test('invalid staged image contents are not published', function () {
    $user = User::factory()->create(['preview_images' => existingPortfolioPreviews()]);
    $path = $user->id.'/invalid-image';
    $this->mock(ProfileImages::class, function (MockInterface $images) use ($path) {
        $images->shouldReceive('usesDirectUploads')->andReturnTrue();
        $images->shouldReceive('downloadTemporary')->once()->with($path, 'profile_photo')->andReturn('<script>invalid image</script>');
        $images->shouldNotReceive('store');
        $images->shouldReceive('deleteTemporary')->once()->with($path);
    });

    $this->actingAs($user)->withSession(['profile_uploads' => [
        'profile_photo' => ['user_id' => $user->id, 'path' => $path, 'mime' => 'image/png', 'expires_at' => now()->addMinutes(10)->timestamp],
    ]])->post(route('dashboard.store'), [
        ...validPortfolioDetails(),
        'name' => $user->name,
        'block' => 'BSCS-2A',
        'socials' => ['email' => ''],
        'staged' => ['profile_photo' => '1'],
    ])->assertInvalid(['profile_photo']);

    expect($user->fresh()->profile_photo_path)->toBeNull();
    expect(session('profile_uploads.profile_photo'))->toBeNull();
});

test('profile images use their public Supabase URLs when configured', function () {
    config([
        'filesystems.profile_storage' => 'supabase',
        'filesystems.disks.s3.endpoint' => 'https://project.storage.supabase.co/storage/v1/s3',
        'filesystems.disks.s3.bucket' => 'portfolio-images',
        'filesystems.disks.s3.url' => null,
    ]);
    $user = User::factory()->create([
        ...validPortfolioDetails(),
        'name' => 'Visible Student',
        'block' => 'BSCS-2A',
        'bio' => 'Student bio.',
        'profile_photo_path' => 'profile-pictures/photo.png',
        'preview_images' => existingPortfolioPreviews(),
    ]);
    $photoUrl = 'https://project.storage.supabase.co/storage/v1/object/public/portfolio-images/profile-pictures/photo.png';
    $previewUrl = 'https://project.storage.supabase.co/storage/v1/object/public/portfolio-images/portfolio-previews/desktop-1.png';

    $this->get(route('home'))->assertOk()->assertSee($photoUrl)->assertSee($previewUrl);
    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee($photoUrl)->assertSee($previewUrl);
    $this->get(route('profile.student', $user))->assertOk()->assertSee($photoUrl)->assertSee($previewUrl);
});

test('local images take precedence while missing images fall back to Supabase', function () {
    config([
        'filesystems.profile_storage' => 'local',
        'filesystems.profile_image_supabase_fallback' => true,
        'filesystems.disks.s3.endpoint' => 'https://project.storage.supabase.co/storage/v1/s3',
        'filesystems.disks.s3.bucket' => 'portfolio-images',
        'filesystems.disks.s3.url' => null,
    ]);
    Storage::fake('public');
    Storage::disk('public')->put('profile-pictures/photo.png', 'local image');
    $user = User::factory()->create([
        ...validPortfolioDetails(),
        'name' => 'Visible Student',
        'block' => 'BSCS-2A',
        'bio' => 'Student bio.',
        'profile_photo_path' => 'profile-pictures/photo.png',
        'preview_images' => existingPortfolioPreviews(),
    ]);

    $this->get(route('profile.student', $user))
        ->assertOk()
        ->assertSee(asset('storage/profile-pictures/photo.png'))
        ->assertSee('https://project.storage.supabase.co/storage/v1/object/public/portfolio-images/portfolio-previews/desktop-1.png');
    Storage::disk('public')->assertExists('profile-pictures/photo.png');
});
