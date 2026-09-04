@echo off
REM ==============================================================================
REM EJECUTOR DE AUDITORIA DIARIA DE RECIBOS POR HONORARIOS (SUNAT vs OSIRIS)
REM Programado para ejecutarse diariamente a las 17:00 hrs
REM ==============================================================================

cd /d "c:\laragon\www\meta"

echo ------------------------------------------------------------------------------ >> storage\logs\auditoria_rh_diario.log
echo [INICIO DE PROCESO] %DATE% %TIME% >> storage\logs\auditoria_rh_diario.log

"C:\laragon\bin\php\php-7.1.30-Win32-VC14-x64\php.exe" artisan rh:auditar-diario >> storage\logs\auditoria_rh_diario.log 2>&1

echo [FIN DE PROCESO] %DATE% %TIME% >> storage\logs\auditoria_rh_diario.log
echo ------------------------------------------------------------------------------ >> storage\logs\auditoria_rh_diario.log
