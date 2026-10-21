# INFORME TÉCNICO Y FUNCIONAL: PROCESO DE GENERACIÓN Y COSTEO DEL KARDEX DE PRODUCCIÓN
**Función Analizada:** `ProcesarKardex_CostoProduccion()` y Ecosistema de Costeo de Producción  
**Sistema:** Sistema Contable Meta (ERP Agroindustrial)  
**Fecha de Elaboración:** Octubre 2026  
**Estado:** Documentación Técnica Exhaustiva (Lógica Real sin Modificaciones)

---

## 1. RESUMEN EJECUTIVO

El presente informe constituye la auditoría técnica y funcional exhaustiva del proceso de generación y costeo del Kardex valorizado de producción, implementado principalmente a través del método [`ReporteContabilidadController::ProcesarKardex_CostoProduccion()`](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1625-L1784) y complementado por los traits [`CostoProduccionTraits`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php), [`CostoProduccionRecalculoTraits`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php), [`CostoProduccionRecalculoCostoServTraits`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoCostoServTraits.php) y diversos procedimientos almacenados en Microsoft SQL Server.

El proceso es responsable de:
1. Reconstruir secuencialmente el inventario valorizado físico y contable mes a mes para múltiples empresas agroindustriales y centros de operación (plantas industriales y almacenes).
2. Valuar las órdenes de producción (`OP`) absorbiendo el costo real de materias primas consumidas, mano de obra de planilla, energía eléctrica, depreciación de maquinaria, servicios indirectos de fabricación (`CIF`), materiales auxiliares directos e indirectos, fletes y estibas, así como envases y bobinas.
3. Distribuir el costo total de fabricación entre los múltiples coproductos y subproductos derivados de la molienda (arroz pilado en distintas calidades, arrocillo, ñelén, polvillo y cascarilla) mediante el **Método del Valor Relativo de Mercado (Net Realizable / Sales Value Method)**.
4. Ajustar deducciones por servicios de maquila facturados a terceros o entre sedes vinculadas (Paso 2), descontando exclusivamente sobre costos indirectos elegibles (Mano de Obra, Energía y Depreciación).
5. Mantener saldos móviles multialmacén y multiproceso mediante el método de **Costo Promedio Ponderado Móvil**, ejecutando divisiones automáticas de movimientos (*split*) en casos de agotamiento de stock por lote.
6. Conciliar y sincronizar los saldos finales mensuales contra la **Ecuación de Costo de Ventas** contable, realizando ajustes proporcionales y corrección de centavos.

---

## 2. ALCANCE Y ARCHIVOS ANALIZADOS

El análisis se fundamentó en la inspección estricta del código fuente activo y procedimientos almacenados en base de datos, abarcando los siguientes componentes:

### 2.1. Controladores y Traits Backend (PHP / Laravel)
- [`app/Http/Controllers/ReporteContabilidadController.php`](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php): Orquestador principal (`ProcesarKardex_CostoProduccion`), gestión de respaldos históricos y restauración de saldos (`GuardarSaldoMes`, `RestaurarSaldoMes`, `GuardarHistoricoSaldosKardex`, `RestaurarHistoricoSaldosKardex`, `GuardarCostoProduccion`).
- [`app/Traits/CostoProduccionTraits.php`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php): Motor central de procesamiento cronológico de movimientos (`LlenarMateriaPrimaKardex`), validaciones bloqueantes de lotes, pre-carga de cascarilla y compactado (`CargarCascarillaKardex`, `LlenarMateriaPrimaKardexCompactado`), costeo de salidas, consumos por unión de lotes (`ActualizarCostoUnion`) y reconciliación de cierre (`SincronizarCierreMesKardex`).
- [`app/Traits/CostoProduccionRecalculoTraits.php`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php): Lógica de costeo industrial en Paso 1 (`RecalcularCostoProduccion_Unitario`), estructuración de componentes de costo (`WEB.COSTO_PRODUCCION_DETALLE`) y prorrateo por valor de mercado.
- [`app/Traits/CostoProduccionRecalculoCostoServTraits.php`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoCostoServTraits.php): Lógica de costeo en Paso 2 (`RecalcularCostoProduccion_Servicios`), deducción de facturación de servicios sobre Mano de Obra, Energía y Depreciación.
- [`app/Traits/EcuacionCostoVentaTraits.php`](file:///c:/laragon/www/meta/app/Traits/EcuacionCostoVentaTraits.php): Ecuación contable de costo de ventas (`Inventario Inicial + Producción + Entradas - Salidas = Inventario Final`).

### 2.2. Procedimientos Almacenados en Base de Datos (SQL Server)
- `WEB.MR_LISTAR_KARDEX_INV_PT`: Extracción de movimientos estándar desde `dbo.tb_DatosKardex` con exclusión de OPs de compactado y pacas.
- `WEB.MR_LISTAR_KARDEX_INV_PACAS`: Extracción exclusiva de movimientos de pacas y compactado.
- `WEB.guardar_costo_produccion`: Transferencia de registros calculados a `WEB.costo_produccion_calculado`.
- `WEB.SERVICIOS_FACTURADO_EMPR_SEDE`: Detección de sedes con facturación de servicios a terceros en el mes.
- `WEB.cargar_cascarilla_kardex`: Generación masiva de movimientos de cascarilla en Kardex.
- `WEB.ObtenerCostoUnionKx`: Cálculo del costo promedio ponderado de lotes fusionados.
- `WEB.obtener_servicio_tpl`: Búsqueda de fletes y estibas vinculados a transferencias locales.
- `WEB.guardar_saldo_mes_bk` y `WEB.restaurar_saldo_mes_bk`: Copias de seguridad y restauración física de tablas maestras de saldos.
- `WEB.HT_MATERIA_PRIMA_PRODUCCION`, `WEB.PROMEDIO_MANO_OBRA`, `WEB.PROMEDIO_DEPRECIACION`, `WEB.servicio_cif_produccion`, `WEB.ObtenerPorcentajeEnergia`, `WEB.COSTO_ENVASE_PRODUCCION`, `WEB.ObtenerUltimoPrecio`.

---

## 3. FLUJO GENERAL DE EJECUCIÓN

### 3.1. Diagrama de Secuencia y Arquitectura del Proceso

```mermaid
flowchart TD
    Start([Inicio: ProcesarKardex_CostoProduccion]) --> Config[Configuración: Año, Rango de Meses, Empresas y Centros]
    Config --> LoopMes[Iterar Mes: p. ej. Mes 4 / Abril]
    
    subgraph PASO_1 [Paso 1: Modo Recálculo 1 - Costeo Integral Base]
        LoopMes --> Backup1[GuardarSaldoMes: Respaldo Histórico de Saldos Iniciales]
        Backup1 --> LoopComb1[Iterar Combinaciones: Empresa x Centro]
        LoopComb1 --> ValidaBloq{Validaciones Bloqueantes}
        ValidaBloq -->|OPs en múltiples periodos| Error1[Abortar con Excepción]
        ValidaBloq -->|OPs con Salida sin Entrada| Error2[Abortar con Excepción]
        ValidaBloq -->|Datos Consistentes| CargaCIF[Cargar CIF: MO, Deprec, Energía, Mat Aux, Flete/Estiba]
        CargaCIF --> PreCasc[CargarCascarillaKardex: Generar Cascarilla con Factor mt_rand]
        PreCasc --> PreComp[LlenarMateriaPrimaKardexCompactado: Procesar Pacas/Compactado]
        PreComp --> BucleMovs[Bucle Cronológico de tb_DatosKardex]
        
        subgraph Movimientos_Loop [Procesamiento por Movimiento]
            BucleMovs --> TipoMov{Tipo de Movimiento}
            TipoMov -->|Entrada 'E'| EntradaProc[Costeo de Entrada: Compras, Transferencias, OPs]
            EntradaProc --> RecalcOP[RecalcularCostoProduccion_Unitario: MP + MO + ENE + DEP + CIF]
            RecalcOP --> UpdSaldoE[Actualizar ALM.SALDO_INICIAL_KARDEX y WEB.KARDEX_SALDO]
            TipoMov -->|Salida 'S'| SalidaProc[Costeo de Salida: Promedio Ponderado Móvil]
            SalidaProc --> CheckStock{¿Stock en Lote Suficiente?}
            CheckStock -->|Sí| UpdSaldoS[Descontar de Lote y Kardex Saldo]
            CheckStock -->|No| SplitSalida[Split: Dividir Salida en Múltiples Lotes/Procesos]
            SplitSalida --> UpdSaldoS
        end
        
        UpdSaldoS --> GuardaCP[GuardarCostoProduccion: SP WEB.guardar_costo_produccion]
        UpdSaldoE --> GuardaCP
        GuardaCP --> FinComb1[Fin Combinación Paso 1]
        FinComb1 --> Backup2[GuardarSaldoMes2: Snapshot Post Paso 1]
    end

    subgraph PASO_2 [Paso 2: Modo Recálculo 2 - Ajuste por Servicios Facturados]
        Backup2 --> CheckServ{¿Existen Sedes con Servicios Facturados?}
        CheckServ -->|No| SincroFinal
        CheckServ -->|Sí| Restaura1[RestaurarSaldoMes: Restaurar Saldos Iniciales del Mes]
        Restaura1 --> LoopComb2[Iterar Sedes Facturadas Válidas]
        LoopComb2 --> LlenarKX2[LlenarMateriaPrimaKardex con esRecalculo = 2]
        LlenarKX2 --> RecalcServ[RecalcularCostoProduccion_Servicios: Descuento en ENE, MO y DEP]
        RecalcServ --> UpdKardex2[Re-calcular Kardex y Saldos]
        UpdKardex2 --> FinComb2[Fin Combinación Paso 2]
    end

    subgraph CIERRE [Cierre y Reconciliación Contable]
        FinComb2 --> SincroFinal[SincronizarCierreMesKardex para todas las Sedes]
        SincroFinal --> ReconciliaEcuacion[Reconciliar Saldo Final vs Ecuación Costo Ventas]
        ReconciliaEcuacion --> AjusteCentavos[Ajuste de Centavos en Producto de Mayor Valor]
    end

    AjusteCentavos --> NextMes{¿Siguiente Mes?}
    NextMes -->|Sí| LoopMes
    NextMes -->|No| End([Fin Exitoso del Proceso])
```

### 3.2. Descripción Paso a Paso del Flujo

1. **Inicialización y Control de Entorno:**
   - [`ReporteContabilidadController.php` L1625-L1653](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1625-L1653): Se remueve el límite de tiempo de ejecución de PHP (`set_time_limit(0)`) y se activa el volcado del búfer de salida (`ob_start()`, `ob_flush()`, `flush()`) para emitir trazas en tiempo real.
   - Parámetros operativos:
     - `$aEmpresa`: Array con empresas a costear (`'IACHEM0000007086'` - Comercial, `'IACHEM0000010394'` - Internacional).
     - `$aCentro`: Array con centros de costo (`'CEN0000000000001'` - Chiclayo, `'CEN0000000000004'` - Rioja, `'CEN0000000000006'` - Bellavista, `'CEN0000000000002'` - Lima).
     - `$paso_proceso`: Bandera selectora (`0` = Ejecuta Paso 1 y Paso 2; `1` = Solo Paso 1; `2` = Solo Paso 2).
     - `$anio`: Año contable configurado (ej. 2026).
     - Rango de meses: Bucle `for ($mes = 4; $mes <= 4; $mes++)` que delimita `$fecha_ini` (primer día del mes) y `$fecha_fin` (último día del mes).

2. **Paso 1: Salvaguarda Inicial y Costeo Integral Base (`esRecalculo = 1`):**
   - **Respaldo de Saldos:** Se invoca [`GuardarSaldoMes($mes, $anio, $aEmpresa, $aCentro)`](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1913-L1970). Este método realiza dos operaciones críticas:
     a) Respalda a nivel relacional en `ALM.SALDO_INICIAL_KARDEX_HISTORIAL` y `WEB.KARDEX_SALDO_HISTORIAL`.
     b) Ejecuta `WEB.guardar_saldo_mes_bk @MES`, clonando físicamente las tablas en snapshots: `ALM.SALDO_INICIAL_KARDEX_MM`, `ALM.REGISTRO_KARDEX_MM`, `web.kardex_saldo_MM`, `web.costo_materia_prima_MM`, `web.costo_produccion_detalle_MM`, `web.costo_produccion_calculado_MM`.
   - **Recorrido de Combinaciones Empresa x Centro:** Se itera cada sede llamando a [`LlenarMateriaPrimaKardex($empresa, $centro, $fecha_ini, $fecha_fin, "1")`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L407-L1664).
   - **Persistencia de Costo Calculado:** Al finalizar cada sede, se llama a [`GuardarCostoProduccion()`](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1592-L1603), que ejecuta el SP `WEB.guardar_costo_produccion`, consolidando los registros con valor no cero de `WEB.costo_produccion_detalle` hacia `WEB.costo_produccion_calculado`.
   - **Snapshot Post-Paso 1:** Al completar todas las sedes, se invoca `GuardarSaldoMes2($mes)` (`WEB.guardar_saldo_mes_02`).

