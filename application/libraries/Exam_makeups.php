<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Exam_makeups
{
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    public function ready()
    {
        return $this->ci->db->table_exists('cbt_ujian_susulan');
    }

    private function assignments()
    {
        return $this->ci->db
            ->select('u.*, j.id_jadwal_asal, j.durasi_ujian, j.status AS jadwal_aktif,
                s.nama_sesi, s.aktif, s.waktu_mulai, s.waktu_akhir,
                m.nama_mapel, b.bank_kode, d.status AS status_durasi')
            ->from('cbt_ujian_susulan u')
            ->join('cbt_jadwal j', 'j.id_jadwal = u.id_jadwal')
            ->join('cbt_sesi s', 's.id_sesi = u.id_sesi')
            ->join('cbt_bank_soal b', 'b.id_bank = j.id_bank')
            ->join('master_mapel m', 'm.id_mapel = b.bank_mapel_id', 'left')
            ->join('cbt_durasi_siswa d', 'd.id_jadwal = u.id_jadwal AND d.id_siswa = u.id_siswa', 'left');
    }

    public function forStudent($studentId, $year, $semester)
    {
        return $this->ready() ? $this->assignments()
            ->where(['u.id_siswa' => $studentId, 'j.id_tp' => $year, 'j.id_smt' => $semester])
            ->order_by('u.tanggal, s.waktu_mulai')->get()->result() : [];
    }

    public function assignment($studentId, $scheduleId)
    {
        return $this->ready() ? $this->assignments()
            ->where(['u.id_siswa' => $studentId, 'u.id_jadwal' => $scheduleId])->get()->row() : NULL;
    }

    public function assignedFrom($studentId, $sourceId)
    {
        return $this->ready() && (bool) $this->ci->db->from('cbt_ujian_susulan u')
            ->join('cbt_jadwal j', 'j.id_jadwal = u.id_jadwal')
            ->where(['u.id_siswa' => $studentId, 'j.id_jadwal_asal' => $sourceId])
            ->count_all_results();
    }

    public function scheduleIds()
    {
        return $this->ready() ? array_column($this->ci->db->select('id_jadwal')
            ->where('id_jadwal_asal >', 0)->get('cbt_jadwal')->result_array(), 'id_jadwal') : [];
    }

    public function forSchedule($scheduleId)
    {
        return $this->ready() ? $this->assignments()
            ->select('p.nis, p.nama')
            ->join('master_siswa p', 'p.id_siswa = u.id_siswa')
            ->where('u.id_jadwal', $scheduleId)->order_by('u.tanggal, s.waktu_mulai, p.nama')->get()->result() : [];
    }

    public static function window($assignment, DateTimeImmutable $now)
    {
        $zone = new DateTimeZone('Asia/Jakarta');
        $start = new DateTimeImmutable($assignment->tanggal . ' ' . $assignment->waktu_mulai, $zone);
        $end = new DateTimeImmutable($assignment->tanggal . ' ' . $assignment->waktu_akhir, $zone);
        if ($now >= $end) {
            return ['Sesi susulan sudah berakhir.', NULL];
        }
        if ($now < $start) {
            return ['Susulan dibuka ' . $start->format('d/m/Y H:i') . ' WIB.', NULL];
        }
        if ((int) $assignment->aktif !== 1 || (int) $assignment->jadwal_aktif !== 1) {
            return ['Sesi susulan belum diaktifkan proktor.', NULL];
        }
        return [NULL, $end->getTimestamp()];
    }

    public function assign(int $sourceId, int $studentId, int $sessionId, string $date, string $reason, int $operator)
    {
        $now = Exam_schedule_slots::now();
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $now->getTimezone());
        $db = $this->ci->db;
        if (!$this->ready()) {
            throw new DomainException('Migrasi Ujian Susulan perlu dijalankan.');
        }
        if (!$sourceId || !$studentId || !$sessionId || !$parsed || $parsed->format('Y-m-d') !== $date
            || $date < $now->format('Y-m-d') || $reason === '' || mb_strlen($reason) > 500) {
            throw new DomainException('Lengkapi siswa, tanggal, sesi, dan alasan maksimal 500 karakter.');
        }
        if (!$db->trans_begin()) {
            throw new RuntimeException('Penempatan susulan gagal disimpan.');
        }
        try {
            $source = $db->query('SELECT * FROM cbt_jadwal WHERE id_jadwal = ? FOR UPDATE', [$sourceId]);
            $source = $source ? $source->row() : NULL;
            if (!$source || (int) $source->id_jadwal_asal !== 0 || $date < $source->tgl_mulai) {
                throw new DomainException('Pilih jadwal asal yang valid dan tanggal susulan yang sesuai.');
            }
            if (!$db->get_where('master_tp', ['id_tp' => $source->id_tp, 'active' => 1])->num_rows()
                || !$db->get_where('master_smt', ['id_smt' => $source->id_smt, 'active' => 1])->num_rows()) {
                throw new DomainException('Pilih jadwal asal pada periode aktif.');
            }
            if (!$db->get_where('cbt_bank_soal', ['id_bank' => $source->id_bank, 'status' => 1, 'status_soal' => 1])->num_rows()) {
                throw new DomainException('Bank soal ujian asal belum aktif atau belum siap.');
            }
            $session = $db->get_where('cbt_sesi', ['id_sesi' => $sessionId])->row();
            if (!$session || $session->waktu_mulai >= $session->waktu_akhir
                || new DateTimeImmutable($date . ' ' . $session->waktu_akhir, $now->getTimezone()) <= $now) {
                throw new DomainException('Pilih sesi dengan jam akhir yang masih tersedia.');
            }
            $this->ci->load->library(['Student_exam_eligibility', 'Exam_attempt_service']);
            list($eligible, $reasonDenied) = $this->ci->student_exam_eligibility->check($studentId, $sourceId);
            if (!$eligible) {
                throw new DomainException($reasonDenied);
            }
            if (!$this->ci->exam_attempt_service->lockQuestionMapping($studentId, $sourceId, $source->id_bank)) {
                throw new DomainException('Ujian asal sedang diproses. Coba lagi.');
            }
            $scope = ['id_siswa' => $studentId, 'id_jadwal' => $sourceId];
            $durationResult = $db->query('SELECT status FROM cbt_durasi_siswa WHERE id_siswa = ? AND id_jadwal = ? FOR UPDATE', [$studentId, $sourceId]);
            $attemptResult = $db->query('SELECT status, kicked_at, deadline_at, session_deadline_at
                FROM cbt_exam_attempt WHERE id_siswa = ? AND id_jadwal = ? FOR UPDATE', [$studentId, $sourceId]);
            if (!$durationResult || !$attemptResult) {
                throw new RuntimeException('Riwayat ujian asal gagal diperiksa.');
            }
            $duration = $durationResult->row();
            $original = $attemptResult->row();
            if ($original && $original->status === 'IN_PROGRESS' && !$original->kicked_at
                && min(strtotime($original->deadline_at), strtotime($original->session_deadline_at ?: $original->deadline_at)) > $now->getTimestamp()) {
                throw new DomainException('Ujian asal masih berjalan. Tunggu sampai waktu habis atau hentikan sesi asal jika diperlukan.');
            }
            if (($original && $original->status === 'SUBMITTED') || (int) ($duration->status ?? 0) === 2) {
                $questionCounts = $db->select("COUNT(*) AS total,
                    COUNT(CASE WHEN TRIM(COALESCE(jawaban_siswa, '')) <> '' THEN 1 END) AS terjawab", FALSE)
                    ->get_where('cbt_soal_siswa', $scope);
                if (!$questionCounts) {
                    throw new RuntimeException('Jawaban ujian asal gagal diperiksa.');
                }
                $counts = $questionCounts->row();
                if ((int) $counts->total > 0 && (int) $counts->terjawab === (int) $counts->total) {
                    throw new DomainException('Peserta sudah mengumpulkan ujian asal dengan semua soal terjawab.');
                }
            }
            $makeup = $db->get_where('cbt_jadwal', ['id_jadwal_asal' => $sourceId])->row();
            if ($makeup) {
                $scheduleId = (int) $makeup->id_jadwal;
                if (!$this->ci->exam_attempt_service->lockQuestionMapping($studentId, $scheduleId, $source->id_bank)) {
                    throw new DomainException('Ujian susulan sedang diproses. Coba lagi.');
                }
                $started = $db->query('SELECT id_durasi FROM cbt_durasi_siswa
                    WHERE id_siswa = ? AND id_jadwal = ? FOR UPDATE', [$studentId, $scheduleId]);
                if (!$started) {
                    throw new RuntimeException('Status susulan gagal diperiksa.');
                }
                if ($started->num_rows()) {
                    throw new DomainException('Peserta sudah memulai ujian susulan.');
                }
                $saved = $db->where('id_jadwal', $scheduleId)->update('cbt_jadwal', [
                    'tgl_mulai' => min($date, $makeup->tgl_mulai),
                    'tgl_selesai' => max($date, $makeup->tgl_selesai),
                ]);
            } else {
                $schedule = (array) $source;
                unset($schedule['id_jadwal']);
                $saved = $db->insert('cbt_jadwal', array_replace($schedule, [
                    'id_jadwal_asal' => $sourceId, 'tgl_mulai' => $date, 'tgl_selesai' => $date,
                    'status' => 1, 'ulang' => 0, 'rekap' => 0, 'time_create' => $now->format('Y-m-d H:i:s'),
                ]));
                $scheduleId = (int) $db->insert_id();
            }
            if (!$saved || !$scheduleId || !$db->replace('cbt_ujian_susulan', [
                'id_jadwal' => $scheduleId, 'id_siswa' => $studentId, 'id_sesi' => $sessionId,
                'tanggal' => $date, 'alasan' => $reason, 'dibuat_oleh' => $operator,
                'diperbarui_at' => $now->format('Y-m-d H:i:s'),
            ]) || !$db->trans_status() || !$db->trans_commit()) {
                throw new RuntimeException('Penempatan susulan gagal disimpan.');
            }
            return $scheduleId;
        } catch (Throwable $error) {
            $db->trans_rollback();
            throw $error;
        }
    }
}
