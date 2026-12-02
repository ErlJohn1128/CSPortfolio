<?php

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});

test('landing page links the favicon that exists on disk', function () {
    $this->get(route('home'))->assertSee(asset('images/logo.png'), false);

    expect(public_path('images/logo.png'))->toBeFile();
});

test('login page links the favicon', function () {
    $this->get(route('login'))->assertSee(asset('images/logo.png'), false);
});
