<?php
namespace Buffer\BuffLog\Tests;

use Buffer\BuffLog\BuffLog;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

// Each test runs in its own process: the fake dd-trace functions, once defined, cannot be removed.
class BuffLogTest extends TestCase
{
    private TestHandler $handler;

    protected function setUp(): void
    {
        putenv('ENVIRONMENT=local');
        $this->handler = new TestHandler();
        BuffLog::getLogger()->setHandlers([$this->handler]);
    }

    #[RunInSeparateProcess]
    public function testWritesTraceIdsToExtraWhenTheExtensionIsLoaded(): void
    {
        require __DIR__ . '/Fakes/DDTraceFunctions.php';
        \DDTraceFake::$traceId = '123';
        \DDTraceFake::$spanId = '456';

        BuffLog::error('boom', ['k' => 'v']);

        $records = $this->handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('boom', $records[0]->message);
        $this->assertSame(Level::Error, $records[0]->level);
        $this->assertSame(['k' => 'v'], $records[0]->context);
        $this->assertSame(['dd' => ['trace_id' => '123', 'span_id' => '456']], $records[0]->extra);
    }

    #[RunInSeparateProcess]
    public function testWritesTheRecordWhenTheTraceFunctionThrows(): void
    {
        require __DIR__ . '/Fakes/DDTraceFunctions.php';
        \DDTraceFake::$error = new \Error('tracer down');

        BuffLog::error('boom', ['k' => 'v']);

        $records = $this->handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('boom', $records[0]->message);
        $this->assertSame(['k' => 'v'], $records[0]->context);
        $this->assertSame([], $records[0]->extra);
    }

    #[RunInSeparateProcess]
    public function testWritesTheRecordWithoutTraceIdsWhenTheExtensionIsMissing(): void
    {
        BuffLog::error('boom', ['k' => 'v']);

        $records = $this->handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('boom', $records[0]->message);
        $this->assertSame(['k' => 'v'], $records[0]->context);
        $this->assertSame([], $records[0]->extra);
    }
}
