<?php
use PHPUnit\Framework\TestCase;

/**
 * Verifikasi perbaikan bug tombol Reset Login siswa dan alur permintaan reset ke admin.
 */
class StudentResetRequestTest extends TestCase
{
    public function testUsersModelChecksExamLockAndResetRequestForResetButton()
    {
        $source = file_get_contents(__DIR__ . '/../application/models/Users_model.php');
        $this->assertStringContainsString('exam_locked_at IS NOT NULL', $source);
        $this->assertStringContainsString('reset_requested_at IS NOT NULL', $source);
        $this->assertStringContainsString('countPendingResetRequests', $source);
    }

    public function testExamAttemptServiceClearsResetRequestOnUnlockAndSupportsRequest()
    {
        $source = file_get_contents(__DIR__ . '/../application/libraries/Exam_attempt_service.php');
        $this->assertStringContainsString("['reset_requested_at'] = NULL", $source);
        $this->assertStringContainsString("['reset_request_reason'] = NULL", $source);
        $this->assertStringContainsString('function requestStudentReset', $source);
    }

    public function testAuthControllerAndStudentLoginViewExposeResetRequest()
    {
        $auth = file_get_contents(__DIR__ . '/../application/controllers/Auth.php');
        $view = file_get_contents(__DIR__ . '/../application/views/auth/login_siswa.php');
        $adminView = file_get_contents(__DIR__ . '/../application/views/users/siswa/data.php');

        $this->assertStringContainsString('function request_reset', $auth);
        $this->assertStringContainsString('auth/request_reset', $view);
        $this->assertStringContainsString('resetRequestBox', $view);
        $this->assertStringContainsString('pending-reset-alert', $adminView);
        $this->assertStringContainsString('Minta Reset', $adminView);
    }
}
