<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

test('unhandled exceptions log request context without sensitive request data and keep the error response', function () {
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $authorization = 'Bearer authorization-secret-token';
    $cookie = 'session=secret-cookie-value';
    $bodyToken = 'secret-body-token';
    $queryToken = 'secret-query-token';
    $loggedContext = [];

    Route::post('/_audit-exception-test/{token}', function () {
        throw new RuntimeException('Unhandled audit logging test exception.');
    });

    Log::spy();

    $response = $this->actingAs($administrator)
        ->withHeaders([
            'Authorization' => $authorization,
            'Cookie' => $cookie,
        ])
        ->post('/_audit-exception-test/path-'.$queryToken.'?token='.$queryToken, ['token' => $bodyToken]);

    $response->assertStatus(500)
        ->assertHeader('content-type', 'text/html; charset=UTF-8');

    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(function (string $message, array $context) use (&$loggedContext): bool {
            $loggedContext = $context;

            return $message === 'Unhandled audit logging test exception.';
        });

    $contextJson = json_encode($loggedContext);

    expect($loggedContext['url'])->toContain('/_audit-exception-test/{token}')
        ->and($loggedContext['method'])->toBe('POST')
        ->and($loggedContext['user_id'])->toBe($administrator->id)
        ->and(array_keys($loggedContext))->not->toContain('Authorization', 'Cookie', 'body', 'token')
        ->and($contextJson)->not->toContain($authorization)
        ->and($contextJson)->not->toContain($cookie)
        ->and($contextJson)->not->toContain($bodyToken)
        ->and($contextJson)->not->toContain($queryToken);
});
