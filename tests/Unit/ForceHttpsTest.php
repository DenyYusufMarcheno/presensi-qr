<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    $this->originalForceHttps = getenv('FORCE_HTTPS');
});

afterEach(function () {
    if ($this->originalForceHttps === false) {
        putenv('FORCE_HTTPS');
        unset($_ENV['FORCE_HTTPS'], $_SERVER['FORCE_HTTPS']);
    } else {
        putenv('FORCE_HTTPS='.$this->originalForceHttps);
        $_ENV['FORCE_HTTPS'] = $this->originalForceHttps;
        $_SERVER['FORCE_HTTPS'] = $this->originalForceHttps;
    }
});

test('forces https when enabled outside the testing environment', function () {
    putenv('FORCE_HTTPS=true');
    $_ENV['FORCE_HTTPS'] = 'true';
    $_SERVER['FORCE_HTTPS'] = 'true';
    config(['app.env' => 'production']);

    URL::shouldReceive('forceScheme')
        ->once()
        ->with('https');

    (new AppServiceProvider(app()))->boot();
});

test('does not force https in the testing environment', function () {
    putenv('FORCE_HTTPS=true');
    $_ENV['FORCE_HTTPS'] = 'true';
    $_SERVER['FORCE_HTTPS'] = 'true';
    config(['app.env' => 'testing']);

    URL::shouldReceive('forceScheme')->never();

    (new AppServiceProvider(app()))->boot();
});
