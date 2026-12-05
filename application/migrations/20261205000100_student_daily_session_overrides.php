<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Student_daily_session_overrides extends CI_Migration
{
    public function up()
    {
        $created = $this->db->query('CREATE TABLE IF NOT EXISTS cbt_sesi_siswa_harian (
            id_siswa INT NOT NULL,
            tanggal DATE NOT NULL,
            id_tp INT NOT NULL,
            id_smt INT NOT NULL,
            id_sesi INT NOT NULL,
            alasan VARCHAR(255) NOT NULL DEFAULT \'\',
            dibuat_oleh INT NOT NULL DEFAULT 0,
            diperbarui_at DATETIME NOT NULL,
            PRIMARY KEY (id_siswa, tanggal, id_tp, id_smt),
            KEY idx_sesi_harian_tanggal (tanggal, id_tp, id_smt, id_sesi),
            CONSTRAINT fk_sesi_harian_siswa FOREIGN KEY (id_siswa)
                REFERENCES master_siswa (id_siswa) ON DELETE CASCADE,
            CONSTRAINT fk_sesi_harian_sesi FOREIGN KEY (id_sesi)
                REFERENCES cbt_sesi (id_sesi)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        if (!$created) {
            throw new RuntimeException('Tabel pindah sesi harian siswa gagal dibuat.');
        }
    }

    public function down()
    {
        $this->dbforge->drop_table('cbt_sesi_siswa_harian', TRUE);
    }
}
