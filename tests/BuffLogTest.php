<?php
namespace Buffer\BuffLog\Tests;

use Buffer\BuffLog\BuffLog;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use PHPUnit\Framework\TestCase;

class BuffLogTest extends TestCase
{
    private TestHandler $handler;

    protected function setUp(): void
    {
        $this->handler = new TestHandler();
        BuffLog::getLogger()->setHandlers([$this->handler]);
    }

    public function testLogsWithoutTraceIdsWhenNoSpanIsActive(): void
    {
        $tracer = $this->createMock(\DDTrace\Contracts\Tracer::class);
        $tracer->expects($this->once())->method('getActiveSpan')->willReturn(null);
        \DDTrace\GlobalTracer::set($tracer);

        BuffLog::error('boom', ['k' => 'v']);

        $records = $this->handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('boom', $records[0]->message);
        $this->assertSame(Level::Error, $records[0]->level);
        $this->assertSame(['k' => 'v'], $records[0]->context);
    }

    public function testLogsWhenTheTracerThrowsAnError(): void
    {
        $tracer = $this->createMock(\DDTrace\Contracts\Tracer::class);
        $tracer->expects($this->once())->method('getActiveSpan')->willThrowException(new \Error('tracer down'));
        \DDTrace\GlobalTracer::set($tracer);

        BuffLog::error('boom', ['k' => 'v']);

        $records = $this->handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('boom', $records[0]->message);
        $this->assertSame(['k' => 'v'], $records[0]->context);
    }

    public function testLogsWhenASpanIsActive(): void
    {
        $span = $this->createMock(\DDTrace\Contracts\Span::class);
        $span->expects($this->once())->method('getTraceId')->willReturn('123');
        $span->method('getSpanId')->willReturn('456');
        $tracer = $this->createMock(\DDTrace\Contracts\Tracer::class);
        $tracer->expects($this->once())->method('getActiveSpan')->willReturn($span);
        \DDTrace\GlobalTracer::set($tracer);

        BuffLog::error('boom', ['k' => 'v']);

        $records = $this->handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('boom', $records[0]->message);
        $this->assertSame('v', $records[0]->context['k']);
    }
}
