<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

// docs/openapi.yaml NotFound: every missing item answers {"message": "Not found."}, so the
// API never names its internal model classes or echoes ids back, debug mode or not.
beforeEach(function () {
    config(['app.debug' => false]);
    $this->actingAs(User::factory()->create(), 'sanctum');
});

it('answers a missing item with the contract message', function (string $method, string $path) {
    $this->json($method, str_replace('{id}', (string) Str::uuid(), $path))
        ->assertNotFound()
        ->assertExactJson(['message' => 'Not found.']);
})->with([
    'habit tick' => ['PUT', '/api/v1/habits/{id}/checks/'.now()->toDateString()],
    'to-do' => ['PATCH', '/api/v1/todos/{id}'],
    'schedule item' => ['DELETE', '/api/v1/schedule/items/{id}'],
]);

it('answers an unknown API route with the contract message', function () {
    $this->getJson('/api/v1/no-such-route')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Not found.']);
});
