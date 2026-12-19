<?php

namespace Tests\Unit;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotificationPollingSessionTest extends TestCase
{
    private $handler;
    private string $directory;
    private string $id;

    public static function drivers(): array
    {
        return [['file'], ['array']];
    }

    private function initialize(string $driver): void
    {
        $this->directory = storage_path('framework/testing/poll-session-'.bin2hex(random_bytes(8)));
        mkdir($this->directory, 0700, true);
        $this->beforeApplicationDestroyed(function () {
            foreach (glob($this->directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($this->directory);
        });
        $this->handler = $driver === 'file'
            ? new FileSessionHandler(app('files'), $this->directory, 120)
            : new ArraySessionHandler(120);
        $this->id = str_repeat('a', 40);
        config(['session.driver' => 'array', 'session.cookie' => 'poll_test', 'session.lottery' => [0, 100]]);
    }

    private function request(string $route, callable $action)
    {
        $manager = new SessionManager($this->app);
        $handler = $this->handler;
        $manager->extend('array', fn () => $handler);
        $middleware = collect(app('router')->getMiddlewareGroups()['web'])
            ->first(fn ($class) => is_a($class, StartSession::class, true));
        $request = Request::create('/test', 'GET');
        $request->cookies->set('poll_test', $this->id);
        $request->setRouteResolver(fn () => (new Route('GET', '/test', fn () => null))->name($route));

        return (new $middleware($manager))->handle($request, function ($request) use ($action) {
            $action($request->session());

            return response('ok');
        });
    }

    #[DataProvider('drivers')]
    public function test_an_older_poll_cannot_overwrite_a_form_save(string $driver): void
    {
        $this->initialize($driver);
        $this->request('form', fn ($s) => $s->put('account', 17));
        $this->request('notifications.poll', function ($poll) {
            $this->assertSame(17, $poll->get('account'));
            $this->request('form', function ($form) {
                $form->put('account', 18);
                $form->flash('success', 'Examination saved.');
            });
        });
        $this->request('destination', function ($s) {
            $this->assertSame(18, $s->get('account'));
            $this->assertSame('Examination saved.', $s->get('success'));
        });
        $this->request('destination', fn ($s) => $this->assertNull($s->get('success')));
    }

    #[DataProvider('drivers')]
    public function test_repeated_polls_preserve_errors_input_and_all_feedback_until_navigation(string $driver): void
    {
        $this->initialize($driver);
        $messages = ['success', 'warning', 'error', 'info'];
        $this->request('form', function ($s) use ($messages) {
            foreach ($messages as $key) {
                $s->flash($key, $key.' feedback');
            }
            $s->flashInput(['venue' => 'Retained room']);
            $s->flash('errors', (new ViewErrorBag)->put('default', new MessageBag(['date' => 'Invalid date.'])));
        });
        foreach (['notifications.poll', 'cashier.notifications.poll', 'notifications.poll'] as $route) {
            $response = $this->request($route, fn ($s) => $this->assertTrue($s->has('errors')));
            $this->assertCount(0, $response->headers->getCookies());
        }
        $this->request('destination', function ($s) use ($messages) {
            foreach ($messages as $key) {
                $this->assertSame($key.' feedback', $s->get($key));
            }
            $this->assertSame('Retained room', $s->getOldInput('venue'));
            $this->assertSame('Invalid date.', $s->get('errors')->first('date'));
        });
        $this->request('destination', function ($s) use ($messages) {
            foreach (array_merge($messages, ['errors', '_old_input']) as $key) {
                $this->assertFalse($s->has($key));
            }
        });
    }

    #[DataProvider('drivers')]
    public function test_an_inflight_poll_cannot_resurrect_a_destroyed_session(string $driver): void
    {
        $this->initialize($driver);
        $this->request('form', fn ($s) => $s->put('authenticated', true));
        $this->request('notifications.poll', function ($poll) {
            $this->assertTrue($poll->get('authenticated'));
            $this->request('logout', fn ($s) => $s->invalidate());
        });
        $this->request('destination', fn ($s) => $this->assertNull($s->get('authenticated')));
    }

    #[DataProvider('drivers')]
    public function test_invalidating_a_session_from_polling_still_destroys_it(string $driver): void
    {
        $this->initialize($driver);
        $this->request('form', fn ($s) => $s->put('authenticated', true));
        $this->request('notifications.poll', fn ($s) => $s->invalidate());
        $this->request('destination', fn ($s) => $this->assertNull($s->get('authenticated')));
    }

    #[DataProvider('drivers')]
    public function test_polls_do_not_extend_storage_expiration(string $driver): void
    {
        $this->initialize($driver);
        $this->request('form', fn ($s) => $s->put('authenticated', true));
        try {
            $this->travel(60)->minutes();
            $this->request('notifications.poll', fn ($s) => $this->assertTrue($s->get('authenticated')));
            $this->travel(61)->minutes();
            $this->request('notifications.poll', fn ($s) => $this->assertNull($s->get('authenticated')));
        } finally {
            $this->travelBack();
        }
    }

    #[DataProvider('drivers')]
    public function test_polling_does_not_copy_feedback_between_sessions(string $driver): void
    {
        $this->initialize($driver);
        $this->request('form', fn ($s) => $s->flash('warning', 'Private owner feedback'));
        $this->id = str_repeat('b', 40);
        $this->request('notifications.poll', fn ($s) => $this->assertNull($s->get('warning')));
        $this->id = str_repeat('a', 40);
        $this->request('destination', fn ($s) => $this->assertSame('Private owner feedback', $s->get('warning')));
    }

    public function test_existing_session_blocking_remains_available(): void
    {
        $this->initialize('file');
        config(['session.block' => true, 'session.block_store' => 'array']);
        $this->request('form', fn ($s) => $s->flash('success', 'Saved under session lock'));
        $this->request('notifications.poll', fn ($s) => $this->assertSame('Saved under session lock', $s->get('success')));
        $this->request('destination', fn ($s) => $this->assertSame('Saved under session lock', $s->get('success')));
    }
}
