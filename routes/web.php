<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/********************** USUARIOS *************************/
// header('Access-Control-Allow-Origin:  *');
// header('Access-Control-Allow-Methods:  POST, GET, OPTIONS, PUT, DELETE');
// header('Access-Control-Allow-Headers: *');

Route::group(['middleware' => ['guestaw']], function () {

    Route::any('/', 'UserController@actionLogin');
    Route::any('/login', 'UserController@actionLogin');
    Route::any('/acceso', 'UserController@actionAcceso');
    Route::any('/accesobienvenido/{idempresa}', 'UserController@actionAccesoBienvenido');

});

Route::get('/cerrarsession', 'UserController@actionCerrarSesion');
Route::get('/cambiarperfil', 'UserController@actionCambiarPerfil');

Route::get('/migrar-ventas', 'MigrarVentaController@actionMigrarVentas');
Route::get('/migrar-ventas-empresas', 'MigrarVentaController@actionMigrarVentasEmpresas');
Route::get('/migrar-ventas-comercial', 'MigrarVentaComercialController@actionMigrarVentasComercial');
Route::get('/migrar-ventas-internacional', 'MigrarVentaInternacionalController@actionMigrarVentasInternacional');
Route::get('/migrar-compras', 'MigrarCompraController@actionMigrarCompras');
Route::get('/migrar-liquidacion-compras', 'MigrarCompraController@actionMigrarLiquidacionCompras');//LIQUIDACIONES
Route::get('/migrar-recibo-honorario', 'MigrarReciboHonorarioController@actionMigrarReciboHonorario'); //LIQUIDACIONES
Route::get('/migrar-total-ceros', 'MigrarVentaController@actionMigrarTotalCeros');
Route::get('/actualizar-tipo-cambio-sbs', 'TipoCambioController@actionActualizarTipoCambio');
Route::get('/actualizar-correlativo-asiento', 'AsientoCorrelativoController@actionActualizarCorrelativo');
Route::get('/actualizar-tipo-cambio', 'TipoCambioController@actionActualizarTipoCambioNormal');

