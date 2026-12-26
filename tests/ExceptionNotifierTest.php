<?php

namespace AdaptItDarshan\ExceptionNotifier\Tests;

use AdaptItDarshan\ExceptionNotifier\Handlers\CustomExceptionHandler;
use AdaptItDarshan\ExceptionNotifier\Mail\ExceptionOccurred;
use AdaptItDarshan\ExceptionNotifier\Providers\ExceptionNotifierServiceProvider;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use RuntimeException;

class ExceptionNotifierTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [ExceptionNotifierServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'logging.default' => 'null',
            'exception-notifier.email' => 'dev@example.com',
        ]);

        Mail::fake();
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_USER_AGENT']);

        parent::tearDown();
    }

    private function reportTimes(int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->handler()->report(new RuntimeException('boom'));
        }
    }

    private function handler(): CustomExceptionHandler
    {
        return new CustomExceptionHandler($this->app);
    }

    public function test_it_registers_the_handler_and_default_config(): void
    {
        $this->assertInstanceOf(CustomExceptionHandler::class, $this->app->make(ExceptionHandler::class));
        $this->assertSame(['*'], config('exception-notifier.capture'));
    }

    public function test_it_emails_every_recipient(): void
    {
        config(['exception-notifier.email' => 'one@example.com, two@example.com']);

        $this->reportTimes(1);

        Mail::assertSent(ExceptionOccurred::class, function ($mail) {
            return $mail->hasTo('one@example.com') && $mail->hasTo('two@example.com');
        });
    }

    public function test_it_sends_nothing_without_a_recipient(): void
    {
        config(['exception-notifier.email' => null]);

        $this->reportTimes(1);

        Mail::assertNothingSent();
    }

    public function test_it_limits_emails_for_the_same_exception(): void
    {
        config(['exception-notifier.max_emails_per_hour' => 3]);

        $this->reportTimes(10);
        Mail::assertSent(ExceptionOccurred::class, 3);

        // A different exception has its own limit
        $this->handler()->report(new InvalidArgumentException('other'));
        Mail::assertSent(ExceptionOccurred::class, 4);

        // The limit resets after an hour
        $this->travel(61)->minutes();
        $this->reportTimes(1);
        Mail::assertSent(ExceptionOccurred::class, 5);
    }

    public function test_the_limit_can_be_turned_off(): void
    {
        config(['exception-notifier.max_emails_per_hour' => 0]);

        $this->reportTimes(15);

        Mail::assertSent(ExceptionOccurred::class, 15);
    }

    public function test_it_skips_crawlers(): void
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (compatible; Googlebot/2.1)';

        $this->reportTimes(1);

        Mail::assertNothingSent();
    }

    public function test_it_respects_the_capture_and_ignore_lists(): void
    {
        config(['exception-notifier.ignored_exception' => [RuntimeException::class]]);
        $this->reportTimes(1);
        Mail::assertNothingSent();

        config([
            'exception-notifier.ignored_exception' => [],
            'exception-notifier.capture' => [InvalidArgumentException::class],
        ]);
        $this->reportTimes(1);
        Mail::assertNothingSent();

        $this->handler()->report(new InvalidArgumentException('wanted'));
        Mail::assertSent(ExceptionOccurred::class, 1);
    }

    public function test_a_mail_failure_does_not_break_reporting(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP is down'));

        $this->reportTimes(1);

        $this->addToAssertionCount(1);
    }

    public function test_the_email_contains_the_exception_details(): void
    {
        // The mail fake cannot render on Laravel 8 and 9
        Mail::swap(new MailManager($this->app));

        $html = (new ExceptionOccurred(new RuntimeException('boom'), 'Subject'))->render();

        $this->assertStringContainsString('boom', $html);
        $this->assertStringContainsString('RuntimeException', $html);
        $this->assertStringContainsString(__FILE__, $html);
    }
}
