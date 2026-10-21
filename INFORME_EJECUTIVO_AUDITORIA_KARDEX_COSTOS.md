# INFORME EJECUTIVO DE AUDITORÍA: EVALUACIÓN DEL PROCESO DE GENERACIÓN Y VALORIZACIÓN DEL KARDEX DE COSTOS DE PRODUCCIÓN

**Destinatarios:** Gerencia General, Gerencia de Administración y Finanzas, Dirección de Auditoría Interna y Control Interno  
**Entidad / Sistema:** Sistema Contable Meta (ERP Agroindustrial)  
**Fecha de Emisión:** Octubre 2026  
**Carácter:** Confidencial / Documento de Auditoría y Control Interno  

---

## 1. OBJETIVO Y ALCANCE

### 1.1. Objetivo
El presente informe tiene por objetivo proporcionar una evaluación integral, objetiva e independiente sobre el diseño, funcionamiento lógico, consistencia contable y entorno de control interno del proceso de generación y valorización del **Kardex de Costos de Producción**, instrumentado en el sistema informático de la organización mediante la rutina central `ProcesarKardex_CostoProduccion()`.

La evaluación se orienta a determinar:
- La razonabilidad y consistencia del método de costeo por absorción y de distribución de costos conjuntos aplicado a los productos terminados y subproductos agrícolas.
- La efectividad de los controles automáticos y manuales implementados para asegurar la integridad de las existencias físicas y monetarias.
- El grado de trazabilidad en las transferencias interplantas y la exactitud en el tratamiento de maquilas y servicios facturados a terceros.
- Los riesgos operacionales, contables y de control interno que pudieran incidir en la confiabilidad de los estados financieros y la valorización de inventarios según las Normas Internacionales de Información Financiera (NIIF / NIC 2 Inventarios).

