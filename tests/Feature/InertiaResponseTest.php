<?php

use Illuminate\Support\Facades\Route;

test('Inertia requests receive a valid page when a route returns plain JSON', function () {
    Route::middleware('web')->post('/test/inertia-json', fn () => response()->json(['ok' => true]));

    $this->withHeaders([
        'X-Inertia' => 'true',
        'Accept' => 'text/html, application/xhtml+xml',
    ])->post('/test/inertia-json')
        ->assertStatus(500)
        ->assertHeader('X-Inertia', 'true')
        ->assertJsonPath('component', 'errors/http')
        ->assertJsonPath('props.status', 500);
});
 
test('ordinary JSON requests are left unchanged', function () {
    Route::middleware('web')->get('/test/plain-json', fn () => response()->json(['ok' => true]));

    $this->getJson('/test/plain-json')
        ->assertOk()
        ->assertExactJson(['ok' => true]);
});

test('Inertia asset-version redirects are left unchanged', function () {
    Route::middleware('web')->post('/test/inertia-location', fn () => response('', 409)->header('X-Inertia-Location', '/login'));

    $this->withHeaders(['X-Inertia' => 'true'])
        ->post('/test/inertia-location')
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', '/login');
});
