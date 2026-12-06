<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:limpiar', function () {
    DB::transaction(function () {
        DB::table('reservas')->delete();
        DB::table('participantes')->delete();
        DB::table('solicitudes')->delete();
        DB::table('sessions')->delete();
        DB::table('password_reset_tokens')->delete();
        DB::table('users')->where('rol', '!=', 'admin')->delete();


        $tablas = ['solicitudes', 'reservas', 'participantes'];
        foreach ($tablas as $tabla) {
            DB::statement("DELETE FROM sqlite_sequence WHERE name = ?", [$tabla]);
        }

        $adminId = (int) DB::table('users')->where('rol', 'admin')->value('id');
        DB::statement("DELETE FROM sqlite_sequence WHERE name = 'users'");
        DB::statement("INSERT INTO sqlite_sequence (name, seq) VALUES ('users', ?)", [$adminId]);
    });

    $dir = storage_path('app/private/comprobantes');
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') ?: [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }

    $this->info('Base limpiada. Solo queda admin (admin/1234). IDs reiniciados.');
})->purpose('Deja la base como nueva (solo admin, sin solicitudes/reservas/participantes)');
