<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/application/libraries/Exam_attempt_service.php';

final class PreviousExamTabTest extends TestCase
{
    public function testOnlyAReplacedSessionReceivesTheCloseCommand(): void
    {
        $session = new class {
            public $nonce;
            public function userdata($key) { return $key === 'exam_nonce_attempt' ? $this->nonce : NULL; }
        };
        $service = (new ReflectionClass(Exam_attempt_service::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(Exam_attempt_service::class, 'ci'))->setValue($service, (object) ['session' => $session]);
        $attempt = (object) ['attempt_id' => 'attempt', 'session_nonce' => 'current', 'close_previous_requested_at' => '2026-11-28 09:20:00'];

        $session->nonce = 'old';
        self::assertTrue($service->shouldClosePreviousTab($attempt));
        $session->nonce = 'current';
        self::assertFalse($service->shouldClosePreviousTab($attempt));
        $session->nonce = NULL;
        self::assertFalse($service->shouldClosePreviousTab($attempt));

        $session->nonce = 'old';
        $attempt->close_previous_requested_at = NULL;
        self::assertFalse($service->shouldClosePreviousTab($attempt));
    }
}
