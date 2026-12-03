<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Exam_makeups extends CI_Migration
{
    public function up()
    {
        if (!$this->db->field_exists('id_jadwal_asal', 'cbt_jadwal')
            && !$this->db->query('ALTER TABLE cbt_jadwal
                ADD COLUMN id_jadwal_asal INT NOT NULL DEFAULT 0,
                DROP INDEX uq_jadwal_bank_jenis,
                ADD UNIQUE KEY uq_jadwal_bank_jenis_asal (id_bank, id_jenis, id_jadwal_asal),
                ALGORITHM=INPLACE, LOCK=NONE')) {
            throw new RuntimeException('Kolom jadwal susulan gagal dibuat.');
        }
        unset($this->db->data_cache['field_names']['cbt_jadwal']);
        if (!$this->db->query('CREATE TABLE IF NOT EXISTS cbt_ujian_susulan (
            id_jadwal INT NOT NULL,
            id_siswa INT NOT NULL,
            id_sesi INT NOT NULL,
            tanggal DATE NOT NULL,
            alasan VARCHAR(500) NOT NULL,
            dibuat_oleh INT NOT NULL,
            diperbarui_at DATETIME NOT NULL,
            PRIMARY KEY (id_jadwal, id_siswa),
            KEY idx_susulan_siswa (id_siswa, tanggal),
            CONSTRAINT fk_susulan_jadwal FOREIGN KEY (id_jadwal)
                REFERENCES cbt_jadwal (id_jadwal) ON DELETE CASCADE,
            CONSTRAINT fk_susulan_siswa FOREIGN KEY (id_siswa) REFERENCES master_siswa (id_siswa),
            CONSTRAINT fk_susulan_sesi FOREIGN KEY (id_sesi) REFERENCES cbt_sesi (id_sesi)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')) {
            throw new RuntimeException('Tabel peserta susulan gagal dibuat.');
        }
    }

    public function down()
    {
        if ($this->db->where('id_jadwal_asal >', 0)->count_all_results('cbt_jadwal')) {
            throw new RuntimeException('Jadwal susulan masih digunakan.');
        }
        $this->dbforge->drop_table('cbt_ujian_susulan', TRUE);
        if (!$this->db->query('ALTER TABLE cbt_jadwal DROP INDEX uq_jadwal_bank_jenis_asal,
            DROP COLUMN id_jadwal_asal, ADD UNIQUE KEY uq_jadwal_bank_jenis (id_bank, id_jenis)')) {
            throw new RuntimeException('Indeks jadwal asal gagal dipulihkan.');
        }
    }
}
