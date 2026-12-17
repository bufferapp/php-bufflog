<?php
// Stands in for the two functions the dd-trace extension defines.
namespace {
    final class DDTraceFake
    {
        public static string $traceId = '0';
        public static string $spanId = '0';
        public static ?\Throwable $error = null;
    }

    function dd_trace_peek_span_id(): string
    {
        return DDTraceFake::$spanId;
    }
}

namespace DDTrace {
    function logs_correlation_trace_id(): string
    {
        if (\DDTraceFake::$error !== null) {
            throw \DDTraceFake::$error;
        }
        return \DDTraceFake::$traceId;
    }
}
