<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\UpdateLastActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Mockery;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class UpdateLastActivityMiddlewareTest extends TestCase
{
    public function test_updates_mobile_last_activity_date_by_default(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->exists = true;
        $user->shouldReceive('updateQuietly')
            ->once()
            ->with(Mockery::on(fn (array $data) => array_key_exists('last_activity_date', $data)))
            ->andReturn(true);

        $request = Request::create('/api/v1/profile', 'GET');
        $request->setUserResolver(fn () => $user);

        $middleware = new UpdateLastActivity();
        $response = $middleware->handle($request, fn () => new Response('ok'));

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_updates_web_last_activity_date_when_specified(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->exists = true;
        $user->shouldReceive('updateQuietly')
            ->once()
            ->with(Mockery::on(fn (array $data) => array_key_exists('web_last_activity_date', $data)))
            ->andReturn(true);

        $request = Request::create('/organizer/dashboard', 'GET');
        $request->setUserResolver(fn () => $user);

        $middleware = new UpdateLastActivity();
        $response = $middleware->handle($request, fn () => new Response('ok'), 'web_last_activity_date');

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_skips_unpersisted_or_guest_users(): void
    {
        $guestRequest = Request::create('/pricing', 'GET');
        $middleware = new UpdateLastActivity();
        $response = $middleware->handle($guestRequest, fn () => new Response('ok'), 'web_last_activity_date');

        $this->assertSame(200, $response->getStatusCode());
    }
}

