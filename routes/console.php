<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('test:bancos', function () {
    $this->info("ASIENTO SIC:");
    print_r((array) DB::connection('sqlsrv')->selectOne("SELECT TOP 1 * FROM V_ASIENTO_SIC"));
    $this->info("OSIRIS BANCO:");
    print_r((array) DB::connection('sqlsrv')->selectOne("SELECT TOP 1 * FROM V_OSIRIS_BANCO"));
});
