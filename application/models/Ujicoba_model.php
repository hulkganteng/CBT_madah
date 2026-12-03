<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'libraries/Student_exam_filter.php';

class Ujicoba_model extends CI_Model
{
    private const QUESTION_LIMITS = [
        1 => 'tampil_pg', 2 => 'tampil_kompleks', 4 => 'tampil_isian', 5 => 'tampil_esai', 6 => 'tampil_bs',
    ];

    public function getBankList($id_tp, $id_smt, $siswa)
    {
        $banks = $this->practiceBanks($id_tp, $id_smt)->order_by('m.nama_mapel')->get()->result();
        $result = [];
        foreach ($banks as $bank) {
            if (!$this->bankAccessible($bank, $siswa)) {
                continue;
            }
            $bank->jml_soal = count($this->getSoalList($bank));
            if ($bank->jml_soal > 0) {
                $result[] = $bank;
            }
        }
        return $result;
    }

    private function bankAccessible($bank, $siswa)
    {
        if (empty($siswa->id_kelas) || (int) $bank->bank_level !== (int) $siswa->level_id
            || (!in_array((string) $bank->soal_agama, ['-', '0'], TRUE) && $bank->soal_agama != $siswa->agama)) {
            return FALSE;
        }
        $classes = @unserialize((string) $bank->bank_kelas, ['allowed_classes' => FALSE]);
        if (!is_array($classes) || !in_array((int) $siswa->id_kelas, array_map('intval', array_column($classes, 'kelas_id')), TRUE)) {
            return FALSE;
        }
        list($eligible) = Student_exam_filter::matches($siswa->peminatan_id ?? NULL, $siswa->program_mak ?? NULL,
            $bank->bank_jurusan_id, $bank->bank_program_mak);
        return $eligible;
    }

    private function practiceBanks($year, $semester)
    {
        return $this->db->select('b.*, m.nama_mapel, j.nama_jenis')
            ->from('cbt_bank_soal b')
            ->join('master_mapel m', 'm.id_mapel = b.bank_mapel_id', 'left')
            ->join('cbt_jenis j', 'j.id_jenis = b.bank_jenis_id', 'left')
            ->where(['b.id_tp' => $year, 'b.id_smt' => $semester, 'b.status' => 1, 'b.status_soal' => 1])
            ->where('NOT EXISTS (SELECT 1 FROM cbt_jadwal jadwal WHERE jadwal.id_bank = b.id_bank)', NULL, FALSE);
    }

    public function getBank($id_bank, $year, $semester, $siswa)
    {
        $bank = $this->practiceBanks($year, $semester)->where('b.id_bank', $id_bank)->get()->row();
        return $bank && $this->bankAccessible($bank, $siswa) ? $bank : NULL;
    }

    public function getSoalList($bank)
    {
        $rows = $this->db->select('id_soal, nomor_soal, jenis')
            ->from('cbt_soal')
            ->where(['bank_id' => $bank->id_bank, 'tampilkan' => 1])
            ->where_in('jenis', array_keys(self::QUESTION_LIMITS))
            ->order_by('nomor_soal', 'ASC')
            ->order_by('id_soal', 'ASC')
            ->get()->result();

        $counts = array_fill_keys(array_keys(self::QUESTION_LIMITS), 0);
        $selected = [];
        foreach ($rows as $row) {
            $type = (int) $row->jenis;
            if ($counts[$type] < (int) $bank->{self::QUESTION_LIMITS[$type]}) {
                $selected[] = $row;
                $counts[$type]++;
            }
        }
        return $selected;
    }

    public function getSoalById($id_bank, $id_soal)
    {
        return $this->db->get_where('cbt_soal', ['id_soal' => $id_soal, 'bank_id' => $id_bank, 'tampilkan' => 1])->row();
    }

    public function hitungNilai($bank, $answers)
    {
        $ids = array_column($this->getSoalList($bank), 'id_soal');
        $soals = $ids ? $this->db->select('id_soal, jenis, jawaban')
            ->from('cbt_soal')
            ->where(['bank_id' => $bank->id_bank, 'tampilkan' => 1])
            ->where_in('id_soal', $ids)
            ->get()->result() : [];

        $benar = 0;
        $total = 0;

        foreach ($soals as $soal) {
            $total++;
            $jawaban = isset($answers[$soal->id_soal]) ? $answers[$soal->id_soal] : '';
            if ($this->isCorrect($soal, $jawaban)) {
                $benar++;
            }
        }

        $salah = $total - $benar;
        $nilai = $total > 0 ? round(($benar / $total) * 100) : 0;

        return ['benar' => $benar, 'salah' => $salah, 'total' => $total, 'nilai' => $nilai];
    }

    private function isCorrect($soal, $jawabanSiswa)
    {
        $jenis = (int)$soal->jenis;
        $kunci = $soal->jawaban;

        if ($jenis === 1 || $jenis === 6) {
            return is_string($jawabanSiswa) && trim($jawabanSiswa) !== ''
                && strcasecmp(trim((string) $kunci), trim($jawabanSiswa)) === 0;
        }

        if ($jenis === 2) {
            $kunciArr = @unserialize((string) $kunci, ['allowed_classes' => FALSE]);
            if (!is_array($kunciArr)) return false;
            $kunciArr = array_map('strtoupper', array_map('trim', $kunciArr));
            sort($kunciArr);

            $jawaban = is_array($jawabanSiswa) ? $jawabanSiswa : [$jawabanSiswa];
            if (array_filter($jawaban, 'is_string') !== $jawaban) {
                return FALSE;
            }
            $jawaban = array_map('strtoupper', array_map('trim', $jawaban));
            sort($jawaban);

            return $kunciArr === $jawaban;
        }

        if ($jenis === 4 || $jenis === 5) {
            return is_string($jawabanSiswa) && $this->normalize($jawabanSiswa) !== ''
                && $this->normalize($kunci) === $this->normalize($jawabanSiswa);
        }

        return false;
    }

    private function normalize($s)
    {
        $s = trim(html_entity_decode(strip_tags((string)$s), ENT_QUOTES, 'UTF-8'));
        $s = preg_replace('/\s+/u', ' ', $s);
        return mb_strtolower($s, 'UTF-8');
    }
}
