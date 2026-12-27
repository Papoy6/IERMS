<?php

namespace App\Console\Commands;

use App\Models\Asesmen;
use App\Models\Instansi;
use App\Models\Notifikasi;
use App\Models\Periode;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class KirimPengingat extends Command
{
    protected $signature = 'ierms:pengingat {--hari=7 : Kirim pengingat untuk periode yang berakhir dalam sekian hari}';

    protected $description = 'Kirim pengingat tenggat ke Produsen Data yang asesmennya belum diajukan.';

    public function handle(): int
    {
        $hari = (int) $this->option('hari');
        $terkirim = 0;

        $periodes = Periode::where('status', 'buka')
            ->whereDate('tanggal_selesai', '>=', Carbon::today())
            ->whereDate('tanggal_selesai', '<=', Carbon::today()->addDays($hari))
            ->get();

        foreach ($periodes as $p) {
            $sisa = (int) Carbon::today()->diffInDays($p->tanggal_selesai->copy()->startOfDay());
            $judul = "Pengingat tenggat {$p->nama}";

            foreach (Instansi::all() as $instansi) {
                $asesmen = Asesmen::where('periode_id', $p->id)->where('instansi_id', $instansi->id)->first();
                if ($asesmen && $asesmen->status !== 'draft') {
                    continue;   // sudah diajukan
                }

                $users = User::where('is_active', true)->where('instansi_id', $instansi->id)
                    ->whereHas('role', fn ($r) => $r->where('kode', 'produsen_data'))->get();

                foreach ($users as $u) {
                    $sudah = Notifikasi::where('user_id', $u->id)->where('judul', $judul)->whereDate('created_at', Carbon::today())->exists();
                    if ($sudah) {
                        continue;
                    }
                    Notifier::kirim([$u], $judul,
                        "Periode berakhir {$sisa} hari lagi ({$p->tanggal_selesai->format('d M Y')}). Segera lengkapi dan ajukan asesmen.",
                        route('asesmen.index', [], false));
                    $terkirim++;
                }
            }
        }

        $this->info("{$terkirim} pengingat dikirim.");

        return self::SUCCESS;
    }
}
