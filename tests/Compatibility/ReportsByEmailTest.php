<?php

namespace AdaptItDarshan\ExceptionNotifier\Tests\Compatibility;

use AdaptItDarshan\ExceptionNotifier\Handlers\CustomExceptionHandler;
use AdaptItDarshan\ExceptionNotifier\Providers\ExceptionNotifierServiceProvider;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Mail\Events\MessageSent;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use RuntimeException;

class ReportsByEmailTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [ExceptionNotifierServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('mail.default', 'array');
        $app['config']->set('mail.from', ['address' => 'app@example.com', 'name' => 'App']);
        $app['config']->set('exception-notifier', [
            'email' => ['dev@example.com'],
            'capture' => ['*'],
            'ignored_exception' => [InvalidArgumentException::class],
            'ignored_bots' => [],
        ]);
    }

    public function test_reports_exceptions_by_email_except_ignored_ones()
    {
        $subjects = [];
        $this->app['events']->listen(MessageSent::class, function ($event) use (&$subjects) {
            $subjects[] = $event->message->getSubject();
        });

        // Testbench installs its own handler after the providers; restore the package's.
        (new ExceptionNotifierServiceProvider($this->app))->register();
        $this->app->forgetInstance(ExceptionHandler::class);
        $handler = $this->app->make(ExceptionHandler::class);
        $this->assertInstanceOf(CustomExceptionHandler::class, $handler);

        $handler->report(new RuntimeException('Boom'));
        $handler->report(new InvalidArgumentException('Ignored'));

        $this->assertCount(1, $subjects);
        $this->assertStringContainsString('Boom', $subjects[0]);
    }
}
