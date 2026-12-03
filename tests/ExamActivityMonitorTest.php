<?php

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__) . '/application/libraries/Exam_attempt_service.php';

final class ExamActivityMonitorTest extends TestCase
{
    public function testMonitorByScheduleIncludesEligibleStudentsWhoHaveNotStarted(): void
    {
        $db = new ExamActivityMonitorFakeDb();
        $db->attempts = [
            (object) [
                'attempt_id' => 'att-1',
                'id_siswa' => 101,
                'id_jadwal' => 10,
                'status' => 'SUBMITTED',
                'started_at' => '2026-12-03 08:00:00',
                'deadline_at' => '2026-12-03 09:00:00',
                'session_deadline_at' => null,
                'submitted_at' => '2026-12-03 08:45:00',
                'kicked_at' => null,
                'extra_minutes' => 0,
                'extra_reason' => null,
                'last_heartbeat_at' => '2026-12-03 08:45:00',
                'seb_verified' => 1,
                'nis' => '1001',
                'nama' => 'Budi Santoso',
                'lama_ujian' => '00:45:00',
                'status_lama' => 2,
            ],
        ];
        $db->schedule = (object) [
            'id_jadwal' => 10,
            'id_bank' => 5,
            'id_jadwal_asal' => 0,
            'bank_kelas' => serialize([['kelas_id' => '12']]),
            'id_tp' => 1,
            'id_smt' => 1,
            'bank_jurusan_id' => 2,
            'bank_program_mak' => 'IPA',
        ];
        $db->makeupStudentIds = [(object) ['id_siswa' => 102]];
        $db->eligibleStudents = [
            (object) ['id_siswa' => 101, 'nis' => '1001', 'nama' => 'Budi Santoso', 'peminatan_id' => 2, 'program_mak' => 'IPA'],
            (object) ['id_siswa' => 102, 'nis' => '1002', 'nama' => 'Ani Wijaya', 'peminatan_id' => 2, 'program_mak' => 'IPA'],
            (object) ['id_siswa' => 103, 'nis' => '1003', 'nama' => 'Citra Lestari', 'peminatan_id' => 3, 'program_mak' => 'IPA'],
        ];

        $service = $this->service($db);
        $result = $service->monitorBySchedule(10);

        self::assertCount(2, $result);
        self::assertSame('Ani Wijaya', $result[0]['nama']);
        self::assertSame('NOT_STARTED', $result[0]['status']);
        self::assertNull($result[0]['attempt_id']);
        self::assertNull($result[0]['sisa_detik']);
        self::assertFalse($result[0]['online']);
        self::assertTrue($result[0]['susulan_terjadwal']);

        self::assertSame('Budi Santoso', $result[1]['nama']);
        self::assertSame('SUBMITTED', $result[1]['status']);
        self::assertSame('att-1', $result[1]['attempt_id']);
        self::assertFalse($result[1]['susulan_terjadwal']);
    }

    public function testMonitorByScheduleIncludesUnstartedMakeupStudentsOnMakeupSchedule(): void
    {
        $db = new ExamActivityMonitorFakeDb();
        $db->schedule = (object) [
            'id_jadwal' => 25,
            'id_bank' => 5,
            'id_jadwal_asal' => 10,
            'bank_kelas' => serialize([['kelas_id' => '12']]),
            'id_tp' => 1,
            'id_smt' => 1,
            'bank_jurusan_id' => 0,
            'bank_program_mak' => '',
        ];
        $db->makeupRoster = [
            (object) ['id_siswa' => 102, 'nis' => '1002', 'nama' => 'Ani Wijaya'],
        ];

        $service = $this->service($db);
        $result = $service->monitorBySchedule(25);

        self::assertCount(1, $result);
        self::assertSame('1002', $result[0]['nis']);
        self::assertSame('NOT_STARTED', $result[0]['status']);
        self::assertNull($result[0]['attempt_id']);
    }

    private function service(ExamActivityMonitorFakeDb $db): Exam_attempt_service
    {
        $reflection = new ReflectionClass(Exam_attempt_service::class);
        $service = $reflection->newInstanceWithoutConstructor();
        $ciProperty = $reflection->getProperty('ci');
        $ciProperty->setValue($service, (object) [
            'db' => $db,
            'session' => new class {
                public function userdata($key)
                {
                    return null;
                }
            },
        ]);
        return $service;
    }
}

final class ExamActivityMonitorFakeDb
{
    public $attempts = [];
    public $events = [];
    public $schedule = null;
    public $makeupStudentIds = [];
    public $eligibleStudents = [];
    public $makeupRoster = [];
    private $fromTable = '';

    public function field_exists($field, $table)
    {
        return true;
    }

    public function table_exists($table)
    {
        return true;
    }

    public function select($fields)
    {
        return $this;
    }

    public function from($table)
    {
        $this->fromTable = trim(explode(' ', $table)[0]);
        return $this;
    }

    public function join($table, $cond, $type = '')
    {
        return $this;
    }

    public function where($key, $val = null)
    {
        return $this;
    }

    public function where_in($key, $vals)
    {
        return $this;
    }

    public function group_start()
    {
        return $this;
    }

    public function or_where($key, $val = null, $escape = true)
    {
        return $this;
    }

    public function group_end()
    {
        return $this;
    }

    public function group_by($fields)
    {
        return $this;
    }

    public function order_by($field, $dir = '')
    {
        return $this;
    }

    public function get($table = '')
    {
        $target = $table !== '' ? trim(explode(' ', $table)[0]) : $this->fromTable;
        $this->fromTable = '';
        $rows = [];
        if ($target === 'cbt_exam_attempt') {
            $rows = $this->attempts;
        } elseif ($target === 'cbt_exam_event') {
            $rows = $this->events;
        } elseif ($target === 'cbt_jadwal') {
            $rows = $this->schedule ? [$this->schedule] : [];
        } elseif ($target === 'cbt_ujian_susulan') {
            $rows = ($this->schedule && !empty($this->schedule->id_jadwal_asal))
                ? $this->makeupRoster
                : $this->makeupStudentIds;
        } elseif ($target === 'kelas_siswa') {
            $rows = $this->eligibleStudents;
        }
        $single = $this->schedule;
        return new class($rows, $single) {
            private $rows;
            public function __construct($rows)
            {
                $this->rows = $rows;
            }
            public function result()
            {
                return $this->rows;
            }
            public function row()
            {
                return $this->rows[0] ?? null;
            }
        };
    }
}
