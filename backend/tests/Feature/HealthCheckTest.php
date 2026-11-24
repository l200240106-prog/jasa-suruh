<?php

use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

test('returns ok status from api health endpoint', function () {
    $response = $this->getJson('/api/health');

    $response->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

test('allows cors preflight from configured frontend origin', function () {
    $response = $this->withHeaders([
        'Origin' => 'http://localhost:5173',
        'Access-Control-Request-Method' => 'GET',
    ])->options('/api/health');

    $response->assertStatus(204)
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173')
        ->assertHeader('Access-Control-Allow-Credentials', 'true');
});

test('does not allow unknown cors origin', function () {
    $response = $this->withHeaders([
        'Origin' => 'http://evil.example',
        'Access-Control-Request-Method' => 'GET',
    ])->options('/api/health');

    $allowOrigin = $response->headers->get('Access-Control-Allow-Origin');

    expect($allowOrigin)->not->toBe('http://evil.example')
        ->and($allowOrigin)->not->toBe('*');
});

test('recognizes configured vue frontend origin for stateful sanctum api requests', function () {
    $apiMiddleware = app('router')->getMiddlewareGroups()['api'] ?? [];
    $request = Request::create('/api/health', 'GET', server: [
        'HTTP_REFERER' => 'http://localhost:5173/',
    ]);

    expect($apiMiddleware)->toContain(EnsureFrontendRequestsAreStateful::class)
        ->and(EnsureFrontendRequestsAreStateful::fromFrontend($request))->toBeTrue();
});
