<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Close_previous_exam_tab extends CI_Migration
{
    public function up()
    {
        if (!$this->db->field_exists('close_previous_requested_at', 'cbt_exam_attempt')
            && !$this->db->query('ALTER TABLE cbt_exam_attempt
                ADD COLUMN close_previous_requested_at DATETIME NULL,
                ALGORITHM=INPLACE, LOCK=NONE')) {
            throw new RuntimeException('Kolom perintah tutup halaman lama gagal dibuat.');
        }
        unset($this->db->data_cache['field_names']['cbt_exam_attempt']);
    }

    public function down()
    {
        $this->dbforge->drop_column('cbt_exam_attempt', 'close_previous_requested_at');
    }
}