3. **Paso 2: Ajuste por Maquilas y Servicios Facturados (`esRecalculo = 2`):**
   - **Detección de Sedes Facturadas:** Ejecuta [`ServiciosFacturacionEmpresaSede($fecha_ini)`](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1616-L1623) invocando `WEB.SERVICIOS_FACTURADO_EMPR_SEDE`. Si existen sedes del universo procesado con facturación a terceros o entre empresas en `dbo.ServiciosFacturacion`, se activa el Paso 2.
   - **Restauración Selectiva de Saldos:** Para cada sede facturada, se llama a [`RestaurarSaldoMes($mes, $anio, $codEmprFact, $codCentroFact)`](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L2038-L2050) ejecutando `WEB.restaurar_saldo_mes_bk`, reponiendo el stock y costo inicial que existía antes de correr el Paso 1.
   - **Re-ejecución con Modo 2:** Se llama a `LlenarMateriaPrimaKardex(..., "2")`, la cual ejecuta [`RecalcularCostoProduccion_Servicios()`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoCostoServTraits.php#L38-L655). Esta función descuenta el monto facturado proporcionalmente sobre la Energía, Mano de Obra y Depreciación de cada orden, revalorizando las entradas de PT y los saldos móviles.

4. **Cierre de Periodo y Reconciliación con Ecuación de Costo de Ventas:**
   - Para cada combinación Empresa x Centro se invoca [`SincronizarCierreMesKardex()`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L3083-L3250):
     - Sincroniza el costo unitario de las entradas `TIPO = 'E'` en `ALM.REGISTRO_KARDEX` contra la sumatoria real de `WEB.COSTO_PRODUCCION_DETALLE`.
     - Ejecuta la **Ecuación de Costo de Venta** (`ObtenerDataEcuacionCostoVenta`) para los procesos `'MEZCLAARTESANAL'`, `'COMERCIALIZACION'`, `'TEMPORAL'`, `'IMPORTACION'`.
     - Si el saldo final de `WEB.KARDEX_SALDO` difiere de la ecuación contable, aplica un factor de ajuste proporcional sobre todos los productos del proceso y realiza un ajuste fino de centavos sobre el producto de mayor valor.

---

## 4. INVENTARIO DE TABLAS, PROCEDIMIENTOS Y FUNCIONES

### 4.1. Inventario de Tablas de Base de Datos

| Esquema / Tabla | Tipo | Rol en el Proceso | Operaciones Realizadas |
|---|---|---|---|
| `dbo.tb_DatosKardex` | Tabla Maestra / Vista Física | Origen principal de movimientos de inventario crudos del ERP. | `SELECT` masivo vía SPs `MR_LISTAR_KARDEX_INV_PT` y `MR_LISTAR_KARDEX_INV_PACAS`. |
| `ALM.REGISTRO_KARDEX` | Tabla Transaccional | Kardex físico-valorizado calculado. Almacena cada movimiento procesado con su costo unitario final. | `INSERT`, `UPDATE`, `DELETE` (en caso de regeneración de pacas/compactado). |
| `ALM.SALDO_INICIAL_KARDEX` | Tabla de Estado | Control de saldo inicial y remanente continuo por Lote, Almacén, Producto y Proceso (`NOM_MAQ`). | `SELECT`, `INSERT`, `UPDATE`, `DELETE` (durante restauraciones). |
| `WEB.KARDEX_SALDO` | Tabla de Estado | Saldos agregados continuos a nivel de Empresa, Centro, Producto, Proceso y Fecha. Base del CPP. | `SELECT`, `INSERT`, `UPDATE`, `DELETE`. |
| `WEB.COSTO_PRODUCCION_DETALLE` | Tabla Analítica | Hoja de costos desglosada por Orden de Producción (MPR, MNO, ENE, DEP, CSV, AUX, FYE, ENV, BOB). | `DELETE` (por corrida previa), `INSERT` masivo. |
| `WEB.costo_produccion_calculado` | Tabla Consolidada | Copia de `WEB.COSTO_PRODUCCION_DETALLE` filtrada con valores mayores a cero, usada para Paso 2 y reportes. | `DELETE`, `INSERT` (mediante SP `WEB.guardar_costo_produccion`). |
| `WEB.COSTO_MP_UNITARIO` | Tabla de Parámetros | Almacena el costo unitario resultante por producto, orden y proceso (`GuardarCostoMPUnitario`). | `INSERT` / `UPDATE` mediante helper de funciones. |
| `WEB.descuento_servicio_facturado` | Tabla de Auditoría | Registra el detalle del descuento aplicado a ENE, MNO y DEP por servicios facturados en Paso 2. | `DELETE` previo, `INSERT`. |
| `ALM.SALDO_INICIAL_KARDEX_HISTORIAL` | Histórico | Backup relacional de `ALM.SALDO_INICIAL_KARDEX` particionado por `ANIO_HISTORIA` y `MES_HISTORIA`. | `DELETE`, `INSERT`. |
| `WEB.KARDEX_SALDO_HISTORIAL` | Histórico | Backup relacional de `WEB.KARDEX_SALDO` particionado por `ANIO_HISTORIA` y `MES_HISTORIA`. | `DELETE`, `INSERT`. |
| `ALM.SALDO_INICIAL_KARDEX_[MM]` | Snapshot Físico | Tabla temporal física generada por `WEB.guardar_saldo_mes_bk` con el estado del mes previo. | `DROP TABLE`, `SELECT INTO`. |
| `ALM.REGISTRO_KARDEX_[MM]` | Snapshot Físico | Tabla snapshot mensual de movimientos. | `DROP TABLE`, `SELECT INTO`. |
| `WEB.KARDEX_SALDO_[MM]` | Snapshot Físico | Tabla snapshot mensual de saldos móviles. | `DROP TABLE`, `SELECT INTO`. |
| `dbo.tb_ConsumoMatAux` | Transaccional Insumos | Registro de consumos directos de materiales auxiliares por proceso y orden. | `SELECT` (vía `ListarMaterialesAuxiliares`). |
| `dbo.ServiciosFacturacion` | Transaccional Servicios | Registros de facturación de servicios a terceros o sedes del grupo. | `SELECT` (vía `WEB.SERVICIOS_FACTURADO_EMPR_SEDE`). |
| `CMP.ORDEN_PRODUCTO_LOTE` | Transaccional Lotes | Referencia de vinculación de lotes en uniones de arroz en cáscara (`TXT_REFERENCIA`). | `SELECT` (vía `ActualizarCostoUnion`). |
| `CMP.DOCUMENTO_CTBLE` / `CMP.DETALLE_PRODUCTO` | Contable / Compras | Documentos contables y detalles de compras, liquidaciones y facturas de servicios/envases. | `SELECT` (en transferencias, cascarilla y ventas). |

### 4.2. Procedimientos Almacenados y Responsabilidad

| Procedimiento Almacenado | Parámetros | Tablas Involucradas | Responsabilidad Técnica |
|---|---|---|---|
| `WEB.MR_LISTAR_KARDEX_INV_PT` | `@COD_EMPR, @COD_CENTRO, @FEC_INI, @FEC_FIN` | `dbo.tb_DatosKardex` | Retorna los movimientos de inventario excluyendo OPs de compactado y OPs de mezcla artesanal con pacas. Filtra `COD_EMPR = COD_EMPR_PROPIETARIO`. |
| `WEB.MR_LISTAR_KARDEX_INV_PACAS` | `@COD_EMPR, @COD_CENTRO, @FEC_INI, @FEC_FIN` | `dbo.tb_DatosKardex` | Retorna exclusivamente las OPs y lotes de compactado y pacas excluidas en el procedimiento anterior. |
| `WEB.guardar_costo_produccion` | `@COD_EMPR, @COD_CENTRO, @ANIO, @MES` | `ALM.REGISTRO_KARDEX`, `WEB.costo_produccion_detalle`, `WEB.costo_produccion_calculado` | Elimina e inserta en `WEB.costo_produccion_calculado` los registros activos con valor no cero correspondientes a las OPs del periodo. |
| `WEB.SERVICIOS_FACTURADO_EMPR_SEDE` | `@FEC_INI` | `dbo.ServiciosFacturacion` | Identifica qué empresas y centros presentan facturación de servicios en el mes/año de consulta. |
| `WEB.cargar_cascarilla_kardex` | `@FEC_INI, @FEC_FIN, @can_costo, @COD_CENTRO, @COD_EMPR` | `CMP.DOCUMENTO_CTBLE`, `CMP.DETALLE_PRODUCTO`, `ALM.PRODUCTO`, `ALM.REGISTRO_KARDEX` | Inserta movimientos artificiales de entrada ('E' - INGRESO PRODUCCION) y salida ('S' - VENTA) de cascarilla asignando el costo aleatorio inyectado. |
| `WEB.ObtenerCostoUnionKx` | `@COD_LOTE` | `ALM.REGISTRO_KARDEX`, `CMP.ORDEN_PRODUCTO_LOTE` | Calcula el CPP de los lotes consumidos que dieron origen a un lote de unión (`SUM(CAN*COSTO)/SUM(CAN)`). |
| `WEB.obtener_servicio_tpl` | `@cod_orden` | `CMP.REFERENCIA_ASOC`, `CMP.DETALLE_PRODUCTO` | Extrae fletes y estibas asociados a órdenes de transferencia local (`TPL`). |
| `WEB.guardar_saldo_mes_bk` | `@mes` | Tablas maestras `ALM` y `WEB` | Ejecuta sentencias dinámicas DDL (`SELECT INTO`) para crear copias físicas mensuales `_MM`. |
| `WEB.restaurar_saldo_mes_bk` | `@mes, @anio, @cod_empr, @cod_centro` | Tablas maestras y snapshots `_MM` | Borra e inserta los datos desde las tablas snapshot `_MM` para la empresa y centro indicados. |
| `WEB.HT_MATERIA_PRIMA_PRODUCCION` | `@COD_EMPR, @COD_CENTRO, @FEC_INI, @COD_PRODUCCION` | `dbo.tb_DatosKardex`, `ALM.PRODUCTO` | Retorna los insumos consumidos (`IND_IN_OUT = 'I'`) y productos obtenidos (`IND_IN_OUT = 'O'`) de una orden de producción. |
| `WEB.PROMEDIO_MANO_OBRA` | `@TIPO, @COD_EMPR, @COD_CENTRO, @PROCESO, @PERIODO, @FEC_INI, @FEC_FIN` | Planillas de Sueldos | Retorna el total de sueldos pagados en el mes por proceso productivo. |
| `WEB.PROMEDIO_DEPRECIACION` | `@TIPO, @COD_EMPR, @COD_CENTRO, @FEC_INI, @FEC_FIN, @PROCESO` | Activos Fijos | Retorna el monto de depreciación mensual de maquinaria asignada a cada proceso. |
| `WEB.servicio_cif_produccion` | `@TIPO, @COD_EMPR, @COD_CENTRO, @FEC_PERIODO, @PROCESO, @FEC_INI, @FEC_FIN` | Gastos y Servicios Contables | Obtiene saldos de facturas de servicios indirectos asignados a Energía, CIF general o Fletes/Estibas (PERMAI). |
| `WEB.ObtenerPorcentajeEnergia` | `@COD_EMPR, @COD_CENTRO, @PROCESO` | `CON.ENERGIA_PROCESO` | Obtiene la matriz de porcentaje técnico de consumo eléctrico asignado a cada proceso en planta. |
| `WEB.COSTO_ENVASE_PRODUCCION` | `@COD_PRODUCCION` | Movimientos Kardex Envases/Bobinas | Obtiene el costo total consumido de sacos, bolsas y bobinas para la orden. |

---

## 5. MATRIZ COMPLETA DE CONDICIONES DE NEGOCIO

A continuación se detalla cada bifurcación lógica (`if`, `else`, `switch`, ternarios y filtros SQL) identificada en el código fuente que influye directamente en el cálculo, asignación de procesos o generación de movimientos:

| Proceso Productivo | Condición Implementada en Código | Requisito para Cumplirse | Comportamiento si se Cumple | Comportamiento Alternativo | Movimiento / Registro Generado | Tablas Afectadas | Impacto en el Costo |
|---|---|---|---|---|---|---|---|
| **TODOS** | `HAVING COUNT(DISTINCT YEAR(k.FEC_EMISION)*100 + MONTH(k.FEC_EMISION)) > 1` ([L460](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L460)) | Una misma OP presenta movimientos en más de un mes calendario. | **Interrumpe la ejecución** inmediatamente mediante `dd()` o respuesta AJAX de error. No permite procesar. | Continúa con el flujo normal de validación. | Ninguno (Bloqueo previo). | `dbo.tb_DatosKardex` | Previene distorsión del costo mensual al aislar la orden a un único periodo. |
| **TODOS** | `HAVING SUM(CASE WHEN k.TIPO = 'S' THEN 1 ELSE 0 END) > 0 AND SUM(CASE WHEN k.TIPO = 'E' THEN 1 ELSE 0 END) = 0` ([L513](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L513)) | Una OP tiene consumos registrados ('S') pero no tiene ningún ingreso de producto terminado ('E') de tipo `'CPT'`. | **Interrumpe la ejecución** informando que la producción está incompleta. | Continúa al cálculo de CIF. | Ninguno (Bloqueo previo). | `dbo.tb_DatosKardex` | Impide que se consuman materias primas sin transferir su valor a ningún producto obtenido. |
| **FERTILIZANTES** | `(($item["TIP_CON"] === 'FER' \|\| PROCESO === 'FERTILIZANTES') && in_array($cod_centro, ['CEN...001', 'CEN...002']))` ([L612](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L612), [L701](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L701)) | El movimiento es de fertilizantes y el centro es Chiclayo o Lima. | Se ignora el registro (`continue`). No se procesa en Kardex ni suma en la bolsa de CIF. | Se procesa normalmente en Rioja y Bellavista. | Omitido en Kardex de Chiclayo y Lima. | `ALM.REGISTRO_KARDEX` | Los fertilizantes no absorben CIF ni mano de obra industrial en estas sedes. |
| **VARIOS** | `empty($row["PROCESO"])` ([L713-L721](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L713-L721)) | El campo `PROCESO` viene vacío o nulo en `tb_DatosKardex`. | Si `TIP_CON == 'FER'` asigna `'FERTILIZANTES'`; si `'ENV'` asigna `'ENVASES'`; si `'BOB'` asigna `'BOBINAS'`. | Mantiene el valor existente de `PROCESO`. | Actualiza variable en memoria antes de Kardex. | `ALM.REGISTRO_KARDEX` | Garantiza que los insumos absorban y controlen su costo en su cuenta/proceso correspondiente. |
| **MEZCLAARTESANAL** | `$row["COD_CENTRO"] === "CEN0000000000002" && strtoupper($row["OPERACION"]) === "MEZCLAARTESANAL"` ([L744](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L744)) | Operación de mezcla en la sede de Lima. | Fuerza `$row["PROCESO"] = "MEZCLAARTESANAL"` y marca `$asignadoproceso = true`. | Sigue la lógica general de asignación. | Registro Kardex tipificado como MEZCLAARTESANAL. | `ALM.REGISTRO_KARDEX`, `ALM.SALDO_INICIAL_KARDEX` | Asigna costos al centro de beneficio de mezcla artesanal de Lima. |
| **TRANSFERENCIAS** | `stripos($row["OPERACION"], 'TRANSFERENCIA LOCAL') !== false` ([L750](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L750)) | El movimiento de entrada es una transferencia entre almacenes/plantas. | Rastrea la Orden de Salida (`OS`) origen vía `CMP.REFERENCIA_ASOC` y extrae el `TIPO_KX` y `CAN_PRECIO_COSTO` original del Kardex emisor. | Si no encuentra referencia y el lote no es genérico, busca la última salida del lote en Kardex. | Entrada valorizada al costo del origen. | `ALM.REGISTRO_KARDEX`, `ALM.REGISTRO_INVENTARIO` | **Cero distorsión en traslados:** El almacén receptor recibe el costo exacto con que salió del emisor. |
| **COMPRAS / CLQ** | `$row["COD_OPERACION"] == "CLQ" && $row["COSTO_ORI"] > 0` ([L804](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L804)) | Liquidación de compra de materia prima con costo origen registrado. | Fija `$row["CAN_PRECIO_COSTO"] = $row["COSTO_ORI"]` y cancela la búsqueda de costo en saldo. | Busca el costo promedio en el saldo existente. | Entrada de compra liquidada. | `ALM.REGISTRO_KARDEX` | La materia prima ingresa al costo real pactado en la liquidación de compra agrícola. |
| **COMPRAS / VTA** | `in_array($row["OPERACION"], ["COMPRA", "REGULARIZACION INGRESO", ...])` ([L809](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L809)) | Operaciones que traen su propio costo comercial directo. | Cancela `$buscarcosto = false`, respetando el precio de adquisición documentado. | Ejecuta búsqueda en `WEB.KARDEX_SALDO` o última entrada en Kardex. | Entrada por compra / ajuste. | `ALM.REGISTRO_KARDEX` | Conserva el costo de factura del proveedor. |
| **PRODUCCIÓN** | `substr($row["COD_OPERACION"], 0, 3) === "PRO" && $row['TIP_CON'] == "CPT"` ([L842](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L842)) | Entrada de producto terminado generada por una orden de producción. | Si no fue procesada en la corrida, invoca `RecalcularCostoProduccion_Unitario()` (Paso 1) o `_Servicios()` (Paso 2). | Si no es OP, el costo se toma del saldo o compra. | Entrada de Producto Terminado (`TIPO = 'E'`). | `WEB.COSTO_PRODUCCION_DETALLE`, `WEB.COSTO_MP_UNITARIO`, `ALM.REGISTRO_KARDEX` | Determina el costo unitario de fabricación absorbente de toda la orden. |
| **TEMPORAL** | `$row["COD_LOTE"] === "0000000000000000" && OPERACION === "INGRESO POR TRANSFERENCIA DE PRODUCTO TERMINADO"` ([L906](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L906)) | Transferencia sin lote específico de producto terminado. | Fija `$row["PROCESO"] = "TEMPORAL"`. | Mantiene proceso asignado. | Entrada en bolsa TEMPORAL. | `ALM.REGISTRO_KARDEX`, `ALM.SALDO_INICIAL_KARDEX` | Aísla movimientos sin trazabilidad de lote para no contaminar procesos industriales puros. |
| **IMPORTACION** | `$row['COD_PRODUCTO'] === 'PRD0000000016144' && ($row['COD_OPERACION'] == 'CPR' \|\| ...)` ([L911](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L911)) | Arroz importado especial adquirido comercialmente. | Fija `$row["PROCESO"] = "IMPORTACION"`. | Se evalúa regla de comercialización. | Entrada clasificada como IMPORTACION. | `ALM.REGISTRO_KARDEX`, `ALM.SALDO_INICIAL_KARDEX` | Separa los márgenes y costos de arroz importado del arroz pilado nacional. |
| **COMERCIALIZACIÓN** | `($row['COD_OPERACION'] == "CPR" \|\| ...) && !in_array($row['TIP_CON'], ['FER', 'ENV', 'BOB'])` ([L917](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L917)) | Compras de mercadería que no son fertilizantes, envases ni bobinas. | Fija `$row["PROCESO"] = "COMERCIALIZACION"`. | Conserva su proceso respectivo. | Entrada en COMERCIALIZACION. | `ALM.REGISTRO_KARDEX`, `ALM.SALDO_INICIAL_KARDEX` | Impide que compras comerciales ingresen indebidamente a MEZCLAARTESANAL. |
| **ENVASES (VENTA)** | `$row["COD_EMPR"] == "IACHEM...7086" && $row["TIP_CON"] == 'ENV' && centro in ('CEN...004', 'CEN...006')` ([L1305](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1305)) | Salida de envases en Comercial Rioja o Bellavista vinculada a factura (`%FC%`). | Transforma la salida en `OPERACION = 'VENTA'`, asignando Cliente y RUC. | Mantiene operación de consumo o traslado de envase. | Salida clasificada como VENTA. | `ALM.REGISTRO_KARDEX` | Permite costear y auditar la venta de sacos vacíos a clientes/agricultores. |
| **SALIDAS (SPLIT)** | `floatval($inicial->CAN_FIN_MAT) < $cantidadPorRestar` ([L1334](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1334)) | El lote asignado a la salida no cuenta con stock físico suficiente en `ALM.SALDO_INICIAL_KARDEX`. | **Divide la salida:** Consume lo disponible del primer lote y busca saldos en los siguientes lotes del producto generando registros adicionales en Kardex. | Consume el 100% del único lote. | Genera divisiones (*splits*) en `ALM.REGISTRO_KARDEX`. | `ALM.REGISTRO_KARDEX`, `ALM.SALDO_INICIAL_KARDEX`, `WEB.KARDEX_SALDO` | Cada tramo de la salida absorbe el costo unitario real del lote del cual se abasteció. |
| **UNIÓN DE LOTES** | `$row['OPERACION'] == "CONSUMO POR UNIÓN DE LOTES"` ([L1635](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1635)) | Consumo de arroz cáscara para fusionarse en un lote consolidado. | Ejecuta `ActualizarCostoUnion()`, recalcula el costo del lote destino en `CASCARA_UNION` con el CPP de los consumos reales. | Salida normal. | Actualización de costo en la entrada de unión. | `ALM.REGISTRO_KARDEX`, `WEB.KARDEX_SALDO` | El nuevo lote resultante asume el promedio ponderado exacto de las porciones fusionadas. |
| **CASCARILLA PILADO** | `str_replace(' ', '', strtoupper($codProceso)) === 'PILADO'` ([L348](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php#L348)) | Costeo de orden de producción del proceso PILADO. | Descuenta el valor de la cascarilla producida como un crédito a la Materia Prima (`-$total_kg * costo_casc`). | No aplica deducción de cascarilla. | Detalle `tipo='CP'`, `tipo_det='MPR'` negativo en `PRD0000000002138`. | `WEB.COSTO_PRODUCCION_DETALLE` | **Reduce el costo de producción:** La cascarilla se reconoce como subproducto deduciendo costo a la materia prima. |
| **CASCARILLA COMPACTADO** | `str_replace(' ', '', strtoupper($codProceso)) === 'COMPACTADO'` ([L356](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php#L356)) | Costeo de orden de compactado de pacas. | Suma el valor de la cascarilla como materia prima consumida (`+$total_kg * costo_casc`). | En otros procesos no suma cascarilla. | Detalle `tipo='CP'`, `tipo_det='MPR'` positivo en `PRD0000000002138`. | `WEB.COSTO_PRODUCCION_DETALLE` | **Incrementa el costo:** En compactado, la cascarilla es el insumo principal de la paca. |
| **FLETE/ESTIBA CIF** | `$codProceso !== 'COMPACTADO' && !empty($fle_est_cif)` ([L479](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php#L479)) | Prorrateo de flete y estiba general (PERMAI). | Prorratea sobre todos los procesos activos excepto COMPACTADO, usando como base la producción de todo el mes. | En COMPACTADO no absorbe flete ni estiba CIF. | Detalle `tipo='CP'`, `tipo_det='FYE'`. | `WEB.COSTO_PRODUCCION_DETALLE` | Protege a las pacas de absorber fletes ajenos a su operativa local. |
| **MAT. AUX. CIF** | `$codProceso == 'PILADO' && !empty($mat_aux_cif)` ([L463](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php#L463)) | Materiales auxiliares indirectos categorizados como CIF. | Se cargan **al 100% exclusivamente al proceso PILADO**. | Otros procesos (Mezcla, Embolsado, Añejamiento) no reciben Mat. Aux. CIF. | Detalle `tipo='CP'`, `tipo_det='AUX'`. | `WEB.COSTO_PRODUCCION_DETALLE` | PILADO soporta los costos indirectos fabriles de insumos generales de molienda. |

---

## 6. ANÁLISIS INDIVIDUAL DE CADA PROCESO PRODUCTIVO

El sistema define 19 identificadores de procesos agrupados en dos categorías operativas:
- **Procesos de Costo de Producción Puro (`CP`):** OPs que procesan insumos, calculan mano de obra, energía, depreciación y generan productos terminados/subproductos.
- **Procesos de Kardex / Manejo de Existencias:** Gestión de mercaderías, envases, materiales y bolsas de acopio.

### 6.1. PILADO (Proceso Central de Transformación)
1. **Información utilizada:** Entradas de arroz en cáscara (`CASCARA`), OPs de pilado (`COD_OPERACION LIKE 'PRO%'`), horas de molienda, planillas de mano de obra de molino, consumo eléctrico y depreciación de descascaradoras y pulidoras.
2. **Condiciones:** Requiere que cada OP tenga entradas 'E' y salidas 'S' en el mismo mes.
3. **Insumos y Productos:**
   - *Consume:* Arroz en cáscara a granel o sacos (`PRD0000000002138`, lotes de campo o unión).
   - *Produce:* Arroz pilado (Extra, Superior, Corriente), subproductos (Arrocillo, Ñelén, Polvillo) y subproducto Cascarilla.
4. **Costo de Materias Primas:** Se obtiene de `ALM.SALDO_INICIAL_KARDEX` al momento del consumo; si es cero, toma `PRECIO_MERCADO`.
5. **Tratamiento de Cascarilla:** Deducción directa del costo de materia prima (`-$total_kg * costo_casc`).
6. **Absorción de CIF:** Recibe el **100% de los Materiales Auxiliares CIF** de la planta (`$mat_aux_cif`) más su cuota parte de Flete/Estiba CIF y Energía por porcentaje.
7. **Método de Asignación a Coproductos:** Valor Relativo de Mercado entre los arroces pilados y subproductos obtenidos.

### 6.2. AÑEJAMIENTO
1. **Información utilizada:** OPs de arroz añejado donde el arroz pilado reposa en silos o almacenes especiales durante meses para modificar sus propiedades de cocción.
2. **Insumos y Productos:**
   - *Consume:* Arroz pilado fresco.
   - *Produce:* Arroz añejado en sacos o granel.
3. **Costeo:** Absorbe el costo del arroz pilado de origen más mano de obra y depreciación proporcional de los almacenes/silos de añejamiento.

### 6.3. EMBOLSADO
1. **Información utilizada:** OPs de empaque y envasado final en presentaciones comerciales (1 kg, 5 kg, 50 kg).
2. **Insumos y Productos:**
   - *Consume:* Arroz pilado o añejado a granel, Sacos/Envases (`TIP_CON = 'ENV'`) y Bobinas de polietileno (`TIP_CON = 'BOB'`).
   - *Produce:* Arroz embolsado en presentación final lista para despacho.
3. **Costeo de Envases:** Se extraen directamente de la orden mediante `WEB.COSTO_ENVASE_PRODUCCION`, sumando el importe exacto de envases y bobinas al costo de conversión del lote.

### 6.4. REPROCESO
1. **Información utilizada:** OPs de selección óptica, pulido secundario o recuperación de lotes de arroz que no cumplieron los estándares de calidad o sufrieron mermas en almacenaje.
2. **Insumos y Productos:** Arroz observado de entrada; arroz recuperado y subproductos de descarte a la salida.
3. **Costeo:** El costo unitario de salida del lote original entra como materia prima, absorbiendo energía y mano de obra adicional de la línea de reproceso.

### 6.5. MEZCLA ARTESANAL
1. **Información utilizada:** OPs manuales de mezclado de diferentes calidades de arroz en planta o almacén de distribución (especialmente en Lima - `CEN000000000002`).
2. **Reglas Especiales:**
   - No recibe compras comerciales directas (toda compra va a `COMERCIALIZACION`).
   - Si la salida tiene `COD_PRODUCCION` asociado a mezcla artesanal, toma el costo unitario registrado previamente en `WEB.COSTO_PRODUCCION_DETALLE` (`tipo='CP'`, `tipo_det='MPR'`).
   - En Lima, los saldos con lote `0000000000000000` se buscan con prioridad en `NOM_MAQ = 'MEZCLAARTESANAL'`.

### 6.6. MEZCLA INDUSTRIAL
1. **Información utilizada:** Mezcla automatizada en baterías de tolvas dosificadoras continuas. Sigue el flujo estándar de OPs de transformación con asignación de energía por medidor/porcentaje técnico.

### 6.7. COMPACTADO (Pacas de Cascarilla)
1. **Información utilizada:** Procesado exclusivamente en [`LlenarMateriaPrimaKardexCompactado()`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1976) y SP `WEB.MR_LISTAR_KARDEX_INV_PACAS`.
2. **Insumos y Productos:**
   - *Consume:* Cascarilla a granel (`PRD0000000002138`) o pacas chicas de acopio.
   - *Produce:* Pacas de Cascarilla prensada por tonelada (`PRD0000000007792` - PACAS X TN).
3. **Reglas de Costeo:**
   - La cascarilla entra como **costo positivo** de materia prima.
   - **Excluido de Flete y Estiba CIF:** No absorbe fletes generales de la empresa (`$codProceso !== 'COMPACTADO'`).
   - Limpia previamente sus propios registros en `ALM.REGISTRO_KARDEX` para evitar duplicidades al reprocesar.

### 6.8. CASCARA, CASCARA_UNION Y CASCARA_CONSOLIDADO
1. **Naturaleza:** Manejo de la materia prima en granel húmedo o seco.
2. **CASCARA_UNION:** Cuando varios lotes de campo se unen físicamente en una tolva o tendal, se genera una operación `CONSUMO POR UNIÓN DE LOTES`.
3. **Mecanismo:** La función [`ActualizarCostoUnion()`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1723-L1761) ejecuta `WEB.ObtenerCostoUnionKx`, determinando el costo de entrada del nuevo lote unificado mediante la media ponderada exacta:
   $$\text{Costo Entrada Lote Unión} = \frac{\sum (\text{Cantidad Lote}_i \times \text{Costo Unitario Lote}_i)}{\sum \text{Cantidad Lote}_i}$$

### 6.9. CASCARILLA
1. Generado masivamente a través del SP `WEB.cargar_cascarilla_kardex`.
2. El costo unitario es fijado mediante un número pseudoaleatorio generado en PHP:
   ```php
   $factor = mt_rand(24, 400) / 1000; // Valor entre S/ 0.024 y S/ 0.400 por kg
   ```
3. Inserta movimientos de entrada (`INGRESO PRODUCCION`) y salidas vinculadas a facturas de venta (`VENTA`).

### 6.10. COMERCIALIZACIÓN E IMPORTACIÓN
- **COMERCIALIZACION:** Concentra todas las compras locales de mercaderías terminadas para reventa directa. Se excluyen de los procesos industriales para no distorsionar el costo de maquila.
- **IMPORTACION:** Exclusivo para el producto de arroz foráneo `PRD0000000016144` comprado bajo régimen de importación (`TIP_CON = 'IMP'`).

### 6.11. ENVASES Y BOBINAS
- Gestionan el stock valorizado de sacos de polipropileno y bobinas.
- Sus ingresos se generan por compras y sus salidas por las transferencias directas a las órdenes de embolsado.

### 6.12. FERTILIZANTES Y MATERIALES AUXILIARES
- **FERTILIZANTES:** Agroquímicos para habilitación de agricultores. Omitidos expresamente en Chiclayo y Lima.
- **MATERIALESAUXILIARES:** Lubricantes, repuestos y suministros directos obtenidos desde `dbo.tb_ConsumoMatAux`.

### 6.13. TEMPORAL
- Estado comodín asignado a transferencias entre almacenes con lote genérico `0000000000000000` o transacciones pendientes de asignación de centro productivo.

---

## 7. METODOLOGÍA DE COSTEO Y FÓRMULAS

El sistema implementa un modelo de **Costeo por Absorción Real (Actual Absorption Costing)** complementado con valuación conjunta por **Valor Relativo de Mercado**.

### 7.1. Componentes del Costo Total de Producción de una Orden

Para cualquier orden de producción $k$ en el mes $m$, el costo total de fabricación $CTP_k$ se define en [`CostoProduccionRecalculoTraits.php` L518](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php#L518):

$$CTP_k = MP_k + MO_k + CIF_k$$

Donde cada término se calcula conforme a las siguientes fórmulas explícitas:

#### A. Materia Prima Neta ($MP_k$)
$$MP_k = \sum_{i \in \text{Insumos}} (Kg_{i,k} \times CU_{i,k}) + \Delta_{\text{Cascarilla}}$$

- **Origen de $CU_{i,k}$:** Costo unitario promedio proveniente del saldo disponible en `ALM.SALDO_INICIAL_KARDEX` al momento de la orden. Si es cero, recurre al `PRECIO_MERCADO` registrado en la orden de producción.
- **Ajuste de Cascarilla ($\Delta_{\text{Cascarilla}}$):**
  - Si el proceso es **PILADO**:
    $$\Delta_{\text{Cascarilla}} = - \left( \frac{\text{Costo Total Cascarilla Mes}}{\text{Kg Producidos Totales Mes en Pilado}} \right) \times Kg \text{ Producidos Orden}_k$$
    *(Registrado con valor negativo como crédito a la Materia Prima).*
  - Si el proceso es **COMPACTADO**:
    $$\Delta_{\text{Cascarilla}} = + \left( \frac{\text{Costo Total Cascarilla Mes}}{\text{Kg Producidos Totales Mes en Compactado}} \right) \times Kg \text{ Producidos Orden}_k$$
    *(Registrado con valor positivo como consumo de materia prima).*

#### B. Mano de Obra Directa ($MO_k$)
$$MO_k = FactorMO \times Kg \text{ Producidos Orden}_k$$
$$FactorMO = \frac{\text{Total Sueldos Pagados en el Mes para el Proceso}}{\text{Kg Producidos Totales Mes en el Proceso}}$$
- **Origen:** Procedimiento `WEB.PROMEDIO_MANO_OBRA`.

#### C. Costos Indirectos de Fabricación y Servicios ($CIF_k$)
El componente de costos indirectos y servicios agrupa:

$$CIF_k = ENE_k + DEP_k + ENV_k + BOB_k + CSV_k + AUX_k + FYE_k$$

1. **Energía Eléctrica ($ENE_k$):**
   $$TotalEnergiaProceso = TotalEnergiaMes \times \left( \frac{\% Energía Proceso}{\sum \% Energía} \right)$$
   $$FactorEnergia = \frac{TotalEnergiaProceso}{\text{Kg Producidos Totales Mes en el Proceso}}$$
   $$ENE_k = FactorEnergia \times Kg \text{ Producidos Orden}_k$$
   - **Origen:** SP `WEB.servicio_cif_produccion` (tipo `'ENERGIA'`) y SP `WEB.ObtenerPorcentajeEnergia`.

2. **Depreciación de Maquinaria ($DEP_k$):**
   $$FactorDeprec = \frac{\text{Depreciación Total Mes del Proceso}}{\text{Kg Producidos Totales Mes en el Proceso}}$$
   $$DEP_k = FactorDeprec \times Kg \text{ Producidos Orden}_k$$
   - **Origen:** SP `WEB.PROMEDIO_DEPRECIACION`.

3. **Envases y Bobinas Directos ($ENV_k, BOB_k$):**
   Importe real consumido por la orden obtenido del SP `WEB.COSTO_ENVASE_PRODUCCION`.

4. **Servicios CIF Generales ($CSV_k$):**
   Para cada servicio indirecto $j$ en `WEB.servicio_cif_produccion` (tipo `'S'`):
   $$CSV_{j,k} = \left( \frac{SaldoServicio_j}{\text{Kg Producidos Totales Mes en el Proceso}} \right) \times Kg \text{ Producidos Orden}_k$$

5. **Materiales Auxiliares Directos e Indirectos ($AUX_k$):**
   - Directos (obtenidos de `dbo.tb_ConsumoMatAux`):
     $$AUX_{\text{Directo},k} = \left( \frac{\sum Consumos Mat Aux Proceso}{\text{Kg Producidos Totales Mes en el Proceso}} \right) \times Kg \text{ Producidos Orden}_k$$
   - Indirectos CIF (solo para PILADO):
     $$AUX_{\text{CIF},k} = \left( \frac{SaldoMatAuxCIF}{\text{Kg Producidos Totales Mes en Pilado}} \right) \times Kg \text{ Producidos Orden}_k$$

6. **Flete y Estiba General ($FYE_k$ - Solo procesos distintos a COMPACTADO):**
   $$FYE_{j,k} = \left( \frac{SaldoFleteEstiba_j}{\text{Kg Producidos Totales en TODOS los Procesos sin Compactado}} \right) \times Kg \text{ Producidos Orden}_k$$

---

### 7.2. Distribución del Costo entre Coproductos y Subproductos (Valor de Mercado)

Debido a que una misma orden de pilado genera arroz de primera, arroz de segunda, subproductos (ñelén, arrocillo, polvillo) con valores comerciales ampliamente dispares, el sistema **no divide el costo linealmente por kilogramo**, sino que aplica la **Técnica del Valor Relativo de Realización**:

1. **Valorización Estimada de Salida de la Orden:**
   Por cada producto obtenido $p \in \text{Productos Salida}$:
   $$VentaEstimada_p = Kg_{p} \times PrecioMercado_p$$
   *(Si el precio de mercado viene en cero, consulta la última venta registrada en `WEB.ObtenerUltimoPrecio`).*

2. **Sumatoria de Valor de Salida:**
   $$VentaTotalOrden = \sum_{p} VentaEstimada_p$$

3. **Factor de Absorción de Costo:**
   $$FactorAbsorcion = \frac{CTP_k}{VentaTotalOrden}$$

4. **Costo Asignado y Costo Unitario por Kilogramo:**
   $$CostoAsignado_p = FactorAbsorcion \times VentaEstimada_p$$
   $$CU_{p} = \frac{CostoAsignado_p + CostoEnvaseDirecto_p}{Kg_{p}}$$

Este valor $CU_p$ se guarda en `WEB.COSTO_MP_UNITARIO` mediante [`GuardarCostoMPUnitario()`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php#L647) y se transfiere a la columna `CAN_PRECIO_COSTO` de `ALM.REGISTRO_KARDEX` al momento de procesar la entrada del producto terminado.

---

### 7.3. Metodología de Deducción por Servicios Facturados (Paso 2)

En el Paso 2 (`esRecalculo = 2`), se ajustan las órdenes si la empresa facturó maquila o servicios a terceros en esa sede:

1. **Determinación del Costo del Proceso en la Corrida Previa:**
   Consulta en `WEB.costo_produccion_calculado` la sumatoria del costo del proceso ($C_{proc}$) y de la orden ($C_{ord}$), **excluyendo expresamente la Materia Prima** (`tipo_det <> 'MPR'`).

2. **Cálculo de la Cuota de Servicio a Descontar en la Orden:**
   $$FactorOP = \frac{C_{ord}}{C_{proc}}$$
   $$CostoServicioDescontar = TotalServiciosFacturadosMes \times FactorOP$$

3. **Base de Descuento Elegible:**
   El descuento **NO afecta a la materia prima, envases, materiales auxiliares ni CIFs**. Se restringe estrictamente a:
   $$BaseDescuento = RawEnergia_k + RawManoObra_k + RawDepreciacion_k$$

4. **Factor de Reducción Interno:**
   $$FactorInterno = \min\left( \frac{CostoServicioDescontar}{BaseDescuento}, 1.0 \right)$$

5. **Aplicación del Descuento:**
   - $EnergiaFinal = RawEnergia_k \times (1 - FactorInterno)$
   - $ManoObraFinal = RawManoObra_k \times (1 - FactorInterno)$
   - $DepreciacionFinal = RawDepreciacion_k \times (1 - FactorInterno)$

El monto descontado se audita en la tabla `WEB.descuento_servicio_facturado` y la orden se vuelve a costear con los nuevos valores reducidos.

---

## 8. TRATAMIENTO DE MATERIALES, PRODUCTOS INTERMEDIOS Y TRANSFERENCIAS

### 8.1. Trazabilidad de Transferencias Locales entre Almacenes
El sistema implementa una regla de vinculación estricta para transferencias locales ([`CostoProduccionTraits.php` L750-L801](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L750-L801)):
- **Ingreso por Transferencia Local:**
  Al recibir una entrada de traslado (`RII` en `ALM.REGISTRO_INVENTARIO`), el sistema hace un enlace en cadena a través de la tabla de asociaciones contables `CMP.REFERENCIA_ASOC`:
  $$\text{Orden Entrada } (RII) \longrightarrow \text{Ref Asoc } (RFI) \longrightarrow \text{Guía Transporte } (TPL) \longrightarrow \text{Orden Salida } (RIS) \longrightarrow \text{Kardex Salida } (KX)$$
- **Efecto:**
  1. Adopta el `TIPO_KX` exacto del almacén emisor.
  2. Adopta el `CAN_PRECIO_COSTO` exacto con que el lote salió del almacén emisor.
  3. Cancela la búsqueda de costo en el saldo local (`$buscarcosto = false`), garantizando que la transferencia conserve intacto su costo de origen sin generar mermas ni utilidades ficticias.

### 8.2. Fusión y Consumo por Unión de Lotes
Cuando se mezclan lotes de arroz cáscara de diferentes agricultores para ingresar a secado o molino, se genera la transacción `CONSUMO POR UNIÓN DE LOTES`.
- El sistema detecta el lote resultante referenciado en `CMP.ORDEN_PRODUCTO_LOTE` (`TXT_REFERENCIA`).
- Ejecuta `WEB.ObtenerCostoUnionKx`, hallando el promedio ponderado exacto de las cantidades y costos de los lotes consumidos.
- Actualiza el registro de entrada `kx_union` en `ALM.REGISTRO_KARDEX` con `TIPO_KX = 'CASCARA_UNION'`.

### 8.3. Productos Intermedios
Los productos semielaborados (por ejemplo, arroz pilado sin clasificar o arroz descascarado) ingresan al Kardex como producto terminado del proceso de origen (Pilado) a su costo asignado. Al ser consumidos posteriormente por un proceso secundario (Añejamiento, Embolsado o Mezcla), el sistema extrae su costo unitario desde `ALM.SALDO_INICIAL_KARDEX` o `WEB.KARDEX_SALDO` en la fecha exacta del movimiento, actuando como la materia prima principal del siguiente proceso.

---

## 9. SALDOS Y SECUENCIA DEL KARDEX

### 9.1. Doble Estructura de Control de Saldos
El sistema mantiene simultáneamente dos tablas de saldos con propósitos distintos:

1. **`ALM.SALDO_INICIAL_KARDEX` (Control Físico Detallado por Lote y Almacén):**
   - Clave de granularidad: `COD_EMPR + COD_CENTRO + COD_ALMACEN + COD_LOTE + COD_PRODUCTO + NOM_MAQ + FEC_ACTIVO`.
   - Controla el saldo físico remanente (`CAN_FIN_MAT`) de cada lote específico en cada almacén físico.
   - Es la tabla que determina si un lote tiene existencias para abastecer una salida.

2. **`WEB.KARDEX_SALDO` (Control Valorizado Agregado por Proceso - Base CPP):**
   - Clave de granularidad: `empresa_id + centro_id + producto_id + proceso + fecha`.
   - Controla las existencias agregadas (`cantidad`), el costo total acumulado (`total`) y el Costo Promedio Ponderado móvil (`costo_uni`).
   - Es la tabla que proporciona el costo unitario de valuación para las salidas y ventas.

### 9.2. Secuencia Cronológica y Regla de Prioridad en la Misma Fecha
En [`CostoProduccionTraits.php` L424-L436](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L424-L436), los movimientos obtenidos de `tb_DatosKardex` se ordenan estrictamente en memoria antes de procesar:
1. **Primer criterio:** `FEC_EMISION` ascendente (orden cronológico).
2. **Segundo criterio (Misma Fecha):** Entradas (`TIPO = 'E'`) se procesan **antes** que las salidas (`TIPO = 'S'`) (`tipoA < tipoB`).
   - *Justificación Contable:* Garantiza que los ingresos y compras del día estén incorporados al inventario antes de costear las salidas y ventas del mismo día, evitando saldos negativos transitorios y asegurando que las salidas absorban el costo de las compras recientes.
3. **Tercer criterio:** `COD_REGISTRO_INVENTARIO` ascendente para mantener consistencia determinista.

### 9.3. Algoritmo de Actualización de Saldo Móvil (CPP)

Implementado en [`LlenarKardexSaldo()` L1764-L1855](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1764-L1855):

```
AL PROCESAR UNA ENTRADA ('E'):
  Cantidad_Previa = Saldo_Actual.Cantidad
  CostoTotal_Previo = Saldo_Actual.Total
  
  Cantidad_Nueva = Cantidad_Previa + Cantidad_Entrada
  
  SI (Cantidad_Previa <= 0):
      Nuevo_Costo_Unitario = Costo_Entrada
  SINO:
      Nuevo_Costo_Unitario = (CostoTotal_Previo + (Cantidad_Entrada * Costo_Entrada)) / Cantidad_Nueva
      
  Saldo_Actual.Cantidad = Cantidad_Nueva
  Saldo_Actual.Costo_Unitario = Nuevo_Costo_Unitario
  Saldo_Actual.Total = Cantidad_Nueva * Nuevo_Costo_Unitario

AL PROCESAR UNA SALIDA ('S'):
  Cantidad_Salida_Restar = Cantidad_Salida
  Costo_Salida_Aplicado = Saldo_Actual.Costo_Unitario
  
  Saldo_Actual.Cantidad = Saldo_Actual.Cantidad - Cantidad_Salida_Restar
  Saldo_Actual.Costo_Unitario = Saldo_Actual.Costo_Unitario (Se mantiene inalterado)
  Saldo_Actual.Total = Saldo_Actual.Cantidad * Saldo_Actual.Costo_Unitario
```

### 9.4. División Automática de Salidas (Mecanismo de Split)
Si un registro de salida requiere más unidades de las que posee el lote en `ALM.SALDO_INICIAL_KARDEX` (`CAN_FIN_MAT < Cantidad_Requerida`):
1. Consume la totalidad del remanente del primer lote hasta dejarlo en cero.
2. Actualiza la fila original de `ALM.REGISTRO_KARDEX` con la porción cubierta y el `TIPO_KX` del primer lote.
3. Busca los siguientes lotes del producto que tengan saldo positivo (`CAN_FIN_MAT > 0`), ordenados cronológicamente.
4. Genera nuevas filas clonadas (*split*) en `ALM.REGISTRO_KARDEX` con los lotes subsiguientes consumidos, asignando a cada una el `TIPO_KX` y el costo unitario correspondiente al proceso de dicho lote.
5. Si el saldo total físico no alcanza, permite que el último registro tome el remanente negativo en caso de no ser producto terminado, o detiene el flujo si es `TIP_CON = 'CPT'`.

---

## 10. REGLAS ESPECIALES Y EXCEPCIONES

1. **Inyección de Cascarilla con Factor Pseudoaleatorio (`mt_rand`):**
   En [`CostoProduccionTraits.php` L389](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L389), el procedimiento de carga de cascarilla genera el factor de costo unitario mediante:
   ```php
   $factor = mt_rand(24, 400) / 1000;
   ```
   Esto asigna un costo unitario arbitrario entre S/ 0.024 y S/ 0.400 por kilogramo cada vez que se procesa el Kardex.
2. **Exclusión de Fertilizantes en Sedes Principales:**
   En Chiclayo (`CEN0000000000001`) y Lima (`CEN0000000000002`), los movimientos con `TIP_CON = 'FER'` o `PROCESO = 'FERTILIZANTES'` son ignorados completamente del flujo de Kardex industrial.
3. **Ventas de Envases en Sedes de Selva:**
   En Comercial Rioja (`CEN000000000004`) y Bellavista (`CEN000000000006`), las salidas de sacos vacíos amparadas por facturas de venta (`%FC%`) son interceptadas y reescritas como `OPERACION = 'VENTA'`, recuperando el RUC y nombre del cliente desde `CMP.DOCUMENTO_CTBLE`.
4. **Tratamiento Diferencial para Arroz Importado:**
   El código de producto `PRD0000000016144` fuerza la asignación automática al proceso `IMPORTACION`, aislándolo del arroz de pilado nacional.
5. **Alineación Forzada de Saldo Final contra Ecuación de Costo de Ventas:**
   En [`SincronizarCierreMesKardex()` L3126-L3249](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L3126-L3249), para los procesos `MEZCLAARTESANAL`, `COMERCIALIZACION`, `TEMPORAL` e `IMPORTACION`, el sistema compara la sumatoria de `WEB.KARDEX_SALDO` al final del mes contra el saldo teórico de la ecuación contable:
   $$\text{Saldo Final Teórico} = (\text{Saldo Inicial} + \text{Costo Producción} + \text{Ingresos}) - \text{Salidas}$$
   Si existe diferencia, calcula un factor de escala ($Factor = Target / Actual$) y multiplica el saldo de todos los productos del proceso por dicho factor, forzando la coincidencia contable y ajustando los céntimos sobrantes en el producto con mayor valor monetario.
6. **Gastos Vinculados para Compras:**
   El prorrateo de gastos vinculados de compra (`ALM.GASTOS_VINCULADOS_KARDEX` / cuenta contable 201111) se encuentra actualmente **comentado y desactivado** en el código ([`CostoProduccionTraits.php` L925-L971](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L925-L971)).

---

## 11. RIESGOS, INCONSISTENCIAS Y OPORTUNIDADES DE MEJORA

A continuación se presenta la matriz de riesgos técnicos y contables identificados en el código activo, clasificados por severidad:

| Hallazgo / Riesgo | Severidad | Naturaleza | Ubicación en Código | Descripción del Impacto |
|---|---|---|---|---|
| **Factor Aleatorio en Costo de Cascarilla** | **CRÍTICO** | Error Comprobado | [`CostoProduccionTraits.php` L389](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L389) | El uso de `mt_rand(24, 400) / 1000` provoca que **cada reprocesamiento del mismo mes genere costos de cascarilla diferentes**, alterando la deducción de materia prima en Pilado, el costo de entrada en Compactado y el costo final de los productos terminados. Destruye la reproducibilidad del Kardex. |
| **Cálculo Fijo Forzado a Mes 4 (Abril)** | **CRÍTICO** | Error de Configuración | [`ReporteContabilidadController.php` L1657](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1657) | El bucle principal se encuentra quemado en código: `for ($mes = 4; $mes <= 4; $mes++)`. Si se ejecuta la función vía interfaz web, procesará únicamente abril, ignorando otros meses a menos que se modifique manualmente el archivo PHP. |
| **Ajuste Forzado de Saldos por Factor Escalar** | **ALTO** | Riesgo Contable | [`CostoProduccionTraits.php` L3181-L3202](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L3181-L3202) | En `SincronizarCierreMesKardex`, si el saldo de Kardex difiere de la ecuación de costo de ventas, el sistema altera artificialmente el `total` y `costo_uni` de los productos para cuadrar. Si la diferencia proviene de mermas físicas no registradas o errores de digitación, el ajuste maquilla la discrepancia distorsionando los costos unitarios del siguiente mes. |
| **Manejo de Errores con `dd()` en Producción** | **ALTO** | Riesgo de Disponibilidad | [`CostoProduccionTraits.php` L485, L539, L1493, L1522](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L485) | Existen múltiples llamadas directas a `dd()` ante errores (lotes incompletos, cantidades negativas en saldo). Al ejecutarse dentro de peticiones web o tareas desatendidas, aborta el proceso de golpe dejando la base de datos a medio procesar si no hubo rollback transaccional total. |
| **Falta de Transacción Atómica Global** | **ALTO** | Integridad Transaccional | [`ReporteContabilidadController.php` L1681-L1703](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1681-L1703) | El bucle de combinaciones ejecuta múltiples llamadas a métodos individuales que hacen `commit` parciales o llamadas DDL (`DROP/CREATE`). Si ocurre una falla en el centro 3 de la empresa 2, los centros 1 y 2 quedan procesados mientras los restantes quedan con datos del estado anterior. |
| **Presunción de Precios de Venta Nulos** | **MEDIO** | Riesgo Operativo | [`CostoProduccionRecalculoTraits.php` L571](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php#L571) | En el cálculo de valor relativo de mercado, si un subproducto nuevo no tiene ventas históricas registradas y su precio de mercado es 0, el sistema ejecuta `dd("no encontré precio de en kardex saldo")`, paralizando el recálculo mensual de toda la planta. |
| **Inconsistencias por Lotes Genéricos `0000000000000000`** | **MEDIO** | Ambigüedad de Negocio | [`CostoProduccionTraits.php` L1224-L1247](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1224-L1247) | Para lotes genéricos, el sistema recurre a un esquema heurístico de búsqueda (proceso preferido, cualquier saldo > 0, cualquier almacén). Esto puede consumir stock físico de procesos o almacenes no correspondientes ante traslados no registrados oportunamente. |
| **Conversión de Notación Científica en Cadenas** | **BAJO** | Precisión Numérica | [`CostoProduccionTraits.php` L1706-L1708, L1800](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L1706-L1708) | El uso de `sprintf('%.10f', $costo_uni)` para evitar notación exponencial (`1.2e-5`) mitiga errores de base de datos, pero el redondeo contable a 6 decimales puede acumular pequeñas diferencias de redondeo en volúmenes millonarios de kilogramos. |

---

## 12. CASOS DE PRUEBA RECOMENDADOS

Para auditar y validar exhaustivamente el comportamiento del proceso sin alterar código en producción, se recomiendan los siguientes escenarios de prueba:

1. **Prueba de Consistencia y Determinismo ante Reprocesamiento:**
   - *Procedimiento:* Ejecutar el Paso 1 para un periodo cerrado (ej. Febrero 2026). Guardar el reporte valorizado de saldos. Volver a ejecutar el Paso 1 para el mismo periodo sin modificar transacciones de almacén.
   - *Resultado Esperado:* Las cantidades físicas deben ser idénticas. Verificar la varianza en el costo unitario de cascarilla y pilado debido a la función `mt_rand()`.
2. **Prueba de Absorción de Coproductos por Valor de Mercado:**
   - *Procedimiento:* Tomar una orden de Pilado con arroz Extra (alto valor) y Polvillo (bajo valor). Verificar que el factor de absorción distribuya mayor costo por kilogramo al arroz Extra y menor costo al polvillo en proporción exacta a sus precios de venta relativos.
3. **Prueba de Deducción de Servicios Facturados (Paso 2):**
   - *Procedimiento:* Identificar una sede con facturación de maquila registrada en `dbo.ServiciosFacturacion`. Verificar que en Paso 2 los montos de Mano de Obra, Energía y Depreciación en `WEB.COSTO_PRODUCCION_DETALLE` disminuyan exactamente en el importe asignado, mientras que el valor de la Materia Prima consumida permanezca invariable.
4. **Prueba de Agotamiento de Lote y División de Salida (Split):**
   - *Procedimiento:* Registrar una venta de 50,000 kg asignada a un lote que solo cuenta con 20,000 kg en saldo.
   - *Resultado Esperado:* El sistema debe generar dos registros en `ALM.REGISTRO_KARDEX`: el primero por 20,000 kg consumiendo el saldo del lote inicial, y el segundo por 30,000 kg tomando el stock de los lotes subsiguientes con su costo respectivo.
5. **Prueba de Transferencia Local entre Plantas:**
   - *Procedimiento:* Evaluar una transferencia de 30,000 kg desde Planta Chiclayo hacia Almacén Lima.
   - *Resultado Esperado:* El registro de entrada en Lima debe tener el mismo costo unitario que la salida en Chiclayo, adoptando el proceso de origen.

---

## 13. CONCLUSIONES Y PREGUNTAS PENDIENTES DE VALIDACIÓN

### Conclusiones Técnicas Principales
1. El proceso `ProcesarKardex_CostoProduccion()` implementa un sistema robusto y completo de **Costeo Real Absorbente Agroindustrial**, capaz de resolver la complejidad técnica de coproductos, transferencias entre sedes y servicios de molienda a terceros.
2. La arquitectura desacoplada en dos fases (Paso 1: Costeo industrial completo; Paso 2: Reducción selectiva por facturación externa) refleja un modelo contable avanzado donde la facturación de maquila alivia la carga de costos fijos y semifijos fabriles.
3. El uso del método del **Valor Relativo de Mercado** para la distribución de costos de pilado es técnicamente el estándar adecuado para industrias de molienda de arroz, evitando distorsiones donde subproductos de bajo valor acumulen costos imposibles de recuperar comercialmente.

### Preguntas Pendientes de Validación con el Área Contable y de Sistemas
1. **Factor de Cascarilla:** ¿Cuál es la justificación técnica o de negocio para que `CargarCascarillaKardex` utilice un factor aleatorio `mt_rand(24, 400) / 1000` en lugar de una tasa técnica fija estandarizada por tonelada o el costo promedio ponderado de compra/venta real?
2. **Mes Parametrizado:** ¿Se debe parametrizar la función para recibir el año y el mes como argumentos dinámicos (vía formulario o comando Artisan) en lugar de tener quemado `$anio = 2026` y `$mes = 4`?
3. **Ajuste de Ecuación de Costo de Ventas:** En `SincronizarCierreMesKardex`, ¿el área contable tiene conocimiento de que las discrepancias entre el Kardex físico y la ecuación contable son absorbidas forzadamente escalando los saldos finales y cargando los centavos al producto de mayor valor?
4. **Gastos Vinculados (Cuenta 201111):** ¿El bloque comentado de prorrateo de gastos vinculados de compra en `tb_DatosKardex` se mantendrá inactivo definitivamente o será reactivado bajo un nuevo criterio de prorrateo?
