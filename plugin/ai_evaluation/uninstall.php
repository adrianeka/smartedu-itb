<?php
/* For licensing terms, see /license.txt */

// Hanya hapus tabel queue, extra field dibiarkan agar data soal tidak hilang
$tbl = Database::get_main_table('ai_evaluation_queue');
Database::query("DROP TABLE IF EXISTS $tbl");
