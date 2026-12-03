<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/application/libraries/Exam_makeups.php';

final class ExamMakeupsTest extends TestCase
{
    public function testOpeningAndClosingUseTheAssignedDateAndWib(): void
    {
        $assignment = $this->assignment();
        [$before, $noDeadline] = Exam_makeups::window($assignment, new DateTimeImmutable('2026-11-28T02:14:59Z'));
        self::assertSame('Susulan dibuka 28/11/2026 09:15 WIB.', $before);
        self::assertNull($noDeadline);

        [$available, $deadline] = Exam_makeups::window($assignment, new DateTimeImmutable('2026-11-28T02:15:00Z'));
        self::assertNull($available);
        self::assertSame((new DateTimeImmutable('2026-11-28T04:15:00Z'))->getTimestamp(), $deadline);

        self::assertSame(['Sesi susulan sudah berakhir.', null],
            Exam_makeups::window($assignment, new DateTimeImmutable('2026-11-28T04:15:00Z')));
    }

    public function testDisabledScheduleOrSessionDoesNotAdmitNewAttempts(): void
    {
        $during = new DateTimeImmutable('2026-11-28T03:00:00Z');
        foreach (['aktif', 'jadwal_aktif'] as $flag) {
            $assignment = $this->assignment();
            $assignment->{$flag} = 0;
            self::assertSame(['Sesi susulan belum diaktifkan proktor.', null],
                Exam_makeups::window($assignment, $during));
        }
    }

    private function assignment(): object
    {
        return (object) [
            'tanggal' => '2026-11-28',
            'waktu_mulai' => '09:15:00',
            'waktu_akhir' => '11:15:00',
            'aktif' => 1,
            'jadwal_aktif' => 1,
        ];
    }
}
