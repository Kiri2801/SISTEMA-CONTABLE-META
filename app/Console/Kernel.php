<?php

namespace App\Console;


use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Console\Commands\RecalcularKardexCosto;
use App\Console\Commands\DescargarReporteCostoCommand;
use App\Console\Commands\DescargarReporteValidacionCommand;
use App\Console\Commands\DescargarReporteCostoDetalleCommand;
use App\Console\Commands\DescargarReporteEcuacionCostoCommand;
use App\Console\Commands\DescargarReporteKardexCommand;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        RecalcularKardexCosto::class,
        DescargarReporteCostoCommand::class,
        DescargarReporteValidacionCommand::class,
        DescargarReporteCostoDetalleCommand::class,
        DescargarReporteEcuacionCostoCommand::class,
        DescargarReporteKardexCommand::class,
        \App\Console\Commands\AuditarRHDiario::class,
        \App\Console\Commands\GenerarAsientosLiquidacionesCommand::class,
        \App\Console\Commands\AuditarCuadreEstadosFinancierosCommand::class,
        \App\Console\Commands\GenerarAsientosRetencionesCommand::class,
        \App\Console\Commands\ProcesarKardexFondoCommand::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('rh:auditar-diario')->dailyAt('17:00');
        $schedule->command('finanzas:auditar-cuadre')->dailyAt('06:00');
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        require base_path('routes/console.php');
    }
}