Route::group(['middleware' => ['authaw']], function () {

    Route::get('/bienvenido', 'UserController@actionBienvenido');
    Route::any('/ajax-observaciones-asiento', 'UserController@actionAjaxListarObservacionesAsiento');

    Route::any('/gestion-import-excel/{idopcion}', 'ImportExcelController@actionGestionImportExcel');
    Route::post('/gestion-import-excel/{idopcion}/import', 'ImportExcelController@actionImportExcel');
    Route::post('/gestion-import-excel/{idopcion}/validate', 'ImportExcelController@actionValidateExcel');
    Route::post('/ajax-listar-archivo-autoservicio', 'ImportExcelController@actionAjaxListarArchivoAutoservicio');
    Route::post('/descargar-reporte-refuerzo/{idopcion}', 'ImportExcelController@actionDescargarReporteRefuerzo');

    /*
    Route::get('/import_excel', 'ImportExcelController@index');
    Route::post('/import-excel/import/{autoservicio}/{fecha}', 'ImportExcelController@import');
    Route::post('/import-excel/validate', 'ImportExcelController@period_validation');
    */

    //GESTION DE USUARIOS
    Route::any('/gestion-de-usuarios/{idopcion}', 'UserController@actionListarUsuarios');
    Route::any('/agregar-usuario/{idopcion}', 'UserController@actionAgregarUsuario');
    Route::any('/modificar-usuario/{idopcion}/{idusuario}', 'UserController@actionModificarUsuario');
    Route::any('/ajax-activar-perfiles', 'UserController@actionAjaxActivarPerfiles');

    Route::any('/gestion-de-roles/{idopcion}', 'UserController@actionListarRoles');
    Route::any('/agregar-rol/{idopcion}', 'UserController@actionAgregarRol');
    Route::any('/modificar-rol/{idopcion}/{idrol}', 'UserController@actionModificarRol');

    Route::any('/gestion-de-permisos/{idopcion}', 'UserController@actionListarPermisos');
    Route::any('/ajax-listado-de-opciones', 'UserController@actionAjaxListarOpciones');
    Route::any('/ajax-activar-permisos', 'UserController@actionAjaxActivarPermisos');

    Route::any('/ajax-listado-de-migracion-segunda-ventaopciones', 'UserController@actionAjaxListarOpciones');
    Route::any('/pruebitaexcel', 'ReporteController@actionAjaxPruebitaExcel');

    Route::any('/gestion-plan-contable/{idopcion}', 'PlanContableController@actionListarPlanContable');
    Route::any('/ajax-plan-contable', 'PlanContableController@actionAjaxListarPlanContable');
    Route::any('/descargar-plan-contable', 'PlanContableController@actionPlanContableExcel');
    Route::any('/ajax-modal-configuracion-plan-contable', 'PlanContableController@actionAjaxConfiguracionPlanContable');
    Route::any('/ajax-modal-configuracion-plan-contable-fijo', 'PlanContableController@actionAjaxConfiguracionPlanContableFijo');
    Route::any('/guardar-configuracion-cuenta-contable/{idopcion}', 'PlanContableController@actionGuardarConfiguracionPlanContable');
    Route::any('/ajax-combo-cuentacontable-xnivel', 'PlanContableController@actionAjaxComboCuentaContableNivel');
    Route::any('/guardar-compras-cuenta-contable/{idopcion}', 'PlanContableController@actionGuardarComprasPlanContable');

    Route::any('/gestion-segunda-ventas/{idopcion}', 'SegundaVentaController@actionListarSegundaVenta');
    Route::any('/ajax-segunda-ventas', 'SegundaVentaController@actionAjaxSegundaVenta');
    Route::any('/ajax-modal-configuracion-segunda-venta', 'SegundaVentaController@actionAjaxModalConfiguracionSV');
    Route::any('/guardar-configuracio-segunda-venta/{idopcion}', 'SegundaVentaController@actionGuardarConfiguracionSV');

    Route::any('/migracion-segunda-venta/{idopcion}', 'ReporteVentasController@actionListarVentasRecalcular');
    Route::any('/migracion-compras/{idopcion}', 'ComprasController@actionListarComprasRecalcular');

    Route::any('/gestion-asiento-modelo/{idopcion}', 'AsientoModeloController@actionListarAsientoModelo');
    Route::any('/ajax-asiento-modelo', 'AsientoModeloController@actionAjaxListarAsientoModelo');
    Route::any('/agregar-asiento-modelo/{idopcion}', 'AsientoModeloController@actionAgregarAsientoModelo');
    Route::any('/modificar-asiento-modelo/{idopcion}/{idasientomodelo}', 'AsientoModeloController@actionModificarAsientoModelo');
    Route::any('/configurar-asiento-modelo/{idopcion}/{idasientomodelo}', 'AsientoModeloController@actionConfigurarAsientoModelo');

    // Modelo Registro
    Route::any('/modelo-registro/{idopcion}', 'ModeloRegistroController@actionListarModeloRegistro');
    Route::any('/agregar-modelo-registro/{idopcion}', 'ModeloRegistroController@actionAgregarModeloRegistro');
    Route::any('/modificar-modelo-registro/{idopcion}/{idmodeloregistro}', 'ModeloRegistroController@actionModificarModeloRegistro');
    Route::any('/ajax-combo-flujo-xoperacion', 'ModeloRegistroController@actionAjaxFiltroFlujo');
    Route::any('/ajax-combo-item-xflujo', 'ModeloRegistroController@actionAjaxFiltroItem');
    Route::any('/ajax-combo-flujo-xtipoop', 'ModeloRegistroController@actionAjaxFiltroFlujo');
    Route::any('/ajax-estado-modelo-registro', 'ModeloRegistroController@actionAjaxEstadoModeloRegistro');
    Route::any('/guardar-estado-modelo-registro', 'ModeloRegistroController@actionGuardarEstadoModeloRegistro');
    Route::any('/eliminar-modelo-registro', 'ModeloRegistroController@actionEliminarModeloRegistro');
    Route::any('/ajax-detalle-cuentas-asiento-modelo', 'ModeloRegistroController@actionAjaxDetalleCuentasAsientoModelo');
    Route::any('/descargar-excel-modelo-registro/{idopcion}', 'ModeloRegistroController@actionDescargarExcelModeloRegistro');
    Route::any('/ajax-combos-planilla-provision', 'ModeloRegistroController@actionAjaxCombosPlanillaProvision');
    Route::any('/ajax-items-por-flujo-planilla', 'ModeloRegistroController@actionAjaxItemsPorFlujoPlanilla');
    Route::any('/ajax-listar-documentos-flujo', 'ModeloRegistroController@actionAjaxListarDocumentosFlujo');
    Route::any('/ajax-guardar-documento-flujo', 'ModeloRegistroController@actionAjaxGuardarDocumentoFlujo');
    Route::any('/ajax-editar-documento-flujo', 'ModeloRegistroController@actionAjaxEditarDocumentoFlujo');
    Route::any('/ajax-eliminar-documento-flujo', 'ModeloRegistroController@actionAjaxEliminarDocumentoFlujo');
    Route::any('/ajax-modal-configuracion-asiento-modelo-detalle', 'AsientoModeloController@actionAjaxModalConfiguracionAsientoModelo');
    Route::any('/ajax-modal-modificar-configuracion-asiento-modelo-detalle', 'AsientoModeloController@actionAjaxModalModificarConfiguracionAsientoModelo');

    Route::any('/gestion-asiento-formato-compras/{idopcion}', 'FormatoComprasController@actionListarAsientoFormatoCompras');
    Route::any('/ajax-asiento-formato-compras', 'FormatoComprasController@actionAjaxListarAsientoFormatoCompras');
    Route::any('/descargar-archivo-formato-compras', 'FormatoComprasController@actionAjaxListarAsientoFormatoComprasExcel');

    Route::any('/gestion-cuenta-categoria/{idopcion}', 'CuentaCtbleCategoriaController@actionListarCuentaCategoria');
    Route::any('/ajax-familia-subfamilia', 'CuentaCtbleCategoriaController@actionAjaxListarFamiliaSubFamilia');
    Route::any('/ajax-subfamilia-xfamilia', 'CuentaCtbleCategoriaController@actionAjaxListarSubFamiliaxFamilia');
    Route::any('/ajax-listar-cuenta-categoria', 'CuentaCtbleCategoriaController@actionAjaxListarCuentaCategoria');
    Route::any('/ajax-listar-detalle-cuenta-categoria', 'CuentaCtbleCategoriaController@actionAjaxModalCuentaCategoria');
    Route::any('/ajax-guardar-categoria-cuenta-contable', 'CuentaCtbleCategoriaController@actionAjaxGuardarCategoriaCuentaContable');

    Route::any('/gestion-asiento-formato-ventas/{idopcion}', 'FormatoVentasController@actionListarAsientoFormatoVentas');
    Route::any('/ajax-asiento-formato-ventas', 'FormatoVentasController@actionAjaxListarAsientoFormatoVentas');
    Route::any('/descargar-archivo-formato-ventas', 'FormatoVentasController@actionAjaxListarAsientoFormatoVentasExcel');

    Route::any('/gestion-reporte-orden-ventas/{idopcion}', 'ReporteOVController@actionListarordenVentas');
    Route::any('/ajax-reporte-ov', 'ReporteOVController@actionAjaxListarOrdenVentas');
    Route::any('/descargar-archivo-reporte-ov', 'ReporteOVController@actionAjaxListarOrdenVentasExcel');

    // Reporte Pedidos - Ventas
    Route::any('/reporte-de-pedidos-ventas/{idopcion}', 'ReportePedidosVentasController@actionReportePedidosVentas');
    Route::any('/ajax-buscar-pedidos-ventas', 'ReportePedidosVentasController@actionAjaxBuscarPedidosVentas');
    Route::any('/descargar-pedidos-ventas-excel', 'ReportePedidosVentasController@actionDescargarPedidosVentasExcel');

    Route::any('/gestion-reporte-div-saldos/{idopcion}', 'ReporteDIVSaldosController@actionListarDivSaldos');
    Route::any('/ajax-reporte-div-saldos', 'ReporteDIVSaldosController@actionAjaxListarDivSaldos');
    Route::any('/descargar-archivo-reporte-div-saldos', 'ReporteDIVSaldosController@actionAjaxListarDivSaldosExcel');

    Route::any('/reporte-rh/{idopcion}', 'ReporteRHController@actionReporteRH');
    Route::get('/reporte-rh-excel', 'ReporteRHController@actionExportarExcelRH');
    Route::get('/reporte-rh-historial-excel', 'ReporteRHController@actionExportarExcelHistorialRH');

    Route::any('/gestion-movimiento-cuentas/{idopcion}', 'MovimientoCuentaController@actionListarMovimientoCuenta');
    Route::any('/ajax-movimiento-cuenta', 'MovimientoCuentaController@actionAjaxListarMovimientoCuenta');
    Route::any('/descargar-archivo-movimiento-cuenta', 'MovimientoCuentaController@actionAjaxListarMovimientoCuentaExcel');

    Route::any('/gestion-analisis-cuentas/{idopcion}', 'MovimientoCuentaController@actionListarAnalisisCuenta');
    Route::any('/ajax-combo-cliente-proveedor', 'MovimientoCuentaController@actionAjaxComboClienteProveedor');
    Route::any('/ajax-combo-cuentacontable-xnivel-analisis', 'MovimientoCuentaController@actionAjaxComboCuentaContableNivelAnalisis');
    Route::any('/ajax-combo-cuentacontable-xnivel-analisis-cuenta', 'MovimientoCuentaController@actionAjaxComboCuentaContableNivelAnalisisCuenta');
    Route::any('/descargar-archivo-analisis-cuenta', 'MovimientoCuentaController@actionAjaxListarAnalisisCuenta');
    Route::any('/ajax-analisis-cuenta', 'MovimientoCuentaController@actionAjaxListarAnalisisCuentaTabla');
    Route::any('/ajax-listado-analisis-cuenta', 'MovimientoCuentaController@actionAjaxListarAnalisisDataServer');

    Route::any('/gestion-analisis-gastos/{idopcion}', 'ReporteController@actionGestionAnalisisGastos');
    Route::any('/ajax-combo-cuentacontable-xnivel-gastos', 'ReporteController@actionAjaxComboCuentaContableNivelGastos');
    Route::any('/descargar-archivo-analisis-gastos', 'ReporteController@actionAjaxListarAnalisisGastos');
    Route::any('/ajax-analisis-gastos', 'ReporteController@actionAjaxListarAnalisisGastosTabla');

    Route::any('/gestion-configuracion-producto/{idopcion}/{tipo_asiento_id}/{anio}', 'ConfiguracioProductoController@actionListarConfiguracionProducto');
    Route::any('/gestion-configuracion-producto/{idopcion}', 'ConfiguracioProductoController@actionListarConfiguracionProductoMenu');

    //transfrencia entre productos

    Route::any('/gestion-transferencia-cantidades-productos/{idopcion}', 'KardexController@actionTransferenciaCantidadesProductos');
    Route::any('/ajax-modal-configuracion-transferencia-producto', 'KardexController@actionAjaxModalConfiguracionTranferenciaPorducto');
    Route::any('/configurar-transferencia-producto/{idopcion}', 'KardexController@actionConfigurarTransferenciaProducto');
    Route::any('/gestion-eliminar-item-kardex/{idopcion}/{codigo}', 'KardexController@actionConfigurarELiminarItemKardex');

    Route::any('/ajax-configuracion-producto', 'ConfiguracioProductoController@actionAjaxConfiguracionProducto');
    Route::any('/ajax-modal-configuracion-producto-cuenta-contable', 'ConfiguracioProductoController@actionAjaxModalConfiguracionProductoCuentaContable');
    Route::any('/ajax-guardar-cuenta-contable', 'ConfiguracioProductoController@actionAjaxGuardarCuentaContable');
    Route::any('/ajax-combo-servicio-material-xcategoria-producto', 'ConfiguracioProductoController@actionAjaxComboServicioMaterial');
    Route::any('/ajax-modal-configuracion-producto-codigo-migracion', 'ConfiguracioProductoController@actionAjaxModalConfiguracionProductoCodigoMigracion');
    Route::any('/ajax-guardar-codigo-migracion', 'ConfiguracioProductoController@actionAjaxGuardarCodigoMigracion');
    Route::any('/ajax-guardar-cuenta-contable-inter', 'ConfiguracioProductoController@actionAjaxGuardarCuentaContableInter');

    Route::any('/gestion-configuracion-tipo-cambio/{idopcion}', 'ConfiguracioTipoCambioController@actionListarTipoCambio');
    Route::any('/gestion-configuracion-tipo-cambio/{idopcion}/import', 'ConfiguracioTipoCambioController@actionMigrarTCImport');
    Route::any('/descargar-formato-tc-migracion', 'ConfiguracioTipoCambioController@actionDescargarFormatoTCMigracion');
    Route::any('/ajax-tipo-cambio', 'ConfiguracioTipoCambioController@actionAjaxListarTipoCambio');
    Route::any('/ajax-guardar-configuracion-tipo-cambio', 'ConfiguracioTipoCambioController@actionAjaxGuardarTipoCambio');

    Route::any('/gestion-registro-diario/{idopcion}', 'RegistroDiarioController@actionListarRegistroDiario');
    Route::any('/ajax-combo-periodo-xanio-xempresa', 'RegistroDiarioController@actionAjaxComboPeriodoAnioEmpresa');
    Route::any('/ajax-combo-periodo-xanio-xempresa-asiento', 'ComprasController@actionAjaxComboPeriodoAnioEmpresa');
    Route::any('/ajax-registro-diario', 'RegistroDiarioController@actionAjaxRegistroDiario');
    Route::any('/ajax-registro-diario-buscar', 'RegistroDiarioController@actionAjaxRegistroDiarioBuscar');
    Route::any('/ajax-registro-diario-buscar-movimiento', 'RegistroDiarioController@actionAjaxRegistroDiarioBuscarMovimiento');
    Route::any('/ajax-modal-detalle-asiento-rd', 'RegistroDiarioController@actionAjaxModalDetalleAsiento');
    Route::any('/ajax-modal-detalle-asiento-fijo', 'RegistroDiarioController@actionAjaxModalDetalleAsientoFijo');
    Route::any('/descargar-asientos-contable-excel', 'RegistroDiarioController@actionAjaxDescargarAsientoContable');
    Route::any('/descargar-asientos-contable-excel-rd', 'RegistroDiarioController@actionAjaxDescargarAsientoContableRD');

    Route::any('/asiento-contable-excel-xasiento/{cod_asiento}', 'RegistroDiarioController@actionAsientoContableExcelXAsiento');

    // LIBROS CONTABLES
    Route::any('/libros-contables/{idopcion?}', 'LibrosContablesController@actionListarLibrosContables');
    Route::any('/ajax-libros-contables-asientos', 'LibrosContablesController@actionAjaxBuscarAsientos');
    Route::any('/ajax-libros-contables-detalle', 'LibrosContablesController@actionAjaxDetalleAsiento');
    Route::any('/descargar-libros-contables-excel', 'LibrosContablesController@actionDescargarExcel');
    Route::any('/descargar-libros-contables-detalle-excel/{asiento_id?}', 'LibrosContablesController@actionDescargarDetalleExcel');
    Route::any('/ajax-libros-contables-asiento-referenciado', 'LibrosContablesController@actionAjaxCargarAsientoReferenciado');

    // REGISTRO DE FLUJO CAJA E ITEM MOVIMIENTO
    Route::any('/registro-flujo-item/{idopcion?}', 'FlujoCajaItemController@actionRegistroFlujoItem');
    Route::any('/ajax-listar-flujo-caja', 'FlujoCajaItemController@actionAjaxListarFlujoCaja');
    Route::any('/ajax-detalle-flujo-caja', 'FlujoCajaItemController@actionAjaxDetalleFlujoCaja');
    Route::any('/ajax-validar-item-en-flujo', 'FlujoCajaItemController@actionAjaxValidarItemEnFlujo');
    Route::any('/ajax-guardar-flujo-caja', 'FlujoCajaItemController@actionAjaxGuardarFlujoCaja');
    Route::any('/ajax-eliminar-flujo-caja', 'FlujoCajaItemController@actionAjaxEliminarFlujoCaja');
    Route::any('/ajax-listar-item-movimiento', 'FlujoCajaItemController@actionAjaxListarItemMovimiento');
    Route::any('/ajax-detalle-item-movimiento', 'FlujoCajaItemController@actionAjaxDetalleItemMovimiento');
    Route::any('/ajax-listar-cuentas-contables-item', 'FlujoCajaItemController@actionAjaxListarCuentasContables');
    Route::any('/ajax-guardar-item-movimiento', 'FlujoCajaItemController@actionAjaxGuardarItemMovimiento');
    Route::any('/ajax-eliminar-item-movimiento', 'FlujoCajaItemController@actionAjaxEliminarItemMovimiento');

    // NETEO DE CAJA Y BANCOS
    Route::any('/neteo-caja-bancos/{idopcion?}', 'NeteoCajaBancosController@actionListarNeteoCajaBancos');
    Route::any('/ajax-neteo-caja-bancos-registros', 'NeteoCajaBancosController@actionAjaxBuscarNeteo');
    Route::any('/descargar-neteo-caja-bancos-excel', 'NeteoCajaBancosController@actionDescargarExcel');

    // OPERACIONES CAJA BANCOS SIN PROVISIONAR
    Route::any('/caja-banco-sin-provisionar/{idopcion?}', 'CajaBancosSinProvisionarController@actionListarSinProvisionar');
    Route::any('/ajax-caja-bancos-sin-provisionar-registros', 'CajaBancosSinProvisionarController@actionAjaxBuscarSinProvisionar');
    Route::any('/descargar-caja-bancos-sin-provisionar-excel', 'CajaBancosSinProvisionarController@actionDescargarExcel');

    Route::any('/gestion-estado-comprobantes-compras/{idopcion}', 'ReporteComprasController@actionListarEstadoComprobanteCompra');
    Route::any('/ajax-estado-comprobantes-compras', 'ReporteComprasController@actionAjaxListarEstadoComprobanteCompra');
    Route::any('/descargar-estado-comprobante-excel', 'ReporteComprasController@actionAjaxDescargarAsientoContable');
    Route::any('/gestion-asiento-alterado-compras/{idopcion}', 'ReporteComprasController@actionListarAsientoAlteradoCompra');
    Route::any('/ajax-asiento-alterado-compras', 'ReporteComprasController@actionAjaxListarAsientoAlteradoCompra');
    Route::any('/descargar-asiento-alterado-excel', 'ReporteComprasController@actionAjaxDescargarAsientoAlterado');
    Route::any('/ajax-modal-detalle-asiento-fijo-reversion', 'ComprasController@actionAjaxModalDetalleAsientoFijoReversion');
    Route::any('/ajax-generar-reversion-igv', 'ComprasController@actionAjaxGenerarReversion');
    Route::any('/ajax-quitar-reversion-igv', 'ComprasController@actionAjaxQuitarReversion');

    Route::any('/gestion-documentos-retencion/{idopcion}', 'ComprasController@actionListarDocumentosRetencion');
    Route::any('/ajax-listar-documentos-retencion', 'ComprasController@actionListarDocumentosRetencionAjax');
    Route::any('/descargar-archivo-pagos-retencion', 'ComprasController@actionListarDocumentosRetencionExcel');

    Route::any('/reporte-caja-contabilidad/{idopcion}', 'ReporteController@actionListarReporteCajaContabilidad');
    Route::any('/ajax-reporte-caja-contabilidad', 'ReporteController@actionListarReporteCajaContabilidadAjax');
    Route::any('/descargar-archivo-reporte-caja-contabilidad', 'ReporteController@actionListarReporteCajaContabilidadExcel');
    Route::any('/cargar-caja-centro', 'ReporteController@actionListarCajaCentro');
    Route::any('/cargar-caja-banco-centro', 'ReporteController@actionListarCajaBancosCentro');

    Route::any('/reporte-caja-bancos/{idopcion}', 'ReporteController@actionListarReporteCajaBancos');
    Route::any('/ajax-reporte-caja-bancos', 'ReporteController@actionListarReporteCajaBancosAjax');
    Route::any('/descargar-archivo-reporte-caja-bancos', 'ReporteController@actionListarReporteCajaBancosExcel');

    Route::any('/ajax-combo-periodo-xanio-xempresa-gc', 'RegistroDiarioController@actionAjaxComboPeriodoAnioEmpresaGC');
    Route::any('/gestion-observacion-documentos/{tipo_asiento_id}/{anio}', 'MigrarVentaController@actionListarObservacionDocumentos');
    Route::any('/ajax-modal-detalle-producto-migracion-ventas', 'MigrarVentaController@actionAjaxModalDetalleProductoMigracionVentas');
    Route::any('/generar-asiento-contables-xdocumentos', 'MigrarVentaController@actionGenerarAsientoContablesXDocumentos');
    Route::any('/ajax-observacion-documentos-ventas', 'MigrarVentaController@actionAjaxObeservacionDocumentosVentas');

    Route::any('/gestion-historial-migrar-operacion-caja/{idopcion?}', 'HistorialMigrarOperacionCajaController@actionListarHistorialMigrarOperacionCaja');
    Route::any('/ajax-listar-historial-migrar-operacion-caja', 'HistorialMigrarOperacionCajaController@actionAjaxListarHistorialMigrarOperacionCaja');
    Route::any('/exportar-excel-historial-migrar-operacion-caja', 'HistorialMigrarOperacionCajaController@actionExportarExcelHistorialMigrarOperacionCaja');
    Route::any('/ajax-modal-detalle-historial-migrar-operacion-caja', 'HistorialMigrarOperacionCajaController@actionAjaxModalDetalleHistorialMigrarOperacionCaja');

    Route::any('/gestion-asientos-ventas/{idopcion?}', 'VentaAsientoController@actionListarAsientosVentas');
    Route::any('/ajax-listar-asientos-ventas', 'VentaAsientoController@actionAjaxListarAsientosVentas');
    Route::any('/ajax-modal-detalle-asiento-venta', 'VentaAsientoController@actionAjaxModalDetalleAsientoVenta');
    Route::any('/ajax-modal-configurar-cuenta-producto-venta', 'VentaAsientoController@actionAjaxModalConfigurarCuentaProductoVenta');
    Route::any('/ajax-guardar-cuenta-producto-venta', 'VentaAsientoController@actionAjaxGuardarCuentaProductoVenta');
    Route::any('/ajax-generar-asiento-venta', 'VentaAsientoController@actionAjaxGenerarAsientoVenta');
    Route::any('/ajax-generar-asientos-ventas-masivo', 'VentaAsientoController@actionAjaxGenerarAsientosVentasMasivo');
    Route::any('/exportar-excel-asientos-ventas', 'VentaAsientoController@actionExportarExcelAsientosVentas');

    Route::any('/gestion-historial-migrar-ventas/{idopcion?}', 'VentaAsientoController@actionListarAsientosVentas');
    Route::any('/ajax-listar-historial-migrar-ventas', 'HistorialMigrarVentasController@actionAjaxListarHistorialMigrarVentas');
    Route::any('/exportar-excel-historial-migrar-ventas', 'HistorialMigrarVentasController@actionExportarExcelHistorialMigrarVentas');
    Route::any('/ajax-modal-detalle-historial-migrar-ventas', 'HistorialMigrarVentasController@actionAjaxModalDetalleHistorialMigrarVentas');

    Route::any('/gestion-libros-electronico-ple/{idopcion}', 'ArchivoController@actionGestionLibrosElectronicoPle');
    Route::any('/descargar-archivo-ple', 'ArchivoController@actionDescargarArchivoPle');
    Route::any('/registro-ventas-txt', 'ArchivoController@actionRegistroVentasTxt');
    Route::any('/archivo-ple-excel/{anio}/{tipo_asiento_id}/{periodo_id}/{documento}', 'ArchivoController@actionDescargarArchivoPleExcel');
    Route::any('/ajax-buscar-lista-ple', 'ArchivoController@actionAjaxBuscarListaPle');
    Route::any('/ajax-buscar-lista-ple-data', 'ArchivoController@actionAjaxBuscarListaPleData');

    // CONCILIACION NAVA
    Route::any('/gestion-de-le-nava/{idopcion}', 'GestionConciliacionNavaController@actionGestionOgg');
    Route::any('/ajax-buscar-lista-ple-nava', 'GestionConciliacionNavaController@actionAjaxBuscarListaPle');
    Route::any('/ajax-buscar-lista-ple-data-nava', 'GestionConciliacionNavaController@actionAjaxBuscarListaPleData');
    Route::any('/ajax-importar-excel-conciliacion-nava', 'GestionConciliacionNavaController@actionAjaxImportarExcel');
    Route::any('/descargar-archivo-ple-nava', 'GestionConciliacionNavaController@actionDescargarArchivoPle');



    //Route::any('/gestion-ple-kardex-envases/{idopcion}', 'KardexController@actionGestionKardexEnvasesPle');
    Route::any('/gestion-ple-kardex-envases/{idopcion}', 'ReporteContabilidadController@actionGestionCostoProduccionContabilidad');
	//Route::any('/gestion-kardex-cascara/{idopcion}', 'ReporteContabilidadController@actionGestionKardexCascaraContabilidad');

    Route::any('/ajax-buscar-lista-ple-kardex', 'KardexController@actionAjaxBuscarListaPleKardex');
    Route::any('/descargar-archivo-ple-kardex', 'KardexController@actionDescargarArchivoPle');

    Route::any('/gestion-reporte-integridad-ventas/{idopcion}', 'ReporteIntegridadController@actionListarReporteIntegridadVenta');
    Route::any('/ajax-lista-reporte-integridad-ventas', 'ReporteIntegridadController@actionAjaxListarReporteIntegridadVenta');
    Route::any('/descargar-archivo-reporte-integridad-ventas', 'ReporteIntegridadController@actionAjaxListarReporteIntegridadVentaExcel');
    Route::any('/gestion-reporte-integridad-liquidacion/{idopcion}', 'ReporteIntegridadController@actionListarReporteIntegridadLiquidacion');
    Route::any('/ajax-lista-reporte-integridad-liquidacion', 'ReporteIntegridadController@actionAjaxListarReporteIntegridadLiquidacion');
    Route::any('/descargar-archivo-reporte-integridad-liquidacion', 'ReporteIntegridadController@actionAjaxListarReporteIntegridadLiquidacionExcel');
    Route::any('/ajax-generar-asientos-masivo-liquidacion', 'ReporteIntegridadController@actionAjaxGenerarAsientosLiquidacionMasivo');


    //Reporte de financiamiento
    Route::any('/gestion-de-financiamiento/{idopcion}', 'ReporteFinanciamientoController@actionListarReporteFinanciamiento');
    Route::any('/descargar-archivo-reporte-financiamiento', 'ReporteFinanciamientoController@actionAjaxListarReporteFinanciamientoExcel');
    Route::any('/ajax-lista-reporte-financiamiento', 'ReporteFinanciamientoController@actionAjaxListarReporteFinanciamiento');
    Route::any('/ajax-modal-asociar-fecha-pago', 'ReporteFinanciamientoController@actionAjaxListarReporteFinanciamientoFechaPago');

    Route::any('/guardar-asociacion-pago-fecha/{idopcion}', 'ReporteFinanciamientoController@actionGuardarAsociacionFechaPago');

    Route::any('/gestion-reporte-compra-arroz-blanco/{idopcion}', 'ReporteController@actionListarReporteCompraArrozBlanco');
    Route::any('/ajax-lista-reporte-compra-arroz-blanco', 'ReporteController@actionAjaxListarReporteCompraArrozBlanco');
    Route::any('/descargar-archivo-reporte-compra-arroz-blanco', 'ReporteController@actionAjaxListarReporteCompraArrozBlancoExcel');

    // REPORTE CUADRILLA JALADA MOTOS
    Route::any('/gestion-de-le-cuadrilla-jalada-motos/{idopcion}', 'ReporteCuadrillaJaladaMotosController@actionListarReporte');
    Route::any('/ajax-lista-reporte-cuadrilla-jalada-motos', 'ReporteCuadrillaJaladaMotosController@actionAjaxListarReporte');
    Route::any('/descargar-archivo-reporte-cuadrilla-jalada-motos', 'ReporteCuadrillaJaladaMotosController@actionAjaxListarReporteExcel');

    // REPORTE CONTRATO ESTIBA CANJE
    Route::any('/gestion-de-contrato-estiba-canje/{idopcion}', 'ReporteContratoEstibaCanjeController@actionListarReporte');
    Route::any('/ajax-lista-reporte-contrato-estiba-canje', 'ReporteContratoEstibaCanjeController@actionAjaxListarReporte');
    Route::any('/descargar-archivo-reporte-contrato-estiba-canje', 'ReporteContratoEstibaCanjeController@actionAjaxListarReporteExcel');

    Route::any('/gestion-reporte-registro-ventas/{idopcion}', 'ReporteVentasController@actionGestionReporteRegistroVenta');
    Route::any('/ajax-buscar-reporte-registro-venta', 'ReporteVentasController@actionAjaxBuscarReporteRegistroVenta');
    Route::any('/descargar-registro-venta-excel', 'ReporteVentasController@actionDescargarRegistroVentaExcel');

    Route::any('/gestion-migracion-erp-navasoft/{idopcion}', 'MigracionNavasoftController@actionGestionMigracionNavasoft');
    Route::any('/descargar-archivo-migrar-navasoft', 'MigracionNavasoftController@actionDescargarArchivoMigrarNavasoft');
    Route::any('/ajax-buscar-lista-navasotf', 'MigracionNavasoftController@actionAjaxBuscarListaNavasoft');

    Route::any('/gestion-recibo-honorario/{idopcion}', 'ReciboHonorarioController@actionListarReciboHonorario');
    Route::any('/ajax-listado-recibo-honorario', 'ReciboHonorarioController@actionAjaxListarReciboHonorario');
    Route::any('/ajax-modal-detalle-asiento-rh-confirmar', 'ReciboHonorarioController@actionAjaxModalDetalleAsientoRHConfirmar');
    Route::any('/asiento-contables-confirmado-rh-configuracion-xdocumentos/{idopcion}/{idasiento}', 'ReciboHonorarioController@actionGonfirmarConfiguracionAsientoRHContablesXDocumentos');
    Route::any('/ajax-modal-detalle-rh-asiento-transicion', 'ReciboHonorarioController@actionAjaxModalDetalleAsientoRHTransicion');
    Route::any('/asiento-contables-transicion-configuracion-rh-xdocumentos/{idopcion}/{idasiento}', 'ReciboHonorarioController@actionTransicionConfiguracionAsientoContablesRHXDocumentos');
    Route::any('/ajax-editar-asiento-contable-movimiento-rh', 'ReciboHonorarioController@actionAjaxEditarAsientoContableMovimientoRH');

    Route::post('/buscar-empresa', 'ComprasController@buscarEmpresa');
    Route::any('/gestion-listado-compras/{idopcion}', 'ComprasController@actionListarCompras');
    Route::any('/gestion-listado-ventas/{idopcion}', 'ReporteVentasController@actionListarVentas');
    Route::any('/ajax-combo-periodo-xanio-xempresa', 'RegistroDiarioController@actionAjaxComboPeriodoAnioEmpresa');
    Route::any('/ajax-listado-compras', 'ComprasController@actionAjaxListarCompras');
    Route::any('/ajax-listado-compras-transicion', 'ComprasController@actionAjaxListarComprasTransicion');
    Route::any('/ajax-listado-compras-terminado', 'ComprasController@actionAjaxListarComprasTerminado');

    Route::any('/ajax-listado-ventas', 'ReporteVentasController@actionAjaxListarVentas');
    Route::any('/ajax-listado-ventas-transicion', 'ReporteVentasController@actionAjaxListarVentasTransicion');
    Route::any('/ajax-listado-ventas-terminado', 'ReporteVentasController@actionAjaxListarVentasTerminado');
    Route::any('/ajax-listado-ventas-migracion', 'ReporteVentasController@actionAjaxListarVentasMigracion');
    Route::any('/ajax-listado-compras-migracion', 'ComprasController@actionAjaxListarComprasMigracion');
    Route::any('/descargar-formato-ventas-migracion', 'ReporteVentasController@actionDescargarFormatoVentasMigracion');
    Route::any('/descargar-formato-compras-migracion', 'ComprasController@actionDescargarFormatoComprasMigracion');
    Route::any('/migracion-segunda-venta/{idopcion}/import', 'ReporteVentasController@actionMigrarVentasImport');;
    Route::any('/migracion-compras/{idopcion}/import', 'ComprasController@actionMigrarComprasImport');;
    Route::any('/descargar-formato-compras-migracion-asientos', 'ComprasController@actionDescargarFormatoComprasMigracionMasivo');

    Route::any('/ajax-buscar-compra-seleccionada', 'ComprasController@actionAjaxBuscarCompraseleccionada');
    Route::any('/asiento-contables-confirmado-xdocumentos', 'ComprasController@actionGonfirmarAsientoContablesXDocumentos');
    Route::any('/ajax-modal-detalle-asiento-confirmar', 'ComprasController@actionAjaxModalDetalleAsientoConfirmar');
    Route::any('/ajax-modal-cambiar-asiento-fechaemision', 'ComprasController@actionAjaxModalCambiarAsientoFechaEmision');
    Route::any('/asiento-contables-confirmado-configuracion-xdocumentos/{idopcion}/{idasiento}', 'ComprasController@actionGonfirmarConfiguracionAsientoContablesXDocumentos');
    Route::any('/terminar-asiento-compra', 'ComprasController@actionGonfirmarConfiguracionAsientoContablesXDocumentos');
    Route::any('/registro-modificacion-asiento', 'ComprasController@actionModificarAsientoBasico');
    Route::any('/modificar-tributo-asiento', 'ComprasController@actionModificarAsientoTributo');

    Route::post('/gestion-asiento', 'ComprasController@actionAjaxGestionAsiento');
    Route::any('/modal-detalle-asiento', 'ComprasController@actionAjaxModalDetalleAsiento');
    Route::post('/obtener-periodo-tipo-cambio', 'ComprasController@actionObtenerPeriodoTipoCambio');
    Route::any('/ajax-modal-detalle-asiento-transicion', 'ComprasController@actionAjaxModalDetalleAsientoTransicion');
    Route::any('/asiento-contables-transicion-configuracion-xdocumentos/{idopcion}/{idasiento}', 'ComprasController@actionTransicionConfiguracionAsientoContablesXDocumentos');

    Route::any('/ajax-modal-detalle-asiento-diario-compra', 'ComprasController@actionAjaxModalDetalleAsientoDiarioCompra');
    Route::any('/ajax-modal-detalle-asiento-diario-reversion', 'ComprasController@actionAjaxModalDetalleAsientoDiarioReversion');
    Route::any('/ajax-modal-crear-detalle-asiento-diario', 'ComprasController@actionAjaxModalCrearDetalleAsientoDiario');
    Route::any('/ajax-editar-asiento-contable-movimiento', 'ComprasController@actionAjaxEditarAsientoContableMovimiento');

    Route::any('/popup-detalle-asiento-diario-compra/{anio}/{asiento_compra_id}', 'ComprasController@actionPopUpDetalleAsientoDiarioCompra');

    Route::any('/gestion-deposito-masivo-detraccion/{idopcion}', 'ComprasController@actionListarDepositoMasivoDetraccion');
    Route::any('/ajax-listado-deposito-masivo-detraccion', 'ComprasController@actionAjaxListarDepositoMasivoDetraccion');
    Route::any('/descargar-archivo-detraccion', 'ComprasController@actionDescargarArchivoDetraccion');

    Route::any('/gestion-configuracion-cuenta-detraccion/{idopcion}', 'ComprasController@actionConfiguracionCuentaDetraccion');
    Route::any('/agregar-cuenta-detraccion/{idopcion}', 'ComprasController@actionAgregarCuentaDetraccion');
    Route::any('/modificar-cuenta-detraccion/{idopcion}/{documento}', 'ComprasController@actionModificarCuentaDetraccion');
    Route::any('/diario-reversion-guardar-data/{idopcion}', 'ComprasController@actionGuardarDiarioReversionCuentaContable');
    Route::any('/ajax-reversion-diario', 'ComprasController@actionAjaxReversionDiario');

    Route::any('/ajax-modal-detalle-documento-sin-enviar-sunat', 'AlertaCotroller@actionAjaxModalDetalleDocumentoSinEnviarSunat');
    Route::any('/ajax-modal-detalle-documento-correlativos', 'AlertaCotroller@actionAjaxModalDetalleDocumentoCorrelativos');

    Route::any('/gestion-cancelar-documentos/{idopcion}', 'CajaBancoController@actionCancelarDocumentoClienteProveedor');
    Route::any('/ajax-modal-lista-movimiento-caja-banco', 'CajaBancoController@actionAjaxModalListaMovimientoCajaBanco');
    Route::any('/ajax-lista-movimiento-caja-banco', 'CajaBancoController@actionAjaxListaMovimientoCajaBanco');

    Route::any('/gestion-guardar-asiento-caja-banco/{idopcion}', 'CajaBancoController@actionGuardarAsientoCajaBanco');

    Route::any('/gestion-asociar-banco-caja/{idopcion}', 'CajaBancoController@actionListarBancoCaja');
    Route::any('/ajax-modal-asociar-banco-caja', 'CajaBancoController@actionAjaxModalAsociarBancoCaja');
    Route::any('/guardar-asociacion-banco-caja/{idopcion}', 'CajaBancoController@actionGuardarAsociacionCajaBanco');


	Route::any('/gestion-kardex-cascara/{idopcion}', 'ReporteContabilidadController@actionGestionKardexCascaraContabilidad');
	Route::any('/descargar-kardex-cascara/{fec_ini}/{fec_fin}/{codEmp}/{codCentro}/{tipo}/{codProceso}', 'ReporteContabilidadController@actionDescargarKardexCascaraContabilidad');
    Route::any('/cargar-kardex-cascara/{fec_ini}/{fec_fin}/{codEmp}/{codCentro}/{tipo}/{codProceso}', 'ReporteContabilidadController@actionDescargarKardexCascaraContabilidadPantalla');

    
    // Mat Auxiliares
    Route::any('/gestion-kardex-materiales-auxiliares/{idopcion}', 'KardexMatAuxiliaresController@actionGestionMatAuxiliares');
    Route::any('/ajax-listar-kardex-materiales-auxiliares', 'KardexMatAuxiliaresController@actionAjaxListarMatAuxiliares');
    

    //Route::any('/gestion-kardex-cascara/{idopcion}', 'KardexCascaraController@actionListarKardexCascara');
    Route::any('/descargar-excel-kardex-cascara', 'KardexCascaraController@actionDescargarExcelKardexCascara');
    Route::any('/ajax-movimiento-kardex-cascara', 'KardexCascaraController@actionAjaxListarMovimientoKardex');
    Route::any('/ajax-modal-detalle-producto-total-kardex-cascara', 'KardexCascaraController@actionAjaxModalDetalleTotalKardex');

    Route::any('/gestion-kardex-producto-terminado/{idopcion}', 'KardexProductoTerminadoController@actionListarKardexProductoTerminado');
    Route::any('/descargar-excel-kardex-producto-terminado', 'KardexProductoTerminadoController@actionDescargarExcelKardexCProductoTerminado');
    // Route::any('/ajax-movimiento-kardex-cascara', 'KardexCascaraController@actionAjaxListarMovimientoKardex');
    // Route::any('/ajax-modal-detalle-producto-total-kardex-cascara', 'KardexCascaraController@actionAjaxModalDetalleTotalKardex');
    //REPORTES
    Route::any('/gestion-saldos-cobrar-pagar/{idopcion}', 'ReporteCuentaSaldoController@actionReporteCuentaSaldo');
    Route::post('/obtener_tipo_cambio', 'ReporteCuentaSaldoController@actionObtenerTipoCambio');
    Route::post('/obtener-reporte-cuentas-saldo', 'ReporteCuentaSaldoController@actionAjaxListarReporteCuentasSaldo');
    Route::post('/obtener-reporte-cuentas-saldo-excel', 'ReporteCuentaSaldoController@actionAjaxListarReporteCuentasSaldoExcel');

    Route::any('/gestion-saldos-inicial/{idopcion}', 'KardexController@actionListarSaldoInicial');

    Route::any('/gestion-movimiento-kardex/{idopcion}', 'KardexController@actionListarMovimientoKardex');
    Route::any('/ajax-movimiento-kardex', 'KardexController@actionAjaxListarMovimientoKardex');
    Route::any('/descargar-excel-kardex', 'KardexController@actionDescargarExcelKardex');

    Route::any('/ajax-modal-detalle-producto-kardex', 'KardexController@actionAjaxModalDetalleKardex');
    Route::any('/ajax-modal-detalle-producto-total-kardex', 'KardexController@actionAjaxModalDetalleTotalKardex');
    Route::any('/ajax-modal-asiento-contable-kardex', 'KardexController@actionAjaxModalAsientoContableKardex');

    Route::any('/kardex-guardar-data/{idopcion}', 'KardexController@actionGuardarKardexCuentaContable');
    Route::any('/ajax-calcular-ultimo-cu', 'KardexController@actionAjaxCalcularUltimoCU');

    Route::any('/gestion-pago-cobro-efectivo/{idopcion}', 'PagoCobroEfectivoController@actionListarMovimiento');
    Route::any('/ajax-registro-movimiento-efectivo', 'PagoCobroEfectivoController@actionAjaxRegistroMovimientoEfectivo');
    Route::any('/ajax-modal-configuracion-movimiento-efectivo', 'PagoCobroEfectivoController@actionAjaxModalConfiguracionMovimientoEfectivo');

    Route::any('/gestion-planilla-movilidad/{idopcion}', 'MovilidadController@actionListarMovilidad');
    Route::any('/ajax-registro-movilidad', 'MovilidadController@actionAjaxRegistroMovilidad');
    Route::any('/mobilidad-guardar-data', 'MovilidadController@actionMobilidadGuardarData');
    Route::any('/ajax-saldo-inicial', 'KardexController@actionAjaxListarSaldoInicial');
    Route::any('/ajax-modal-configuracion-movilidad-cuenta-contable', 'MovilidadController@actionAjaxModalConfiguracionMovilidadCuentaContable');
    Route::any('/mobilidad-guardar-data/{idopcion}', 'MovilidadController@actionGuardarMovilidadCuentaContable');

    Route::any('/gestion-reversion-igv/{idopcion}', 'ComprasController@actionListarReversionIgv');
    Route::any('/ajax-modal-reversion-cuenta-contable', 'ComprasController@actionAjaxModalReversionCuentaContable');
    Route::any('/reversion-guardar-data', 'ComprasController@actionReversionGuardarData');
    Route::any('/reversion-guardar-data/{idopcion}', 'ComprasController@actionGuardarReversionCuentaContable');

    // Validación y corrección de asientos reparables
    Route::any('/gestion-validacion-reparables/{idopcion?}', 'ValidacionReparableController@actionListarValidacionReparables');
    Route::any('/ajax-combo-periodo-reparables', 'ValidacionReparableController@actionAjaxComboPeriodo');
    Route::any('/ajax-lista-validacion-reparables', 'ValidacionReparableController@actionAjaxListaValidacionReparables');
    Route::post('/ajax-anular-asiento-reparable', 'ValidacionReparableController@actionAjaxAnularAsientoReparable');
    Route::post('/ajax-anular-asientos-reparables-lote', 'ValidacionReparableController@actionAjaxAnularAsientosReparablesLote');
    Route::post('/excel-validacion-reparables', 'ValidacionReparableController@actionExcelValidacionReparables');

    // Validación y neteo de reversiones IGV (401161) e ITF (401811)
    Route::any('/gestion-validacion-neteo/{idopcion?}', 'ValidacionNeteoController@actionListarValidacionNeteo');
    Route::any('/ajax-combo-periodo-neteo', 'ValidacionNeteoController@actionAjaxComboPeriodo');
    Route::any('/ajax-buscar-validacion-neteo', 'ValidacionNeteoController@actionAjaxBuscarValidacionNeteo');
    Route::post('/ajax-revertir-igv-individual', 'ValidacionNeteoController@actionAjaxRevertirIgvIndividual');
    Route::post('/ajax-revertir-igv-lote', 'ValidacionNeteoController@actionAjaxRevertirIgvLote');
    Route::post('/ajax-generar-itf-individual', 'ValidacionNeteoController@actionAjaxGenerarItfIndividual');
    Route::post('/ajax-generar-itf-lote', 'ValidacionNeteoController@actionAjaxGenerarItfLote');
    Route::post('/ajax-anular-reversion-duplicada', 'ValidacionNeteoController@actionAjaxAnularReversionDuplicada');
    Route::post('/excel-validacion-neteo', 'ValidacionNeteoController@actionExcelValidacionNeteo');

    // Validación y Generación de Destinos de Asientos Contables
    Route::any('/gestion-validacion-destinos/{idopcion?}', 'ValidacionDestinoController@actionListarValidacionDestinos');
    Route::any('/ajax-combo-periodo-destinos', 'ValidacionDestinoController@actionAjaxComboPeriodo');
    Route::any('/ajax-buscar-validacion-destinos', 'ValidacionDestinoController@actionAjaxBuscarValidacionDestinos');
    Route::any('/ajax-ver-detalle-asiento-destino', 'ValidacionDestinoController@actionAjaxVerDetalleMovimientos');
    Route::post('/ajax-generar-destino-individual', 'ValidacionDestinoController@actionAjaxGenerarDestinoIndividual');
    Route::post('/ajax-generar-destinos-lote', 'ValidacionDestinoController@actionAjaxGenerarDestinosLote');
    Route::post('/excel-validacion-destinos', 'ValidacionDestinoController@actionExcelValidacionDestinos');

    // Validación y Diagnóstico de Liquidaciones de Compra y Asientos Contables
    Route::any('/gestion-validacion-liquidaciones/{idopcion?}', 'ValidacionLiquidacionController@actionListarValidacionLiquidaciones');
    Route::any('/ajax-buscar-validacion-liquidaciones', 'ValidacionLiquidacionController@actionAjaxBuscarValidacionLiquidaciones');
    Route::any('/ajax-ver-detalle-asientos-liquidacion', 'ValidacionLiquidacionController@actionAjaxVerDetalleAsientosLiquidacion');
    Route::post('/ajax-generar-asiento-liquidacion-individual', 'ValidacionLiquidacionController@actionAjaxGenerarAsientoIndividual');
    Route::post('/ajax-regenerar-asiento-liquidacion-individual', 'ValidacionLiquidacionController@actionAjaxRegenerarAsientoIndividual');
    Route::post('/ajax-solucionar-duplicados-liquidacion', 'ValidacionLiquidacionController@actionAjaxSolucionarDuplicadosIndividual');
    Route::post('/ajax-depurar-duplicados-liquidaciones-masivo', 'ValidacionLiquidacionController@actionAjaxDepurarDuplicadosMasivo');
    Route::post('/ajax-generar-asientos-liquidaciones-masivo-val', 'ValidacionLiquidacionController@actionAjaxGenerarAsientosMasivo');
    Route::post('/ajax-regenerar-asientos-liquidaciones-masivo-val', 'ValidacionLiquidacionController@actionAjaxRegenerarAsientosMasivo');
    Route::post('/excel-validacion-liquidaciones', 'ValidacionLiquidacionController@actionExcelValidacionLiquidaciones');

    // Validación y Diagnóstico de Comprobantes de Retención y Asientos Contables
    Route::any('/gestion-validacion-retenciones/{idopcion?}', 'ValidacionRetencionController@actionListarValidacionRetenciones');
    Route::any('/ajax-buscar-validacion-retenciones', 'ValidacionRetencionController@actionAjaxBuscarValidacionRetenciones');
    Route::any('/ajax-ver-detalle-asientos-retencion', 'ValidacionRetencionController@actionAjaxVerDetalleAsientosRetencion');
    Route::post('/ajax-generar-asiento-retencion-individual', 'ValidacionRetencionController@actionAjaxGenerarAsientoIndividual');
    Route::post('/ajax-regenerar-asiento-retencion-individual', 'ValidacionRetencionController@actionAjaxRegenerarAsientoIndividual');
    Route::post('/ajax-solucionar-duplicados-retencion', 'ValidacionRetencionController@actionAjaxSolucionarDuplicadosIndividual');
    Route::post('/ajax-depurar-duplicados-retenciones-masivo', 'ValidacionRetencionController@actionAjaxDepurarDuplicadosMasivo');
    Route::post('/ajax-generar-asientos-retenciones-masivo-val', 'ValidacionRetencionController@actionAjaxGenerarAsientosMasivo');
    Route::post('/ajax-regenerar-asientos-retenciones-masivo-val', 'ValidacionRetencionController@actionAjaxRegenerarAsientosMasivo');
    Route::post('/excel-validacion-retenciones', 'ValidacionRetencionController@actionExcelValidacionRetenciones');

    // Auditoría y Validación de Balance vs Estados Financieros
    Route::any('/gestion-validacion-balance-eeff/{idopcion?}', 'ValidacionBalanceEEFFController@actionListarValidacionBalanceEEFF');
    Route::any('/ajax-buscar-validacion-balance-eeff', 'ValidacionBalanceEEFFController@actionAjaxBuscarValidacionBalanceEEFF');
    Route::any('/ajax-ver-detalle-asiento-val', 'ValidacionBalanceEEFFController@actionAjaxVerDetalleAsiento');
    Route::post('/excel-validacion-balance-eeff', 'ValidacionBalanceEEFFController@actionExcelValidacionBalanceEEFF');

    // Validación y Generación de Asientos de Comisiones Bancarias
    Route::any('/gestion-validacion-comisiones/{idopcion?}', 'ValidacionComisionController@actionListarValidacionComisiones');
    Route::any('/ajax-buscar-validacion-comisiones', 'ValidacionComisionController@actionAjaxBuscarValidacionComisiones');
    Route::any('/ajax-ver-detalle-asientos-comision', 'ValidacionComisionController@actionAjaxVerDetalleAsientosComision');
    Route::post('/ajax-generar-asiento-comision-individual', 'ValidacionComisionController@actionAjaxGenerarAsientoComisionIndividual');
    Route::any('/ajax-modal-resolver-scotiabank', 'ValidacionComisionController@actionAjaxModalResolverScotiabank');
    Route::post('/ajax-generar-asiento-scotiabank-desglosado', 'ValidacionComisionController@actionAjaxGenerarAsientoScotiabankDesglosado');
    Route::post('/ajax-generar-asientos-comisiones-masivo', 'ValidacionComisionController@actionAjaxGenerarAsientosComisionesMasivo');
    Route::post('/excel-validacion-comisiones', 'ValidacionComisionController@actionExcelValidacionComisiones');

    Route::any('/gestion-asiento/{idopcion}', 'AsientoController@actionGestionarAsiento');
    Route::any('/ajax-modal-detalle-asiento-configuracion', 'AsientoController@actionAjaxModalDetalleAsiento');
    Route::any('/ajax-agregar-detalle-asiento', 'AsientoController@actionAjaxAgregarDetalleAsiento');
    Route::any('/ajax-eliminar-detalle-asiento', 'AsientoController@actionAjaxEliminarDetalleAsiento');
    Route::any('/ajax-input-tipo-cambio', 'AsientoController@actionAjaxInputTipoCambio');
    Route::any('/ajax-modal-confirmacion-guardar', 'AsientoController@actionAjaxModalConfirmacionGuardar');

    Route::any('/gestion-pago-cobro/{idopcion}', 'AsientoController@actionGestionarPagoCobro');
    Route::any('/ajax-buscar-asiento-pago-cobro', 'AsientoController@actionAjaxBuscarAsientoPagoCobro');
    Route::any('/ajax-buscar-asiento-pago-cobro-cliente-proveedor', 'AsientoController@actionAjaxBuscarAsientoPagoCobroClienteProveedor');

    Route::any('/ajax-combo-cuentapagocobro-xtipoasiento', 'AsientoController@actionAjaxComboCuentaPagoCobro');
    Route::any('/ajax-combo-tipo-documento-referencia-xtipodocumento', 'AsientoController@actionAjaxComboDocumentoReferencia');
    Route::any('/ajax-modal-asientos-proveedor-cliente', 'AsientoController@actionAjaxModalProveedorCliente');

    Route::any('/libro-mayor-diario/{idopcion}', 'ReporteController@actionGestionLibrosMayorDiario');
    Route::any('/descargar-archivo-diario-mayor', 'ReporteController@actionDescargarArchivoDiarioMayor');
    Route::any('/ajax-buscar-lista-ple-diario', 'ReporteController@actionAjaxBuscarListaPleDiario');

    Route::any('/reportes-contabilidad-operativo/{idopcion}', 'ReporteController@actionGestionReportesContabilidadOperativo');
    Route::any('/descargar-archivo-reportes-contabilidad-operativo', 'ReporteController@actionDescargarReportesContabilidadOperativo');
    Route::any('/ajax-buscar-reportes-contabilidad-operativo', 'ReporteController@actionAjaxBuscarReportesContabilidadOperativo');

    Route::any('/gestion-balance-comprobacion/{idopcion}', 'ReporteController@actionGestionBalanceComprobacion');
    Route::any('/ajax-buscar-balance-comprobacion', 'ReporteController@actionAjaxBuscarBalanceComprobacion');
    Route::any('/descargar-balance-comprobacion-excel', 'ReporteController@actionDescargarBalanceComprobacionExcel');
    Route::any('/descargar-balance-comprobacion-custom-excel', 'ReporteController@actionDescargarBalanceComprobacionCustomExcel');
    Route::any('/ajax-combo-periodo-xanio-titulo', 'ReporteController@actionAjaxComboPeriodoAnioEmpresa');
    Route::any('/ajax-combo-cuentas-xanio-titulo', 'ReporteController@actionAjaxComboCuentasAnioEmpresa');

    Route::any('/gestion-costo-produccion-vs-90/{idopcion}', 'CostoProduccionVs90Controller@actionGestionCostoProduccionVs90');
    Route::any('/ajax-buscar-costo-produccion-vs-90', 'CostoProduccionVs90Controller@actionAjaxBuscarCostoProduccionVs90');
    Route::any('/descargar-costo-produccion-vs-90-excel', 'CostoProduccionVs90Controller@actionDescargarCostoProduccionVs90Excel');

    Route::any('/gestion-costo-servicio-vs-70/{idopcion}', 'CostoServicioVs70Controller@actionGestionCostoServicioVs70');
    Route::any('/ajax-buscar-costo-servicio-vs-70', 'CostoServicioVs70Controller@actionAjaxBuscarCostoServicioVs70');
    Route::any('/descargar-costo-servicio-vs-70-excel', 'CostoServicioVs70Controller@actionDescargarCostoServicioVs70Excel');

    Route::any('/gestion-inventario-vs-20/{idopcion}', 'InventarioVs20Controller@actionGestionInventarioVs20');
    Route::any('/ajax-buscar-inventario-vs-20', 'InventarioVs20Controller@actionAjaxBuscarInventarioVs20');
    Route::any('/descargar-inventario-vs-20-excel', 'InventarioVs20Controller@actionDescargarInventarioVs20Excel');
    Route::any('/ajax-ver-compras-cuenta-vs-20', 'InventarioVs20Controller@actionAjaxVerComprasCuenta');
    Route::any('/ajax-ver-ventas-cuenta-vs-20', 'InventarioVs20Controller@actionAjaxVerVentasCuenta');
    Route::any('/ajax-ver-ingresos-internos-cuenta-vs-20', 'InventarioVs20Controller@actionAjaxVerIngresosInternosCuenta');
    Route::any('/ajax-ver-salidas-internas-cuenta-vs-20', 'InventarioVs20Controller@actionAjaxVerSalidasInternasCuenta');
    Route::any('/ajax-ver-salidas-contables-cuenta-vs-20', 'InventarioVs20Controller@actionAjaxVerSalidasContablesCuenta');

    // Rutas para Distribución 90
    Route::any('/gestion-distribucion-90/{idopcion}', 'Distribucion90Controller@actionGestionDistribucion90');
    Route::any('/ajax-buscar-distribucion-90', 'Distribucion90Controller@actionAjaxBuscarDistribucion90');
    Route::any('/descargar-distribucion-90-excel', 'Distribucion90Controller@actionDescargarDistribucion90Excel');

    Route::any('/gestion-situacion-financiera/{idopcion}', 'ReporteController@actionGestionSituacionFinanciera');
    Route::any('/ajax-buscar-situacion-financiera', 'ReporteController@actionAjaxBuscarSituacionFinanciera');
    Route::any('/descargar-situacion-financiera-excel', 'ReporteController@actionSituacionFinancieraExcel');
    Route::any('/ajax-generar-situacion-financiera', 'ReporteController@actionAjaxGenerarSituacionFinanciera');
    Route::any('/ajax-generar-balance-comprobacion', 'ReporteController@actionAjaxGenerarBalanceComprobacion');

    Route::any('/gestion-conciliacion-operacion-caja-banco/{idopcion}', 'ReporteController@actionGestionConciliacionOperacionCajaBanco');
    Route::any('/ajax-buscar-conciliacion-operacion-caja-banco', 'ReporteController@actionAjaxBuscarConciliacionOperacionCajaBanco');
    Route::any('/descargar-conciliacion-operacion-caja-banco-excel', 'ReporteController@actionDescargarConciliacionOperacionCajaBancoExcel');
    Route::any('/ajax-combo-caja-banco-xreferencia', 'ReporteController@actionAjaxComboCajaBancoXReferencia');
    Route::any('/ajax-detalle-operacion-caja-banco', 'ReporteController@actionAjaxDetalleOperacionCajaBanco');
    Route::any('/ajax-formulario-editar-asiento-contable', 'ReporteController@actionAjaxFormularioEditarAsientoContable');
    Route::any('/ajax-guardar-asiento-contable', 'ReporteController@actionAjaxGuardarAsientoContable');
    Route::any('/ajax-invertir-debe-haber-asiento', 'ReporteController@actionAjaxInvertirDebeHaberAsiento');
    Route::any('/ajax-sincronizar-cuenta-asiento-operativo', 'ReporteController@actionAjaxSincronizarCuentaAsientoOperativo');
    Route::any('/ajax-cambiar-cuenta-movimiento-asiento', 'ReporteController@actionAjaxCambiarCuentaMovimientoAsiento');
    Route::any('/ajax-recalcular-asiento-dolares-operacion', 'ReporteController@actionAjaxRecalcularAsientoDolaresOperacion');

    Route::any('/gestion-de-estado-situacion-financiera-nuevo/{idopcion}', 'ReporteController@actionGestionSituacionFinancieraNuevo');
    Route::any('/ajax-buscar-situacion-financiera-nuevo', 'ReporteController@actionAjaxBuscarSituacionFinancieraNuevo');
    Route::any('/descargar-situacion-financiera-excel-nuevo', 'ReporteController@actionSituacionFinancieraExcelNuevo');
    Route::any('/descargar-detalle-cuenta-financiera-excel', 'ReporteController@actionDescargarDetalleCuentaFinancieraExcel');

    Route::any('/gestion-situacion-financiera-operativo/{idopcion}', 'ReporteController@actionGestionSituacionFinancieraOperativo');
    Route::any('/gestion-comparacion-situacion-financiera-operativo/{idopcion}', 'ReporteController@actionCompararSituacionFinancieraOperativo');
    Route::any('/ajax-buscar-situacion-financiera-operativo', 'ReporteController@actionAjaxBuscarSituacionFinancieraOperativo');
    Route::any('/descargar-comparar-situacion-financiera-operativo', 'ReporteController@actionAjaxCompararSituacionFinancieraOperativo');
    Route::any('/descargar-situacion-financiera-operativo-excel', 'ReporteController@actionSituacionFinancieraOperativoExcel');

    // SITUACION FINANCIERA NAVA
    Route::any('/reporte-sf-nava/{idopcion}', 'SituacionFinancieraNavaController@actionGestionSituacionFinanciera');
    Route::any('/ajax-buscar-situacion-financiera-nava', 'SituacionFinancieraNavaController@actionAjaxBuscarSituacionFinanciera');
    Route::any('/descargar-situacion-financiera-nava-excel', 'SituacionFinancieraNavaController@actionSituacionFinancieraExcel');

    // COMPARATIVA NAVA SIC SALDOS
    Route::any('/reporte-comparativa-nava-sic/{idopcion}', 'ReporteComparativaNavaSicController@actionGestionReporte');
    Route::any('/ajax-buscar-comparativa-nava-sic', 'ReporteComparativaNavaSicController@actionAjaxBuscarReporte');
    Route::any('/descargar-comparativa-nava-sic-excel', 'ReporteComparativaNavaSicController@actionDescargarReporteExcel');

    Route::any('/gestion-resultado-funcion/{idopcion}', 'ReporteController@actionGestionResultadoFuncion');
    Route::any('/ajax-buscar-resultado-funcion', 'ReporteController@actionAjaxBuscarResultadoFuncion');
    Route::any('/descargar-resultado-funcion-excel', 'ReporteController@actionResutadoFuncionExcel');
    Route::any('/ajax-generar-estado-resultados', 'ReporteController@actionAjaxGenerarEstadoResultados');

    Route::any('/consulta-ingresos-mensuales/{idopcion}', 'ReporteController@actionGestionIngresosMensuales');
    Route::any('/ajax-buscar-ingresos-mensuales', 'ReporteController@actionAjaxBuscarIngresosMensuales');
    Route::any('/descargar-ingresos-mensuales-excel', 'ReporteController@actionIngresoMensualExcel');

    // REPORTE PAGOS VENTAS REFERENCIAS
    Route::any('/reporte-pagos-ventas-referencias/{idopcion}', 'ReportePagosVentasReferenciasController@actionReportePagosVentasReferencias');
    Route::any('/ajax-buscar-pagos-ventas-referencias', 'ReportePagosVentasReferenciasController@actionAjaxBuscarPagosVentasReferencias');
    Route::any('/descargar-pagos-ventas-referencias-excel', 'ReportePagosVentasReferenciasController@actionDescargarPagosVentasReferenciasExcel');

	Route::any('/gestion-almacen-activos/{idopcion}', 'AlmacenActivoFijoController@actionListarActivosFijos');
	Route::any('/registrar-activo-fijo/{idopcion}/{idproducto}/{iddocumento}/{cantidad}', 'ActivoFijoController@registrarActivoFijo');
	Route::any('/registrar-activo-compuesto/{idopcion}/{iddocumento}', 'ActivoFijoController@registrarActivoCompuesto');
	Route::any('/gestion-almacen-activos-transferidos/{idopcion}', 'AlmacenActivoFijoTransferidoController@actionListarActivosFijosTransferidos');
	Route::any('/mis-transferencias-activos/{idopcion}', 'AlmacenActivoFijoTransferidoController@actionListarMisTransferencias');
	Route::any('/activos-asignados/{idopcion}', 'AlmacenActivoFijoTransferidoController@actionListarActivosAsignados');
	Route::any('/modificar-activo-fijo/{idopcion}/{idactivofijo}', 'ActivoFijoController@modificarActivoFijo');
	Route::any('/modificar-obra/{idopcion}/{idactivofijo}', 'ActivoFijoController@modificarObra');
	Route::post('/iniciar-depreciacion-obra/{idopcion}', 'ActivoFijoController@iniciarDepreciacionObra');
	Route::any('/depreciacion-activo-fijo/{idopcion}', 'DepreciacionActivoFijoController@DepreciarActivosFijos');
    Route::any('/catalogo-activos-fijos/{idopcion}', 'ActivoFijoController@catalogoActivosFijos');
	Route::any('/ajaxbuscarcatalogo', 'ActivoFijoController@AjaxCatalogoActivosFijos');

    // PORCENTAJE DEPRECIACION CATEGORIA ACTIVO FIJO
    Route::any('/porcentaje-depreciacion/{idopcion}', 'CategoriaActivoFijoController@actionListarPorcentajeDepreciacion');
    Route::any('/ajax-guardar-porcentaje-depreciacion', 'CategoriaActivoFijoController@actionAjaxGuardarPorcentajeDepreciacion');
    Route::any('/ajax-listar-porcentaje-depreciacion', 'CategoriaActivoFijoController@actionAjaxListarPorcentajeDepreciacion');
    Route::any('/descargar-excel-porcentaje-depreciacion/{idopcion}', 'CategoriaActivoFijoController@actionDescargarExcelPorcentajeDepreciacion');

	Route::any('/registrar-obra-activo-fijo/{idopcion}', 'ActivoFijoController@registrarObraActivoFijo');
	Route::any('/reporte-activos-fijos/{idopcion}', 'ExportarFormatoIatrController@reporteFormatoIATR');
	Route::any('/reporte-formato-contable/{idopcion}', 'ExportarFormatoIatrController@reporteFormatoIATR');
	Route::any('/reporte-formato-iach/{idopcion}', 'ExportarFormatoIachController@reporteFormatoIACH');
	Route::any('/exportar-formato-iatr', 'ExportarFormatoIatrController@exportarFormatoIATR');
    Route::any('/exportar-formato-iach', 'ExportarFormatoIachController@exportarFormatoIACH');
	Route::any('/ajax-consultar-recibe-obra-activo', 'AlmacenActivoFijoController@actionAjaxConsultaRecibeObra');

    Route::any('/importar-asientos-activos-fijos', 'ImportadorAsientosActivosFijos@index');


    Route::any('/gestion-resultado-naturaleza/{idopcion}', 'ReporteController@actionGestionResultadoNaturaleza');
    Route::any('/ajax-buscar-resultado-naturaleza', 'ReporteController@actionAjaxBuscarResultadoNaturaleza');
    Route::any('/descargar-resultado-naturaleza-excel', 'ReporteController@actionResutadoNaturalezaExcel');

    Route::any('/gestion-pago-itf/{idopcion}', 'ItfController@actionListarItf');
    Route::any('/ajax-registro-itf', 'ItfController@actionAjaxRegistroItf');
    Route::any('/ajax-modal-configuracion-itf-cuenta-contable', 'ItfController@actionAjaxModalConfiguracionItfCuentaContable');
    Route::any('/itf-guardar-data', 'ItfController@actionItfGuardarData');
    Route::any('/itf-guardar-data/{idopcion}', 'ItfController@actionGuardarItfCuentaContable');

    Route::any('/gestion-pago-comisiones/{idopcion}', 'ComisionesController@actionListarComisiones');
    Route::any('/ajax-registro-comisiones', 'ComisionesController@actionAjaxRegistroComisiones');
    Route::any('/ajax-modal-configuracion-comisiones-cuenta-contable', 'ComisionesController@actionAjaxModalConfiguracionComisionesCuentaContable');
    Route::any('/comisiones-guardar-data', 'ComisionesController@actionComisionesGuardarData');
    Route::any('/comisiones-guardar-data/{idopcion}', 'ComisionesController@actionGuardarComisionesCuentaContable');

    // GESTION CATEGORIA SERVICIOS CONTABILIDAD
    Route::any('/gestion-categoria-servicio-contabilidad/{idopcion}', 'ConfiguracionServicioContabilidadController@actionListarCategoriaServicioContabilidad');
    Route::any('/ajax-listar-categoria-servicio-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxListarCategoriaServicioContabilidad');
    Route::any('/ajax-listar-detalle-categoria-servicio-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxListarDetalleCategoriaServicioContabilidad');
    Route::any('/ajax-guardar-categoria-servicio-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxGuardarCategoriaServicioContabilidad');
    Route::any('/gestion-servicio-contabilidad/{idopcion}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidad');
    Route::any('/ajax-listar-servicio-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioContabilidad');
    Route::any('/ajax-listar-detalle-servicio-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxListarDetalleServicioContabilidad');
    Route::any('/ajax-guardar-servicio-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxGuardarServicioContabilidad');
    Route::any('/gestion-servicio-contabilidad-osiris/{idopcion}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidadOsiris');
    Route::any('/ajax-listar-servicio-contabilidad-osiris', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioContabilidadOsiris');
    Route::any('/ajax-listar-servicio-categoria', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioCombo');
    Route::any('/ajax-listar-servicio-categoria-modal', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioComboModal');
    Route::any('/ajax-listar-detalle-servicio-contabilidad-osiris', 'ConfiguracionServicioContabilidadController@actionAjaxListarDetalleServicioContabilidadOsiris');
    Route::any('/ajax-listar-detalle-documentos-asociados', 'ConfiguracionServicioContabilidadController@actionAjaxListarDocumentosAsociados');
    Route::any('/ajax-guardar-servicio-contabilidad-osiris', 'ConfiguracionServicioContabilidadController@actionAjaxGuardarServicioContabilidadOsiris');
    Route::any('/ajax-familia-subfamilia-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxListarFamiliaSubFamilia');
    Route::any('/ajax-subfamilia-xfamilia-contabilidad', 'ConfiguracionServicioContabilidadController@actionAjaxListarSubFamiliaxFamilia');
    Route::any('/ajax-familia-subfamilia-contabilidad-listar', 'ConfiguracionServicioContabilidadController@actionAjaxListarFamiliaSubFamiliaListar');
    Route::any('/ajax-subfamilia-xfamilia-contabilidad-listar', 'ConfiguracionServicioContabilidadController@actionAjaxListarSubFamiliaxFamiliaListar');

    Route::any('/gestion-servicio-contabilidad-osiris-compras/{idopcion}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidadOsirisCompras');
    Route::any('/gestion-servicio-contabilidad-osiris-compras-config/{idopcion}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidadOsirisComprasConfigurado');
    Route::any('/ajax-listar-servicio-contabilidad-osiris-compras', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioContabilidadOsirisCompras');
    Route::any('/ajax-listar-servicio-contabilidad-osiris-compras-config', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioContabilidadOsirisComprasConfigurado');
    Route::any('/gestion-servicio-contabilidad-osiris-ventas/{idopcion}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidadOsirisVentas');
    Route::any('/gestion-servicio-contabilidad-osiris-ventas-config/{idopcion}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidadOsirisVentasConfigurado');
    Route::any('/ajax-listar-servicio-contabilidad-osiris-ventas', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioContabilidadOsirisVentas');
    Route::any('/ajax-listar-servicio-contabilidad-osiris-ventas-config', 'ConfiguracionServicioContabilidadController@actionAjaxListarServicioContabilidadOsirisVentasConfigurado');
    Route::any('/gestion-servicio-contabilidad-osiris-compras/{idopcion}/{anio}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidadOsirisComprasAnio');
    Route::any('/gestion-servicio-contabilidad-osiris-ventas/{idopcion}/{anio}', 'ConfiguracionServicioContabilidadController@actionListarServicioContabilidadOsirisVentasAnio');

    Route::any('/gestion-pago-intereses-prestamo/{idopcion}', 'InteresesPrestamoController@actionListarInteresesPrestamo');
    Route::any('/ajax-registro-intereses-prestamo', 'InteresesPrestamoController@actionAjaxRegistroInteresesPrestamo');
    Route::any('/ajax-modal-configuracion-intereses-prestamo-cuenta-contable', 'InteresesPrestamoController@actionAjaxModalConfiguracionInteresesPrestamoCuentaContable');
    Route::any('/intereses-prestamo-guardar-data', 'InteresesPrestamoController@actionInteresesPrestamoGuardarData');
    Route::any('/intereses-prestamo-guardar-data/{idopcion}', 'InteresesPrestamoController@actionGuardarInteresesPrestamoCuentaContable');
    Route::any('/detalle-intereses-prestamo/{idopcion}', 'InteresesPrestamoController@actionDetalleInteresesPrestamo');

    Route::any('/gestion-pago-leasing/{idopcion}', 'LeasingController@actionListarLeasing');
    Route::any('/ajax-registro-leasing', 'LeasingController@actionAjaxRegistroLeasing');
    Route::any('/ajax-modal-configuracion-leasing-cuenta-contable', 'LeasingController@actionAjaxModalConfiguracionLeasingCuentaContable');
    Route::any('/leasing-guardar-data', 'LeasingController@actionLeasingGuardarData');
    Route::any('/leasing-guardar-data/{idopcion}', 'LeasingController@actionGuardarLeasingCuentaContable');

    Route::any('/gestion-pago-multa-sunat/{idopcion}', 'MultaSunatController@actionListarMultaSunat');
    Route::any('/ajax-registro-multa-sunat', 'MultaSunatController@actionAjaxRegistroMultaSunat');
    Route::any('/ajax-modal-configuracion-multa-sunat-cuenta-contable', 'MultaSunatController@actionAjaxModalConfiguracionMultaSunatCuentaContable');
    Route::any('/multa-sunat-guardar-data', 'MultaSunatController@actionMultaSunatGuardarData');
    Route::any('/multa-sunat-guardar-data/{idopcion}', 'MultaSunatController@actionGuardarMultaSunatCuentaContable');


    //PLANILLA ASIENTOS CONTABLES
    Route::any('/gestion-de-conciliar-cuentas/Gvy', 'GestionConciliarCuentasController@actionGestionGvy');
    Route::post('/gestion-de-conciliar-cuentas/Gvy/import', 'GestionConciliarCuentasController@actionImportExcel');
    Route::any('/gestion-de-conciliar-bancas/{idopcion}', 'GestionConciliarBancasController@actionGestionBancas');
    Route::any('/gestion-de-conciliar-6090/{idopcion}', 'GestionConciliar6090Controller@actionGestion6090');
    Route::any('/gestion-de-cuadre-caje-banco/{idopcion}', 'CajaBancoCuadreController@actionListarCuadreCajaBanco');
    Route::any('/ajax-combo-caja-banco-periodo', 'CajaBancoCuadreController@actionAjaxComboCajaBancoPeriodo');
    Route::any('/ajax-lista-cuadre-caja-banco', 'CajaBancoCuadreController@actionAjaxListaCuadreCajaBanco');
    Route::post('/ajax-generar-asiento-cuadre-cajabanco', 'CajaBancoCuadreController@actionAjaxGenerarAsientoCuadreCajaBanco');
    Route::post('/ajax-generar-asientos-pendientes-lote', 'CajaBancoCuadreController@actionAjaxGenerarAsientosPendientesLote');
    Route::post('/ajax-modal-detalle-asiento-cuadre', 'CajaBancoCuadreController@actionAjaxModalDetalleAsiento');
    Route::post('/ajax-guardar-cambio-cuenta-cuadre', 'CajaBancoCuadreController@actionAjaxGuardarCambioCuenta');
    Route::get('/detalle-asiento-cuadre/{id}', 'CajaBancoCuadreController@actionDetalleAsientoCuadre');
    Route::any('/descargar-excel-detalle-6090/{cta6}/{cta9?}', 'GestionConciliar6090Controller@actionDescargarDetalle6090');

    // Cuadre Debe Haber
    Route::any('/gestion-de-cuadre-debe-haber/{idopcion}', 'CuadreDebeHaberController@actionListarCuadreDebeHaber');

    // Cuadre Modelo
    Route::any('/gestion-cuadre-modelo/{idopcion}', 'CuadreModeloController@actionListarCuadreModelo');
    Route::any('/ajax-lista-cuadre-modelo', 'CuadreModeloController@actionAjaxListaCuadreModelo');
    Route::any('/ajax-validar-cuadre-modelo', 'CuadreModeloController@actionAjaxValidarCuadreModelo');
    Route::any('/ajax-combo-asiento-modelo', 'CuadreModeloController@actionAjaxComboAsientoModelo');
    Route::any('/exportar-excel-cuadre-modelo', 'CuadreModeloController@actionExportarCuadreModeloExcel');

    // CONCILIACION NAVA
    Route::any('/gestion-conciliacion-nava/{idopcion}', 'GestionConciliacionNavaController@actionGestionOgg');
    Route::any('/ajax-importar-excel-conciliacion-nava', 'GestionConciliacionNavaController@actionAjaxImportarExcel');
    Route::any('/ajax-buscar-lista-ple-nava', 'GestionConciliacionNavaController@actionAjaxBuscarListaPle');
    Route::any('/descargar-archivo-ple-nava', 'GestionConciliacionNavaController@actionDescargarArchivoPle');
    Route::any('/ajax-verificar-carga-existente-nava', 'GestionConciliacionNavaController@actionAjaxVerificarCargaExistente');
    Route::any('/ajax-lista-cuadre-debe-haber', 'CuadreDebeHaberController@actionAjaxListaCuadreDebeHaber');
    Route::post('/ajax-detalle-movimientos-cuadre-dh', 'CuadreDebeHaberController@actionAjaxDetalleMovimientosDH');

    Route::any('/gestion-trabajador-centro-costo/{idopcion}', 'PlanillaController@actionListarTrabajador');
    Route::any('/gestion-asiento-planilla/{idopcion}', 'PlanillaController@actionListarAsientoPlanilla');
    Route::any('/gestion-configuracion-centro-costo-trabajador/{idopcion}/{idperiodo}', 'PlanillaController@actionConfiguracionCentroCostoTrabajador');
    Route::post('/ajax-modificar-cargos-masivo', 'PlanillaController@actionModificarCargosMasivo');

    Route::any('/descargar-declaracion-plame/{idopcion}/{periodo_id}', 'PlanillaController@actionDescargarDeclaracionPlame');
    Route::any('/descargar-planilla/{idopcion}/{periodo_id}', 'PlanillaController@actionDescargarPlanilla');
    Route::any('/descargar-vacaciones/{idopcion}/{periodo_id}/{empresa_id}', 'PlanillaController@actionDescargarVacaciones');


    Route::any('/ajax-modal-asiento-planilla-crear', 'PlanillaController@actionAjaxModalListarCrearPlanilla');
    Route::any('/ajax-modal-asiento-liquidacion-crear', 'PlanillaController@actionAjaxModalListarCrearLiquidacion');
    Route::any('/ajax-modal-asiento-gratificacion-crear', 'PlanillaController@actionAjaxModalListarCrearGratificacion');
    Route::any('/ajax-modal-asiento-cts-crear', 'PlanillaController@actionAjaxModalListarCts');

    Route::any('/asiento-planilla-crear-acumulado', 'PlanillaController@actionCrearAcumuladoPlanilla');


    Route::any('/ajax-modal-verificacion-planilla-crear', 'PlanillaController@actionAjaxModalListarCrearVerificacionPlanilla');
    Route::any('/decargar-veificacion-ajuste/{anio}', 'PlanillaController@actionAjaxModalExcelVerificacionPlanilla');


    Route::any('/planilla-guardar-data/{idopcion}', 'PlanillaController@actionGuardarPlanillaCuentaContable');

    Route::any('/ajax-modal-asiento-vacaciones-crear', 'PlanillaController@actionAjaxModalListarVacaciones');

    Route::any('/GenerarKardexPT', 'ReporteContabilidadController@GenerarKardexPT');
    Route::any('/GenerarHojaCostos', 'HojaCostosController@GenerarHojaCostos');

    Route::any('/ProcesarCostosProduccion', 'ReporteContabilidadController@ProcesarCostosProduccionDiario');
    Route::any('/ReprocesarCostosProduccion', 'ReporteContabilidadController@ReprocesarCostosProduccion');
    Route::any('/ProcesarCascara', 'ReporteContabilidadController@ProcesarCascara');
    Route::any('/ValidarCostosProduccion', 'ReporteContabilidadController@ValidarCostosProduccion');
    Route::any('/ResumenCostosProduccion', 'ReporteContabilidadController@ResumenCostosProduccion');

	Route::any('/gestion-resumen-costo/{idopcion}', 'ReporteContabilidadController@actionGestionResumenCostoProduccion');
	Route::any('/descargar-resumen-costo/{fec_ini}/{fec_fin}/{codCentro}/{tipo}', 'ReporteContabilidadController@actionDescargarResumenCostoProduccion');
	Route::any('/ajax-resumen-costo', 'ReporteContabilidadController@actionAjaxResumenCosto');
	Route::any('/ajax-costo-produccion', 'ReporteContabilidadController@actionAjaxCostoProduccion');
	Route::any('/ajax-costo-produccion-lote', 'ReporteContabilidadController@actionAjaxCostoProduccionLote');

	Route::any('/gestion-comparacion-hoja-validacion/{idopcion}', 'ComparacionHojaValidacionCostoController@actionGestionComparacion');
	Route::any('/descargar-comparacion-hoja-validacion/{fec_ini}/{fec_fin}/{codCentro}', 'ComparacionHojaValidacionCostoController@actionDescargarComparacion');
	Route::any('/ajax-comparacion-hoja-validacion', 'ComparacionHojaValidacionCostoController@actionAjaxComparacion');
	Route::any('/ajax-detalle-comparacion-hoja-validacion', 'ComparacionHojaValidacionCostoController@actionAjaxDetalleComparacion');
	Route::any('/descargar-detalle-comparacion-hoja-validacion/{fec_ini}/{fec_fin}/{codCentro}/{proceso}/{columna}', 'ComparacionHojaValidacionCostoController@actionDescargarDetalleComparacion');

	Route::any('/costo-produccion-maquila/{idProduccion}', 'ReporteContabilidadController@actionCostoProduccionMaquila');

    Route::any('/enviocorreos', 'CorreoController@enviocorreo');
    Route::any('/pruebaquery', 'PruebaController@pruebas');
    Route::any('/power-bi', 'PruebaController@indicadoresISL');

    Route::any('/ProcesarKardexCascara', 'ReporteContabilidadController@ProcesarKardexCascara');
    Route::any('/descargar-kardex-cascara-ctble/{fec_ini}/{fec_fin}/{codEmp}/{codCentro}/{tipo}/{codProceso}', 'ReporteContabilidadController@actionDescargarKardexCascaraCtble');

    Route::any('/ProcesarDescuentoMatAuxiliares', 'ReporteContabilidadController@ProcesarDescuentoMatAuxiliares');


    Route::get('buscarproducto', function (Illuminate\Http\Request $request) {
        $term = $request->term ?: '';

        $tags = App\Modelos\ALMProducto::where('COD_ESTADO', '=', 1)
            ->where('NOM_PRODUCTO', 'like', '%' . $term . '%')
            ->whereIn('IND_MATERIAL_SERVICIO', ['M', 'S'])
            ->take(100)
            ->pluck('NOM_PRODUCTO', 'COD_PRODUCTO');

        $valid_tags = [];
        foreach ($tags as $id => $tag) {
            $valid_tags[] = ['id' => $id, 'text' => $tag];
        }
        return \Response::json($valid_tags);
    });


    Route::get('buscardetraccion', function (Illuminate\Http\Request $request) {


        $term = $request->term ?: '';

        $tags = App\Modelos\STDEmpresa::where('COD_ESTADO', '=', 1)
            ->where('IND_PROVEEDOR', '=', 1)
            ->select(DB::raw(" (NRO_DOCUMENTO + ' - ' + NOM_EMPR) as NOM_EMPR , NRO_DOCUMENTO"))
            ->where('NOM_EMPR', 'like', '%' . $term . '%')
            ->orWhere('NRO_DOCUMENTO', 'like', '%' . $term . '%')
            ->take(100)
            ->pluck('NOM_EMPR', 'NRO_DOCUMENTO');
        $valid_tags = [];
        foreach ($tags as $id => $tag) {
            $valid_tags[] = ['id' => $id, 'text' => $tag];
        }
        return \Response::json($valid_tags);
    });

    Route::any('/gestion-situacion-financiera-cuenta-saldo/{idopcion}', 'SituacionFinancieraCuentaSaldoController@actionSituacionFinancieraCuentaSaldo');
    Route::post('/ajax-buscar-situacion-financiera-cuenta-saldo', 'SituacionFinancieraCuentaSaldoController@actionAjaxBuscarSituacionFinancieraCuentaSaldo');
    Route::post('/ajax-preload-situacion-financiera-cuenta-saldo', 'SituacionFinancieraCuentaSaldoController@actionAjaxPreloadReporteAdmin');
    Route::post('/descargar-situacion-financiera-cuenta-saldo-excel', 'SituacionFinancieraCuentaSaldoController@actionDescargarSituacionFinancieraCuentaSaldoExcel');
    Route::post('/descargar-detalle-comparativo-empresa-excel', 'SituacionFinancieraCuentaSaldoController@actionDescargarDetalleComparativoEmpresaExcel');
    Route::any('/gestion-validar-bancos-cajas/{idopcion}', 'CajaBancoCuadreController@actionValidarBancosCajas');
    Route::post('/ajax-buscar-validar-bancos-cajas', 'CajaBancoCuadreController@actionAjaxBuscarValidarBancosCajas');
    Route::post('/ajax-lista-asientos-bancos-cajas', 'CajaBancoCuadreController@actionAjaxListaAsientosBancosCajas');
    Route::post('/ajax-modal-lista-asientos-bancos-cajas', 'CajaBancoCuadreController@actionAjaxModalListaAsientosBancosCajas');
    Route::post('/ajax-modal-lista-asientos-bancos-cajas', 'CajaBancoCuadreController@actionAjaxModalListaAsientosBancosCajas');
    Route::post('/ajax-modal-detalle-asiento-bancos-cajas', 'CajaBancoCuadreController@actionAjaxModalDetalleAsientoBancosCajas');
    Route::get('/lista-asientos-bancos-cajas', 'CajaBancoCuadreController@actionListaAsientosBancosCajas');
    Route::post('/excel-validar-bancos-cajas/{idopcion}', 'CajaBancoCuadreController@actionExcelValidarBancosCajas');
    Route::post('/excel-detallado-bancos-cajas/{idopcion}', 'CajaBancoCuadreController@actionExcelDetalladoBancosCajas');

    Route::any('/gestion-compensaciones-cuentas/{idopcion}', 'CompensacionCuentaController@actionListarCompensaciones');
    Route::any('/ajax-gestion-compensaciones-cuentas', 'CompensacionCuentaController@actionAjaxListarCompensaciones');
    Route::post('/excel-gestion-compensaciones-cuentas', 'CompensacionCuentaController@actionExcelCompensaciones');
    Route::any('/ajax-buscar-compensaciones-contables', 'CompensacionCuentaController@actionAjaxBuscarCompensacionesContables');
    Route::any('/ajax-ver-detalle-compensacion', 'CompensacionCuentaController@actionAjaxVerDetalleCompensacion');
    Route::post('/ajax-generar-asiento-compensacion-individual', 'CompensacionCuentaController@actionAjaxGenerarAsientoCompensacionIndividual');
    Route::post('/ajax-generar-asientos-compensacion-lote', 'CompensacionCuentaController@actionAjaxGenerarAsientosCompensacionLote');
    Route::post('/excel-compensaciones-contables', 'CompensacionCuentaController@actionExcelCompensacionesContables');
    Route::any('/gestion-de-terceros-titulares/{idopcion}', 'TercerosTitularesController@actionListarTercerosTitulares');
    Route::post('/ajax-reporte-terceros-titulares', 'TercerosTitularesController@actionAjaxReporteTercerosTitulares');
    Route::post('/descargar-excel-terceros-titulares', 'TercerosTitularesController@actionDescargarExcelTercerosTitulares');

    Route::any('/gestion-de-nci-ndi/{idopcion}', 'NciNdiController@actionListarNciNdi');
    Route::post('/ajax-reporte-nci-ndi', 'NciNdiController@actionAjaxReporteNciNdi');
    Route::post('/descargar-excel-nci-ndi', 'NciNdiController@actionDescargarExcelNciNdi');

    Route::any('/gestion-de-verificacion-compra-venta/{idopcion}', 'VerificacionCompraVentaController@actionListarVerificacion');
    Route::post('/ajax-reporte-verificacion-compra-venta', 'VerificacionCompraVentaController@actionAjaxReporteVerificacion');
    Route::post('/descargar-excel-verificacion-compra-venta', 'VerificacionCompraVentaController@actionDescargarExcelVerificacion');

    Route::any('/gestion-de-compras-sin-cpe/{idopcion}', 'ComprasSinCpeController@actionListarComprasSinCpe');
    Route::post('/ajax-reporte-compras-sin-cpe', 'ComprasSinCpeController@actionAjaxReporteComprasSinCpe');
    Route::post('/descargar-excel-compras-sin-cpe', 'ComprasSinCpeController@actionDescargarExcelComprasSinCpe');

    Route::any('/ajax-cargar-asiento-conciliacion', 'ReporteController@actionAjaxCargarAsientoConciliacion');
    Route::any('/ajax-guardar-asiento-conciliacion', 'ReporteController@actionAjaxGuardarAsientoConciliacion');
    Route::any('/ajax-obtener-tipo-cambio-fecha', 'ReporteController@actionAjaxObtenerTipoCambioFecha');

    // Saldos Kardex por Procesos a la Fecha
    Route::any('/gestion-saldo-kardex-procesos/{idopcion}', 'SaldoKardexProcesosController@actionListarSaldoKardexProcesos');
    Route::any('/ajax-buscar-saldo-kardex-procesos', 'SaldoKardexProcesosController@actionAjaxBuscarSaldoKardexProcesos');
    Route::any('/descargar-excel-saldo-kardex-procesos', 'SaldoKardexProcesosController@actionDescargarSaldoKardexProcesosExcel');

    // Inventario vs 20
    Route::any('/gestion-inventario-vs-20/{idopcion}', 'InventarioVs20Controller@actionGestionInventarioVs20');
    Route::any('/ajax-buscar-inventario-vs-20', 'InventarioVs20Controller@actionAjaxBuscarInventarioVs20');
    Route::any('/descargar-excel-inventario-vs-20', 'InventarioVs20Controller@actionDescargarInventarioVs20Excel');

    // Gastos Vinculados al Kardex (Cuenta 201111 y extensibles)
    Route::any('/gastos-vinculados-kardex/listado/{idopcion?}', 'GastosVinculadosKardexController@actionListarView')->name('gastosvinculados.listado');

    Route::any('/gastos-vinculados-kardex/obtener-servicios', 'GastosVinculadosKardexController@actionObtenerServiciosCuenta');
    Route::post('/gastos-vinculados-kardex/guardar', 'GastosVinculadosKardexController@actionGuardar');
    Route::any('/gastos-vinculados-kardex/eliminar/{id}', 'GastosVinculadosKardexController@actionEliminar');

    // Reporte de Servicios en Planilla y Cuentas Contables
    Route::any('/reporte-servicios-planilla/{idopcion?}', 'ReporteServicioPlanillaController@actionListarServiciosPlanilla');
    Route::any('/ajax-reporte-servicios-planilla', 'ReporteServicioPlanillaController@actionAjaxListarServiciosPlanilla');
    Route::any('/descargar-reporte-servicios-planilla', 'ReporteServicioPlanillaController@actionDescargarExcel');
    Route::any('/ajax-modal-cambiar-cuenta-gasto', 'ReporteServicioPlanillaController@actionAjaxModalCambiarCuentaGasto');
    Route::any('/ajax-guardar-cuenta-gasto', 'ReporteServicioPlanillaController@actionAjaxGuardarCuentaGasto');

    // Procesar Kardex (Cáscara y Maquilas con histórico y auditoría de caídas)
    Route::group(['prefix' => 'procesar-kardex'], function () {
        Route::get('/listado/{idopcion?}', 'ProcesarKardexController@actionListarView')->name('procesarkardex.listado');
        Route::get('/historico', 'ProcesarKardexController@actionListarHistorico')->name('procesarkardex.historico');
        Route::get('/proceso-activo', 'ProcesarKardexController@actionConsultarProcesoActivo')->name('procesarkardex.activo');
        Route::post('/ejecutar', 'ProcesarKardexController@actionEjecutarProceso')->name('procesarkardex.ejecutar');
        Route::get('/detalle/{id}', 'ProcesarKardexController@actionObtenerDetalle')->name('procesarkardex.detalle');
        Route::delete('/eliminar/{id}', 'ProcesarKardexController@actionEliminarHistorico')->name('procesarkardex.eliminar');
        Route::any('/validar-compras-201111', 'ProcesarKardexController@actionAjaxValidarComprasCuenta201111')->name('procesarkardex.validar201111');
        Route::any('/validar-cuentas-pt', 'ProcesarKardexController@actionAjaxValidarCuentasPT')->name('procesarkardex.validar_pt');
        Route::any('/cif-produccion/obtener-pendientes', 'ProcesarKardexController@actionAjaxObtenerPendientesCif')->name('procesarkardex.cif_pendientes');
        Route::post('/cif-produccion/guardar-asignacion', 'ProcesarKardexController@actionAjaxGuardarAsignacionCif')->name('procesarkardex.cif_guardar');
        Route::post('/cancelar/{id}', 'ProcesarKardexController@actionCancelarProceso')->name('procesarkardex.cancelar');
    });
    Route::any('/gestion-procesar-kardex/{idopcion?}', 'ProcesarKardexController@actionListarView');

});




// Auditoria de Asientos Descuadrados
Route::any('/auditoria-asientos-descuadrados/{idopcion}', 'AuditoriaAsientosDescuadradosController@actionListar');
Route::post('/ajax-auditoria-asientos-descuadrados-buscar', 'AuditoriaAsientosDescuadradosController@actionAjaxBuscar');
Route::post('/ajax-auditoria-asientos-descuadrados-detalle', 'AuditoriaAsientosDescuadradosController@actionAjaxDetalle');
Route::post('/ajax-auditoria-asientos-descuadrados-agregar', 'AuditoriaAsientosDescuadradosController@actionAjaxAgregarLinea');
Route::post('/ajax-auditoria-asientos-descuadrados-anular', 'AuditoriaAsientosDescuadradosController@actionAjaxAnularAsiento');
Route::post('/ajax-auditoria-asientos-descuadrados-compras-sin-asiento', 'AuditoriaAsientosDescuadradosController@actionAjaxComprasSinAsiento');
Route::post('/ajax-auditoria-asientos-descuadrados-reactivar', 'AuditoriaAsientosDescuadradosController@actionAjaxReactivarAsiento');
Route::post('/ajax-auditoria-asientos-descuadrados-tc-diferente', 'AuditoriaAsientosDescuadradosController@actionAjaxTcDiferente');
Route::post('/ajax-auditoria-asientos-descuadrados-recalcular-tc', 'AuditoriaAsientosDescuadradosController@actionAjaxRecalcularTc');