### 1.2. Alcance
La revisión técnica y analítica comprendió la lógica de negocio implementada en los módulos de contabilidad de costos e inventarios:
- **Períodos y Entidades Evaluadas:** Sociedades del grupo agroindustrial (*Comercial e Internacional*) y sus sedes operativas industriales y comerciales (*Plantas Chiclayo, Rioja, Bellavista y Almacén Central Lima*).
- **Procesos Productivos y Operativos Auditados:** Pilado, Añejamiento, Embolsado, Mezcla Artesanal, Mezcla Industrial, Compactado de Pacas, Arroz en Cáscara (acopio y uniones de lotes), Cascarilla, Comercialización e Importación de arroz foráneo.
- **Fuentes de Información y Evidencia:** Código fuente del controlador principal de contabilidad ([`ReporteContabilidadController.php`](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php)), componentes y librerías de costeo ([`CostoProduccionTraits.php`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php), [`CostoProduccionRecalculoTraits.php`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoTraits.php), [`CostoProduccionRecalculoCostoServTraits.php`](file:///c:/laragon/www/meta/app/Traits/CostoProduccionRecalculoCostoServTraits.php)), procedimientos almacenados en base de datos SQL Server y tablas maestras y transaccionales del repositorio de datos corporativo.
- **Limitación del Alcance:** La auditoría se basó en el análisis estático y dinámico de la lógica de procesamiento, reglas de cálculo y consultas de base de datos implementadas. Las conclusiones reflejan el comportamiento programado en el sistema; la verificación de la eficacia operativa real en ejercicios anteriores requiere pruebas sustantivas de datos y conciliaciones de saldos contables de cierre.

---

## 2. DESCRIPCIÓN GENERAL DEL PROCESO

El proceso de Kardex y Costos de Producción reconstruye secuencialmente el movimiento físico y la valorización de las existencias mes a mes, asegurando que cada movimiento de entrada o salida refleje el costo real acumulado de adquisición o transformación.

```
+---------------------------------------------------------------------------------------------------+
|                                  ARQUITECTURA GENERAL DEL PROCESO                                 |
+---------------------------------------------------------------------------------------------------+
|  1. SALVAGUARDA           Respaldo previo de saldos iniciales y tablas maestras (históricos y     |
|     PREVIA                snapshots mensuales) para permitir reprocesamientos controlados.        |
|                                                                                                   |
|  2. FILTROS Y             Validación previa de integridad: bloqueo de órdenes de producción       |
|     VALIDACIONES          incompletas o que trascienden múltiples periodos mensuales.             |
|                                                                                                   |
|  3. RECONSTRUCCIÓN        Ordenamiento cronológico estricto (entradas previas a salidas en la     |
|     CRONOLÓGICA           misma fecha) para garantizar stock disponible antes de costear consumos.|
|                                                                                                   |
|  4. COSTEO POR            Valorización integral de órdenes de producción: Materia Prima + Mano    |
|     ABSORCIÓN (PASO 1)    de Obra + Energía + Depreciación + CIF + Fletes/Estibas + Envases.      |
|                                                                                                   |
|  5. VALORIZACIÓN          Distribución de costos conjuntos entre arroz pilado y subproductos      |
|     CONJUNTA              (ñelén, polvillo, arrocillo) según Método del Valor Relativo de Mercado.|
|                                                                                                   |
|  6. DEDUCCIÓN POR         Ajuste proporcional en sedes que facturaron maquila a terceros,          |
|     MAQUILAS (PASO 2)     reduciendo exclusivamente costos indirectos elegibles (MO, ENE, DEP).   |
|                                                                                                   |
|  7. SALDOS MÓVILES        Actualización continua del Costo Promedio Ponderado (CPP) y división    |
|     Y CONCILIACIÓN        automática de salidas (split) ante agotamiento de lotes físicos.        |
+---------------------------------------------------------------------------------------------------+
```

### Fases Operativas del Proceso
1. **Fase de Salvaguarda de Información:** Antes de ejecutar cualquier recálculo, el sistema respalda el estado inicial de las tablas de inventario valorizado y saldos en repositorios históricos (`ALM.SALDO_INICIAL_KARDEX_HISTORIAL`, `WEB.KARDEX_SALDO_HISTORIAL`) y genera respaldos físicos del periodo (`_MM`), garantizando la recuperabilidad ante eventuales inconsistencias.
2. **Fase 1 - Costeo Integral Base (Modo Recálculo 1):** Procesa cronológicamente todas las transacciones de inventario. Cuando identifica el ingreso de una Orden de Producción (`OP`), calcula la absorción completa de insumos, suministros, cargas de personal fabril y costos indirectos de planta. Determina el costo unitario de cada producto obtenido y actualiza los saldos de inventario en tiempo real.
3. **Fase 2 - Ajuste por Servicios de Maquila Facturados (Modo Recálculo 2):** Detecta si la sede fabril prestó servicios de molienda o secado a terceros y los facturó en el mes. De existir tales ingresos, restaura los saldos iniciales del periodo y recalcula el costo de las órdenes de producción deduciendo la porción facturada de los costos indirectos fabriles, evitando duplicar ingresos o sobrecostear la producción propia.
4. **Fase de Reconciliación Contable:** Sincroniza las valorizaciones de inventario contra la **Ecuación de Costo de Ventas** contable, efectuando ajustes proporcionales sobre los saldos finales en los procesos de comercialización y mezcla, corrigiendo automáticamente los céntimos resultantes de redondeo.

---

## 3. REGLAS DE NEGOCIO PARA LA GENERACIÓN DEL KARDEX

A continuación, se presenta la matriz ejecutiva con las principales reglas de negocio identificadas, sus criterios de activación, tratamiento económico, controles asociados y riesgos de auditoría:

| Proceso Productivo / Operación | Regla de Negocio Implementada | Criterio de Generación del Movimiento | Tratamiento del Costo | Control o Validación Identificada | Riesgo Asociado para Auditoría |
|---|---|---|---|---|---|
| **Gestión Integral de Órdenes** | Bloqueo por inconsistencia temporal del lote. | La OP registra transacciones con fechas de emisión en dos o más meses distintos. | Se interrumpe el procesamiento mediante excepción controlada. | Validación SQL obligatoria previa a la ejecución del costeo. | Falta de reprocesamiento automático; requiere intervención correctiva manual en datos operativos. |
| **Gestión Integral de Órdenes** | Bloqueo de producciones incompletas (Salida sin Entrada). | La OP tiene materias primas consumidas ('S') pero carece de ingresos de producto terminado ('E'). | Se detiene el proceso informando la anomalía; impide generar Kardex. | Validación SQL de doble vía (consumo vs. producción terminada). | La paralización de una orden atípica detiene el cierre mensual de toda la planta industrial. |
| **Molienda / Pilado Industrial** | Deducción de subproducto Cascarilla como menor costo de insumo. | Generación de la orden de producción en la línea de Pilado. | Se acredita el valor total de cascarilla generada directamente contra la cuenta de Materia Prima. | Verificación de tipo de proceso activo (`PILADO`) en la hoja de costos. | **Factor aleatorio en cascarilla:** El sistema genera un costo arbitrario en cada corrida, alterando el costo neto de pilado. |
| **Transformación / Compactado** | Inclusión de Cascarilla como insumo directo en Pacas. | Órdenes de producción procesadas bajo la línea de Compactado. | Se debita el valor de cascarilla a granel como costo positivo de Materia Prima consumida. | Segregación de proceso mediante rutina especializada de pacas. | Variaciones en el factor de cascarilla trasladan fluctuaciones ficticias al costo de pacas terminadas. |
| **Transferencias Interplantas** | Trazabilidad del costo de origen en traslados locales. | Movimiento de entrada amparado por Guía de Remisión o Transferencia Local. | Adopta el costo unitario exacto del Kardex de la planta de salida vía enlace de documentos contables. | Búsqueda relacional en cadena entre orden de ingreso, guía y orden de salida origen. | Si se pierde el enlace documental en traslados, el sistema recurre a saldos históricos genéricos. |
| **Adquisiciones Agrícolas** | Asignación de costo por Liquidación de Compra (`CLQ`). | Ingreso de arroz en cáscara respaldado por liquidación a productor agrícola. | El lote ingresa a Kardex al costo unitario pactado en el documento de liquidación. | Filtro por tipo de comprobante `CLQ` y costo origen mayor a cero. | Si la liquidación carece de costo origen en base de datos, el sistema adopta el promedio ponderado del silo. |
| **Comercialización de Mercaderías** | Segregación de compras para reventa directa. | Compras comerciales de arroz o abarrotes que no corresponden a fertilizantes ni envases. | El ingreso se clasifica estrictamente en `COMERCIALIZACION`, excluyéndolo de líneas fabriles. | Filtro de exclusión por tipo de contenido (`FER`, `ENV`, `BOB`) y proceso origen. | Errores en la tipificación del producto al emitir la orden de compra podrían filtrar mercaderías a manufactura. |
| **Gestión de Insumos (Envases)** | Intercepción de ventas de sacos en sedes de acopio. | Salida de envases en sedes de Rioja o Bellavista respaldada por factura a cliente. | Se transforma la salida de inventario a operación comercial `VENTA`, capturando RUC y cliente. | Cruce con registros de facturación electrónica vinculados (`CMP.DOCUMENTO_CTBLE`). | Reclasificación de transacciones operativas en tiempo de costeo en lugar del registro en el origen del almacén. |
| **Fusión de Existencias (Uniones)** | Valuación de lotes unificados por media ponderada. | Transacción de consumo de arroz cáscara bajo `CONSUMO POR UNIÓN DE LOTES`. | Recalcula el costo del lote fusionado promediando los costos unitarios y volúmenes de los lotes consumidos. | Ejecución del procedimiento de cálculo de unión de lotes en base de datos. | Si se combinan lotes con dispersión de costos o calidades dispares, se aplana la rentabilidad de campo. |
| **Cierre de Inventarios** | Reconciliación forzada con Ecuación de Costo de Ventas. | Cierre final del mes para Comercialización, Mezcla, Temporal e Importación. | Ajusta proporcionalmente los saldos valorizados de los productos y asigna centavos sobrantes al de mayor valor. | Comparación contra la ecuación: $Inv. Inicial + Prod + Entradas - Salidas$. | **Distorsión de saldos:** Corrige discrepancias contables sin auditar si provienen de mermas físicas no registradas. |

---

## 4. METODOLOGÍA DE COSTEO

### 4.1. Filosofía de Costeo Implementada
El sistema aplica un modelo de **Costeo por Absorción Real**, complementado por la metodología contable del **Valor Relativo de Realización (Market Value Method)** para coproductos y subproductos agrícolas. No se utilizan costos estándar predeterminados; todos los costos asignados provienen de las erogaciones reales devengadas en el período.

### 4.2. Estructura de Costeo de la Orden de Producción
El costo total de manufactura de cada orden ($CTP$) se determina consolidando los siguientes componentes:

```
            +-----------------------------------------------------------+
            |        COSTO TOTAL DE PRODUCCIÓN DE LA ORDEN (CTP)        |
            +-----------------------------------------------------------+
                                          |
        +---------------------------------+---------------------------------+
        |                                 |                                 |
        v                                 v                                 v
+---------------+                 +---------------+                 +---------------+
| MATERIA PRIMA |                 | MANO DE OBRA  |                 |    COSTOS     |
|   NETA (MP)   |                 | DIRECTA (MO)  |                 |  INDIRECTOS   |
+---------------+                 +---------------+                 |   (CIF/CSV)   |
        |                                 |                         +---------------+
        |                                 |                                 |
        |-- Insumos consumidos            |-- Planillas pagadas             |-- Energía eléctrica
        |-- (-) Crédito Cascarilla        |   en el proceso /               |-- Depreciación maquin.
        |   (en Pilado)                   |   Kg producidos mes             |-- Envases y bobinas
        |-- (+) Débito Cascarilla         |                                 |-- Materiales aux.
            (en Compactado)               |                                 |-- Fletes y estibas
```

1. **Materia Prima Neta:** Corresponde a los kilogramos consumidos valuados al costo promedio que registraba el lote en el Kardex al momento del consumo. Si el proceso es Pilado, se le deduce el valor asignado a la cascarilla obtenida; si es Compactado, la cascarilla suma como insumo principal.
2. **Mano de Obra Directa:** Se obtiene de las planillas de sueldos consolidadas del mes por cada proceso y se distribuye en función directa a los kilogramos producidos por la orden frente al volumen total mensual de la línea.
3. **Energía Eléctrica:** Se prorratea el gasto total de energía de planta aplicando una matriz técnica porcentual por proceso fabril, distribuyéndose luego a cada orden según su volumen de molienda.
4. **Depreciación de Maquinaria y Activos Fijos:** Se carga la depreciación contable mensual de los equipos asignados a cada centro de beneficio, prorrateada linealmente por los kilogramos obtenidos en la orden.
5. **Envases y Bobinas:** Los materiales de empaque directo (sacos, bolsas, bobinas) no se prorratean de bolsas generales: se imputan a la orden según su consumo real registrado en la transacción de embolsado.
6. **Materiales Auxiliares y CIF Generales:** Los materiales auxiliares de mantenimiento y suministros se asignan por proceso; los catalogados como CIF general fabril se imputan al 100% a la línea de Pilado.
7. **Fletes y Estibas Fabriles:** Se prorratean entre todas las órdenes de molienda del mes sobre la base de la producción agregada de la empresa, excluyendo expresamente al proceso de compactado.

### 4.3. Distribución del Costo entre Coproductos y Subproductos (Cálculo Conjunto)
Al moler arroz en cáscara, se obtienen simultáneamente bienes de valor económico desigual: arroz pilado en presentaciones de primera calidad y subproductos de menor precio (arrocillo, ñelén, polvillo). 

Para no incurrir en la distorsión de asignar un costo unitario idéntico por kilogramo a un producto premium y a un descarte, el sistema aplica la siguiente secuencia técnica:
1. **Valorización Comercial Teórica:** Multiplica los kilogramos obtenidos de cada bien por su precio de venta de mercado registrado en la orden o por la última venta registrada en el sistema.
2. **Determinación del Factor de Absorción:** Divide el costo total acumulado de la orden ($CTP$) entre el valor de venta total estimado de todos los bienes resultantes:
   $$\text{Factor de Absorción} = \frac{\text{Costo Total de Producción de la Orden}}{\sum (\text{Kilogramos del Producto } i \times \text{Precio de Mercado } i)}$$
3. **Asignación Individual y Costo Unitario:** Aplica el factor a la valorización de cada producto, determinando el costo absorbido y dividiéndolo entre los kilogramos reales para fijar el costo unitario de ingreso al Kardex.

### 4.4. Mecánica de Ajuste por Servicios de Maquila Facturados (Paso 2)
Cuando una sede presta servicios de pilado o secado a terceros, los ingresos facturados deben aliviar la estructura de costos indirectos propios. El sistema implementa una regla de control:
- **Exclusión de la Materia Prima:** La reducción de costos por facturación de servicios **no afecta en ningún caso a la materia prima, insumos directos ni envases**.
- **Carga Exclusiva sobre Costos Elegibles:** El descuento se aplica única y proporcionalmente sobre los rubros de **Energía Eléctrica, Mano de Obra y Depreciación**, reduciendo la tasa de absorción de las órdenes de producción propias y reflejando el menor costo real soportado por la planta.

---

## 5. TRATAMIENTO DE LOS PROCESOS PRODUCTIVOS

```
+-------------------------------------------------------------------------------------------------------+
|                              MAPA DE PROCESOS PRODUCTIVOS Y SUS FLUJOS                                |
+-------------------------------------------------------------------------------------------------------+
|  [CÁSCARA / ACOPIO] ----> [PILADO INDUSTRIAL] ----------------> [ARROZ A GRANEL]                      |
|        |                         |                                     |                              |
|        |-- Fusión de Lotes       |-- Deduce Cascarilla                 |-- AÑEJAMIENTO (Silos)        |
|            (Media Ponderada)     |-- Absorbe 100% Mat. Aux. CIF        |-- MEZCLA ARTESANAL / INDUSTR.|
|                                  |-- Coproductos por Valor Mercado     |-- EMBOLSADO (Envases direct.)|
|                                  |                                     v                              |
|                                  +--------------------------> [PRODUCTO TERMINADO]                    |
|                                  |                                                                    |
|                                  v                                                                    |
|                           [CASCARILLA GRANEL] ----> [COMPACTADO] ----> [PACAS X TONELADA]             |
+-------------------------------------------------------------------------------------------------------+
```

### 5.1. Pilado Industrial
Constituye el núcleo del costo fabril. Transforma el arroz cáscara en arroz pilado y derivados. Es el único proceso que soporta la totalidad de los materiales auxiliares indirectos de planta y que descuenta la cascarilla como recupero de materia prima.

### 5.2. Añejamiento
Proceso de maduración en silos durante períodos prolongados. El arroz pilado fresco ingresa como insumo principal al costo unitario con que salió de molino, absorbiendo depreciación de silos y mano de obra de mantenimiento de existencias.

### 5.3. Embolsado
Línea de presentación comercial. No transforma el grano; añade valor mediante envases y bobinas específicas. Los costos de empaque se asignan con trazabilidad directa a la orden sin dispersión en cuotas indirectas.

### 5.4. Mezclas (Artesanal e Industrial)
Combina diferentes calidades de arroz para obtener perfiles específicos de producto. En el Almacén Central Lima, la mezcla artesanal posee reglas de prioridad en saldos sin lote para evitar el consumo de existencias de otras plantas.

### 5.5. Compactado de Pacas
Línea complementaria de aprovechamiento de biomasa. Prensado de cascarilla a granel para su venta a sectores avícolas o industriales. Se costea en una rutina independiente, absorbiendo cascarilla como materia prima y quedando excluida de fletes generales.

### 5.6. Comercialización e Importación
Líneas comerciales puras. Se encuentran aisladas del entorno de transformación para salvaguardar la pureza de los costos industriales de maquila y producción propia.

---

## 6. CONTROLES Y TRAZABILIDAD

Durante la auditoría del código se identificaron los siguientes mecanismos de control interno y elementos de trazabilidad:

### 6.1. Controles Preventivos
- **Validación de Periodo Único por Orden:** Impide procesar órdenes cuyas fechas de emisión se extiendan a más de un mes calendario, evitando que costos de distintos ejercicios se consoliden en una misma liquidación fabril.
- **Validación de Integridad de Flujo (Salida vs. Entrada):** Bloquea la liquidación de órdenes que tengan registrados consumos de materia prima pero carezcan de ingresos de producto terminado, impidiendo la pérdida de valor contable en inventarios en proceso no declarados.
- **Segregación de Compras Comerciales:** Impide que compras de arroz terminado ingresen a cuentas de procesamiento artesanal o industrial, forzando su clasificación en cuentas de mercadería para reventa.

### 6.2. Mecanismos de Trazabilidad y Consistencia
- **Trazabilidad en Transferencias Interalmacenes:** Mediante el cruce relacional entre guías de transferencia y órdenes de salida, el sistema asegura que el almacén receptor adopte el costo unitario y tipo de Kardex del almacén emisor, mitigando el riesgo de utilidades no realizadas en traslados internos.
- **Valuación Continua por Costo Promedio Ponderado Móvil:** Cada transacción recalcula en línea el costo unitario del inventario disponible. La lógica de prelación asegura que las compras e ingresos del día se procesen antes que las ventas del mismo día, evitando saldos negativos transitorios.
- **División Controlada de Movimientos (Mecanismo de Split):** Si una orden de despacho supera el stock físico del lote seleccionado, el sistema agota el lote de origen y genera particiones automáticas sobre los siguientes lotes disponibles, aplicando a cada tramo el costo real de su respectivo lote.
- **Auditoría de Descuentos por Maquila:** Las deducciones aplicadas a la energía, mano de obra y depreciación en el Paso 2 se registran de forma explícita en una tabla de auditoría (`WEB.descuento_servicio_facturado`), permitiendo verificar el factor de descuento aplicado a cada lote.

---

## 7. RIESGOS Y OPORTUNIDADES DE MEJORA

A continuación se exponen los riesgos identificados, clasificados por severidad y categorizados entre hallazgos comprobados en la lógica del sistema y riesgos potenciales que requieren validación operativa:

### 7.1. Hallazgos Comprobados en el Código (Nivel Crítico y Alto)

```
+-------------------------------------------------------------------------------------------------------+
|                                    MATRIZ DE RIESGOS DE AUDITORÍA                                     |
+-------------------------------------------------------------------------------------------------------+
|  [CRÍTICO] Factor Aleatorio en Costo de Cascarilla (mt_rand)                                          |
|            Impacto: Destruye la reproducibilidad del Kardex; cada recálculo altera el costo unitario. |
|                                                                                                       |
|  [CRÍTICO] Parámetros Operativos Fijos en Código Fuente (Año 2026 / Mes 4)                            |
|            Impacto: Rigidez operativa; riesgo de sobreescritura de periodos por ejecución web.        |
|                                                                                                       |
|  [ALTO]    Ajuste Forzado de Saldos contra Ecuación Contable                                          |
|            Impacto: Maquilla faltantes físicos o mermas distribuyéndolos en costos unitarios futuros. |
|                                                                                                       |
|  [ALTO]    Paradas Abruptas de Procesamiento mediante Instrucciones dd()                              |
|            Impacto: Riesgo de inconsistencia transaccional y tablas intermedias desalineadas.        |
|                                                                                                       |
|  [MEDIO]   Inconsistencias por Consumo Heurístico en Lotes Genéricos ('0000000000000000')            |
|            Impacto: Asignación arbitraria de costos en transferencias sin trazabilidad de campo.      |
+-------------------------------------------------------------------------------------------------------+
```

1. **Inyección de Costo Aleatorio en Cascarilla (`mt_rand`):**
   - *Condición Hallada:* En la rutina de carga de cascarilla ([`CostoProduccionTraits.php` L389](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L389)), el costo unitario se genera mediante la función de números aleatorios:
     ```php
     $factor = mt_rand(24, 400) / 1000; // Asigna un valor entre S/ 0.024 y S/ 0.400 por kg
     ```
   - *Impacto Contable y de Control:* **Destruye el principio de determinismo contable y reproducibilidad de saldos.** Si se procesa el Kardex de un mes y posteriormente se vuelve a ejecutar sin alterar transacciones físicas, los costos de la cascarilla cambiarán de forma impredecible. Esto altera el crédito de materia prima en Pilado, el costo de entrada en Compactado y el costo final de los productos terminados.
   - *Calificación:* **CRÍTICO - HALLAZGO COMPROBADO**.

2. **Parámetros de Ejecución Fijos en Código Fuente:**
   - *Condición Hallada:* En [`ReporteContabilidadController.php` L1648 y L1657](file:///c:/laragon/www/meta/app/Http/Controllers/ReporteContabilidadController.php#L1648), el año contable (`$anio = 2026`) y el bucle mensual (`for ($mes = 4; $mes <= 4; $mes++)`) se encuentran quemados en el código.
   - *Impacto Operacional:* Si un usuario ejecuta el reprocesamiento desde la interfaz web, el sistema procesará exclusivamente el mes de abril de 2026, ignorando otros períodos y generando riesgo de sobrescritura involuntaria de saldos ya cerrados.
   - *Calificación:* **CRÍTICO - HALLAZGO COMPROBADO**.

3. **Ajuste Forzado de Saldos Finales por Factor Escalar:**
   - *Condición Hallada:* En [`SincronizarCierreMesKardex()` L3181-L3245](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L3181-L3245), si el saldo acumulado en Kardex no coincide con el resultado teórico de la Ecuación de Costo de Ventas, el sistema calcula un factor ($Target / Actual$) y multiplica los saldos de todos los productos por dicho coeficiente, asignando los céntimos sobrantes al producto de mayor valor.
   - *Impacto Contable:* Si la discrepancia obedece a mermas físicas no reportadas, robos sistemáticos o consumos no registrados, el ajuste forzado absorbe la diferencia incrementando artificialmente el valor unitario de las existencias remanentes, vulnerando la exactitud de los inventarios según NIC 2.
   - *Calificación:* **ALTO - RIESGO CONTABLE RELEVANTE**.

4. **Interrupción Abrupta del Proceso mediante Comandos `dd()`:**
   - *Condición Hallada:* Ante anomalías de validación o detección de saldos negativos, el sistema ejecuta directamente comandos `dd()` ([`CostoProduccionTraits.php` L485, L539, L1493](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L485)).
   - *Impacto Técnico:* Aborta la ejecución de PHP inmediatamente, impidiendo la captura controlada de excepciones y dejando tablas intermedias o snapshots en estados transaccionales parcialmente modificados.
   - *Calificación:* **ALTO - DEFICIENCIA DE CONTROL OPERATIVO**.

### 7.2. Aspectos Pendientes de Validación Operativa (Riesgos Potenciales)
- **Desactivación de Gastos Vinculados de Importación y Compra:** Las líneas que prorrateaban gastos de flete y aduanas (cuenta contable 201111) sobre las compras locales se encuentran comentadas ([`CostoProduccionTraits.php` L925](file:///c:/laragon/www/meta/app/Traits/CostoProduccionTraits.php#L925)). Se requiere validar con Contabilidad si estos costos se están imputando directamente a resultados en lugar de capitalizarse en el inventario.
- **Asignación Heurística en Lotes Genéricos (`0000000000000000`):** En transacciones de consumo sin especificación de lote, el sistema aplica priorizaciones automáticas de saldos disponibles. Se requiere auditar si esta práctica encubre desvíos entre los silos físicos y los saldos contables.

---

## 8. CONCLUSIONES

1. **Diseño Metodológico Avanzado:** El proceso implementa un esquema de costeo industrial por absorción real sofisticado y acorde a la naturaleza de la molienda de arroz, destacando la asignación de costos conjuntos mediante el Valor Relativo de Mercado y la segregación del impacto de servicios de maquila a terceros.
2. **Deficiencias Críticas de Determinismo y Control:** La presencia de variables pseudoaleatorias (`mt_rand`) en la valorización de subproductos y la inclusión de parámetros de tiempo fijos en el código fuente constituyen debilidades severas de control interno que comprometen la trazabilidad y la reproducibilidad de los estados de costos.
3. **Mecanismo de Cuadre que Requiere Supervisión:** Si bien el cierre sincroniza los saldos contra la Ecuación de Costo de Ventas, la práctica de escalar los inventarios finales para forzar la cuadratura contable traslada distorsiones operativas a los costos unitarios del mes siguiente, requiriendo revisión y autorización formal del área de Control Interno.

---

## 9. RECOMENDACIONES

Con base en los hallazgos descritos, se proponen las siguientes acciones correctivas y de fortalecimiento priorizadas:

```
+---------------------------------------------------------------------------------------------------+
|                                  PLAN DE ACCIÓN Y RECOMENDACIONES                                 |
+---------------------------------------------------------------------------------------------------+
| PRIORIDAD 1: INMEDIATA                                                                            |
| 1. Reemplazar mt_rand() por un tarifario técnico o costo promedio de mercado auditable.           |
| 2. Parametrizar dinámicamente Año y Rango de Meses desde la interfaz / consola.                   |
| 3. Sustituir comandos dd() por manejo estructurado de excepciones con reversión transaccional.    |
|                                                                                                   |
| PRIORIDAD 2: MEDIANO PLAZO                                                                        |
| 4. Formalizar el protocolo de cuadre contable: registrar diferencias en cuentas de ajuste/merma.  |
| 5. Definir la política de capitalización de Gastos Vinculados (fletes/aduanas de compra).        |
| 6. Implementar un log formal de auditoría de costeo que registre usuario, fecha y parámetros.     |
+---------------------------------------------------------------------------------------------------+
```

### Prioridad 1: Acciones Inmediatas (Mitigación de Riesgos Críticos)
1. **Eliminar la Asignación Aleatoria de Costo en Cascarilla:**
   - *Acción:* Modificar el procedimiento `CargarCascarillaKardex` suprimiendo la instrucción `mt_rand()`. Establecer una tabla paramétrica de precios de referencia aprobada por la Gerencia de Finanzas o adoptar el costo promedio ponderado de las transacciones comerciales reales de cascarilla.
   - *Responsables:* Subgerencia de TI / Contabilidad de Costos.
2. **Parametrizar el Control de Periodos en Ejecución:**
   - *Acción:* Adaptar el método `ProcesarKardex_CostoProduccion()` para que reciba el año y los meses a procesar como argumentos de entrada validados, impidiendo que existan valores fijos en el código fuente.
   - *Responsables:* Subgerencia de TI.
3. **Reemplazar Interrupciones Abruptas (`dd`) por Control Transaccional:**
   - *Acción:* Sustituir las instrucciones `dd()` por el lanzamiento de excepciones de negocio (`BusinessException`), garantizando la ejecución de `DB::rollBack()` para que ninguna falla parcial deje saldos inconsistentes en la base de datos.
   - *Responsables:* Arquitectura de Software / TI.

### Prioridad 2: Acciones a Mediano Plazo (Mejora del Entorno de Control)
4. **Transparentar las Diferencias de Inventario en el Cierre Mensual:**
   - *Acción:* En lugar de escalar silenciosamente los saldos de inventario en `SincronizarCierreMesKardex`, el sistema debe emitir un reporte de discrepancias entre el Kardex Físico y la Ecuación Contable. Toda variación debe registrarse en cuentas contables de ajuste de inventario o mermas con la debida aprobación de la Gerencia de Administración y Finanzas.
   - *Responsables:* Contabilidad General / Auditoría Interna.
5. **Definir e Implementar la Política de Gastos Vinculados:**
   - *Acción:* Evaluar con el área contable la reactivación formal del módulo de gastos vinculados de compras (`ALM.GASTOS_VINCULADOS_KARDEX`), garantizando que los fletes de abastecimiento formen parte del costo de adquisición conforme a NIC 2.
   - *Responsables:* Contabilidad de Costos / Logística.
6. **Bitácora Automatizada de Reprocesamiento:**
   - *Acción:* Incorporar una tabla de pistas de auditoría que registre cada ejecución del costeo: usuario responsable, fecha/hora, sedes procesadas, versión del algoritmo y sumatorias de control antes y después del recálculo.
   - *Responsables:* Subgerencia de TI / Control Interno.

---

**Elaborado por:** Antigravity AI Coding Assistant  
**Referencia Técnica Sustentatoria:** [`INFORME_ANALISIS_KARDEX_COSTO_PRODUCCION.md`](file:///c:/laragon/www/meta/INFORME_ANALISIS_KARDEX_COSTO_PRODUCCION.md)
