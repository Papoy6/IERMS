<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Periode;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class TutupPeriode extends Command
{
    protected $signature = 'ierms:tutup-periode';

    protected $description = 'Tutup otomatis periode yang tanggal selesainya sudah lewat.';

    public function handle(): int
    {
        $periodes = Periode::where('status', 'buka')->whereDate('tanggal_selesai', '<', Carbon::today())->get();

        foreach ($periodes as $p) {
            $p->update(['status' => 'tutup']);
            AuditLog::catat('periode_ditutup_otomatis', $p);
        }

        $this->info($periodes->count().' periode ditutup.');

        return self::SUCCESS;
    }
}
