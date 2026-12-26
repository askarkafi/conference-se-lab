<?php

namespace Tests\Feature;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class PaperErrorContextTest extends TestCase
{
    public function test_failed_paper_requests_have_distinct_server_generated_log_references(): void
    {
        $contexts = [];
        Log::listen(function (MessageLogged $event) use (&$contexts): void {
            if ($event->message === 'Synthetic view error') {
                $contexts[] = $event->context;
            }
        });
        Route::get('/quality/papers/{paper}', fn () => throw new RuntimeException('Synthetic view error'))
            ->name('papers.show');

        foreach ([0, 1] as $index) {
            $response = $this->getJson('/quality/papers/123', ['X-Request-ID' => 'client-value']);
            $response->assertStatus(500)->assertHeader('X-Request-ID');
            $id = $response->headers->get('X-Request-ID');
            self::assertTrue(Str::isUuid($id));
            self::assertSame($id, $contexts[$index]['request_id']);
            self::assertSame('papers.show', $contexts[$index]['route_name']);
            self::assertSame(getmypid(), $contexts[$index]['worker_pid']);
            self::assertSame(RuntimeException::class, $contexts[$index]['exception_type']);
        }
        self::assertNotSame($contexts[0]['request_id'], $contexts[1]['request_id']);
    }
}
