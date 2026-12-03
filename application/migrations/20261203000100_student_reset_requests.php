<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Student_reset_requests extends CI_Migration
{
    public function up()
    {
        if (!$this->db->field_exists('reset_requested_at', 'master_siswa')) {
            if (!$this->db->query('ALTER TABLE master_siswa
                ADD COLUMN reset_requested_at DATETIME NULL DEFAULT NULL,
                ADD COLUMN reset_request_reason VARCHAR(255) NULL DEFAULT NULL,
                ALGORITHM=INPLACE, LOCK=NONE')) {
                throw new RuntimeException('Kolom permintaan reset siswa gagal dibuat.');
            }
            unset($this->db->data_cache['field_names']['master_siswa']);
        }
    }

    public function down()
    {
        if ($this->db->field_exists('reset_requested_at', 'master_siswa')) {
            $this->dbforge->drop_column('master_siswa', 'reset_requested_at');
        }
        if ($this->db->field_exists('reset_request_reason', 'master_siswa')) {
            $this->dbforge->drop_column('master_siswa', 'reset_request_reason');
        }
    }
}
