<?php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEticketSeat extends Migration
{
    public function up()
    {
        // CREATE TABLE IF NOT EXISTS tidak memperbarui tabel dari versi TIKETIN lama.
        if (!$this->db->fieldExists('seat_id', 'etickets')) {
            $this->forge->addColumn('etickets', [
                'seat_id' => ['type' => 'INT', 'null' => true, 'default' => null],
            ]);
            $this->db->resetDataCache();
        }
    }

    public function down()
    {
        throw new \RuntimeException('Kolom seat_id dipertahankan agar data kursi e-ticket tidak hilang.');
    }
}
