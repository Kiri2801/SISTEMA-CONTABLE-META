<div class="row" style="margin-top: 10px; margin-bottom: 20px; display: flex; justify-content: center;">
    <div class="col-sm-8 col-md-6 col-xs-12">
        <div class="input-group" style="box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <span class="input-group-addon" style="background-color: #f1f5f9; border-color: #cbd5e1; color: #64748b;">
                <i class="icon mdi mdi-search" style="font-size: 16px;"></i>
            </span>
            <input type="text" id="filtrar-producto-val" class="form-control" placeholder="Escribe el nombre del producto para filtrar en todas las tablas..." style="border-color: #cbd5e1; height: 38px; font-weight: 500; color: #1e293b;">
        </div>
        <p style="font-size: 11px; color: #64748b; margin-top: 5px; margin-left: 2px;">
            * El filtro aislará el producto ingresado en todas las tablas de validación de manera simultánea.
        </p>
    </div>
</div>

<div class="row">
    <div class="col-xs-12 text-center" style="margin-bottom: 15px;">
        <h4 style="font-weight: 700; color: #1e293b; text-transform: uppercase; letter-spacing: 1px; margin: 0; font-size: 16px;">
            Resumen de Cálculo en Kardex (Validación)
        </h4>
    </div>
</div>

<!-- ==================== SECCIÓN 1: INVENTARIO INICIAL ==================== -->
<div class="row" style="margin-bottom: 5px;">
    <div class="col-md-6 col-sm-6 col-xs-12">
        <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 20px;">
            <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
                <i class="mdi mdi-play-circle-outline"></i> Inventario Inicial
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 12px; color: #334155; width: 100%;">
                    <thead>
                        <tr style="background-color: #1e293b; color: #ffffff;">
                            <th style="padding: 10px 12px; width: 50%;">Producto</th>
                            <th style="text-align: right; padding: 10px 12px; width: 25%;">Cantidad (KG)</th>
                            <th style="text-align: right; padding: 10px 12px; width: 25%;">Valor (S/.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalInicialSoles = 0;
                            $totalInicialKg = 0;
                        @endphp
                        @if(!empty($ls_Productos))
                            @foreach ($ls_Productos as $producto) 
                                @php
                                    $items = array_filter($ls_SaldoInicial, function($i) use ($producto) {
                                        return $i['COD_PRODUCTO'] == $producto['COD_PRODUCTO'];
                                    });
                                    $can_kg = 0;
                                    $can_saldo = 0;
                                    foreach($items as $i) {
                                        $can_kg += $i['CAN_KG'];
                                        $can_saldo += $i['CAN_SALDO'];
                                    }
                                    $totalInicialKg += $can_kg;
                                    $totalInicialSoles += $can_saldo;
                                    $prod_nombre_lower = strtolower($producto['NOM_PRODUCTO'] ?? '');
                                @endphp
                                <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                                    <td style="padding: 8px 12px; font-weight: 500;">{{ $producto['NOM_PRODUCTO'] ?? '-' }}</td>
                                    <td style="text-align: right; padding: 8px 12px;">{{ number_format($can_kg, 2) }}</td>
                                    <td style="text-align: right; padding: 8px 12px;">{{ number_format($can_saldo, 2) }}</td>                   
                                </tr>
                            @endforeach
                        @endif
                        <tr class="row-total" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                            <td style="padding: 10px 12px;">TOTAL INVENTARIO INICIAL</td>
                            <td style="text-align: right; padding: 10px 12px;">{{ number_format($totalInicialKg, 2) }}</td>
                            <td style="text-align: right; padding: 10px 12px;">{{ number_format($totalInicialSoles, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================== SECCIÓN 2: PRODUCCIÓN ==================== -->
<div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
        <i class="mdi mdi-wrench"></i> 1.- Producción
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
            <thead>
                <tr style="background-color: #1e293b; color: #ffffff;">
                    <th rowspan="2" style="text-align: left; vertical-align: middle; padding: 10px 12px; width: 20%;">Producto</th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th colspan="2" style="text-align: center; padding: 6px 4px; font-weight: 600; border-bottom: 1px solid #475569;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                        </th>
                    @endfor
                </tr>
                <tr style="background-color: #334155; color: #ffffff;">
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align: center; padding: 4px; font-weight: 500;">Kg</th>
                        <th style="text-align: center; padding: 4px; font-weight: 500;">S/.</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php 
                    $ProducidoPorMes = [];
                    $ProducidoPorMesCosto = [];
                    $ProducidoPorMesProducto = [];
                    $ProducidoPorMesProductoCosto = [];
                @endphp
                @if(!empty($ls_Productos))
                    @foreach ($ls_Productos as $producto)                     
                        @php  
                            $nombre = $producto['NOM_PRODUCTO']; 
                            $prod_nombre_lower = strtolower($nombre ?? '');
                        @endphp
                        @if(!empty($ls_Producido))
                            @foreach($ls_Producido as $nom => $item)    
                                @php     
                                if ($nom == $producto['COD_PRODUCTO']) {
                                    foreach ($item as $centros) {            
                                        foreach ($centros as $det) {
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $can_kg         = $det['CAN_KG'];
                                            $costo          = $det['CAN_PRECIO_TOTAL'];
                                            $nro_mes        = $det["NRO_MES"];

                                            if (!isset($ProducidoPorMes[$nro_mes])) { $ProducidoPorMes[$nro_mes] = 0; }                            
                                            $ProducidoPorMes[$nro_mes] += $can_kg;

                                            if (!isset($ProducidoPorMesCosto[$nro_mes])) { $ProducidoPorMesCosto[$nro_mes] = 0; }                            
                                            $ProducidoPorMesCosto[$nro_mes] += $costo;
                                            
                                            if (!isset($ProducidoPorMesProducto[$producto_id][$nro_mes])) {
                                                $ProducidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                            }
                                            $ProducidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;

                                            if (!isset($ProducidoPorMesProductoCosto[$producto_id][$nro_mes])) {
                                                $ProducidoPorMesProductoCosto[$producto_id][$nro_mes]['costo'] = 0;
                                            }
                                            $ProducidoPorMesProductoCosto[$producto_id][$nro_mes]['costo'] += $costo;
                                        }
                                    }    
                                }      
                                @endphp  
                            @endforeach
                        @endif
                        <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                            <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nombre }}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($ProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? number_format($ProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'], 2) : '0.00' }}</td>
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($ProducidoPorMesProductoCosto[$producto['COD_PRODUCTO']][$i]['costo']) ? number_format($ProducidoPorMesProductoCosto[$producto['COD_PRODUCTO']][$i]['costo'], 2) : '0.00' }}</td>
                            @endfor          
                        </tr>
                    @endforeach
                @endif
                <tr class="row-total" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                    <td style="padding: 8px 12px;">TOTALES</td>  
                    @for ($i = 1; $i <= 12; $i++)                
                        <td style="text-align: right; padding: 8px 4px;">{{ isset($ProducidoPorMes[$i]) ? number_format($ProducidoPorMes[$i], 2) : '0.00' }}</td>
                        <td style="text-align: right; padding: 8px 4px;">{{ isset($ProducidoPorMesCosto[$i]) ? number_format($ProducidoPorMesCosto[$i], 2) : '0.00' }}</td>
                    @endfor          
                </tr>
            </tbody>
        </table>
    </div>
</div>


<!-- ==================== SECCIÓN 3: INGRESO TRANSFERENCIA LOCAL ==================== -->
<div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
        <i class="mdi mdi-swap-horizontal"></i> Ingreso Transferencia Local
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
            <thead>
                <tr style="background-color: #1e293b; color: #ffffff;">
                    <th rowspan="2" style="text-align: left; vertical-align: middle; padding: 10px 12px; width: 20%;">Producto</th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th colspan="2" style="text-align: center; padding: 6px 4px; font-weight: 600; border-bottom: 1px solid #475569;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                        </th>
                    @endfor
                </tr>
                <tr style="background-color: #334155; color: #ffffff;">
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align: center; padding: 4px; font-weight: 500;">Kg</th>
                        <th style="text-align: center; padding: 4px; font-weight: 500;">S/.</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php 
                    $IngresoTransferenciaLocalMes = [];
                    $IngresoTransferenciaLocalMesProducto = [];
                @endphp
                @if(!empty($ls_Productos))
                    @foreach ($ls_Productos as $producto)                     
                        @php  
                            $nombre = $producto['NOM_PRODUCTO']; 
                            $prod_nombre_lower = strtolower($nombre ?? '');
                        @endphp
                        @if(!empty($ls_IngresoTransferenciaLocal))
                            @foreach($ls_IngresoTransferenciaLocal as $nom => $item)    
                                @php     
                                if ($nom == $producto['COD_PRODUCTO']) {
                                    foreach ($item as $centros) {            
                                        foreach ($centros as $det) {
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $can_kg         = $det['CAN_KG'];
                                            $costoingreso   = $det['CAN_PRECIO_TOTAL'];
                                            $nro_mes        = $det["NRO_MES"];

                                            if (!isset($IngresoTransferenciaLocalMes[$nro_mes])) { $IngresoTransferenciaLocalMes[$nro_mes] = 0; }                            
                                            $IngresoTransferenciaLocalMes[$nro_mes] += $costoingreso;
                                            
                                            if (!isset($IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes])) {
                                                $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                                $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['costo_ingreso'] = 0;
                                            }
                                            $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                            $IngresoTransferenciaLocalMesProducto[$producto_id][$nro_mes]['costo_ingreso'] += $costoingreso;
                                        }
                                    }    
                                }      
                                @endphp  
                            @endforeach
                        @endif
                        <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                            <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nombre }}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? number_format($IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'], 2) : '0.00' }}</td>
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso']) ? number_format($IngresoTransferenciaLocalMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso'], 2) : '0.00' }}</td>
                            @endfor          
                        </tr>
                    @endforeach
                @endif
                <tr class="row-total" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                    <td style="padding: 8px 12px;">TOTALES</td>  
                    @for ($i = 1; $i <= 12; $i++)  
                        <td style="text-align: right; padding: 8px 4px;">-</td>              
                        <td style="text-align: right; padding: 8px 4px; font-weight: bold;">{{ isset($IngresoTransferenciaLocalMes[$i]) ? number_format($IngresoTransferenciaLocalMes[$i], 2) : '0.00' }}</td>
                    @endfor          
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ==================== SECCIÓN 4: OTROS INGRESOS ==================== -->
<div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
        <i class="mdi mdi-plus-box"></i> Otros Ingresos (Ajustes, etc)
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
            <thead>
                <tr style="background-color: #1e293b; color: #ffffff;">
                    <th rowspan="2" style="text-align: left; vertical-align: middle; padding: 10px 12px; width: 20%;">Producto</th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th colspan="2" style="text-align: center; padding: 6px 4px; font-weight: 600; border-bottom: 1px solid #475569;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                        </th>
                    @endfor
                </tr>
                <tr style="background-color: #334155; color: #ffffff;">
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align: center; padding: 4px; font-weight: 500;">Kg</th>
                        <th style="text-align: center; padding: 4px; font-weight: 500;">S/.</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php 
                    $OtrosIngresosMes = [];
                    $OtrosIngresosMesProducto = [];
                @endphp
                @if(!empty($ls_Productos))
                    @foreach ($ls_Productos as $producto)                     
                        @php  
                            $nombre = $producto['NOM_PRODUCTO']; 
                            $prod_nombre_lower = strtolower($nombre ?? '');
                        @endphp
                        @if(!empty($ls_OtrosIngresos))
                            @foreach($ls_OtrosIngresos as $nom => $item)    
                                @php     
                                if ($nom == $producto['COD_PRODUCTO']) {
                                    foreach ($item as $centros) {            
                                        foreach ($centros as $det) {
                                            $producto_id    = $det['COD_PRODUCTO'];
                                            $can_kg         = $det['CAN_KG'];
                                            $costoingreso   = $det['CAN_PRECIO_TOTAL'];
                                            $nro_mes        = $det["NRO_MES"];

                                            if (!isset($OtrosIngresosMes[$nro_mes])) { $OtrosIngresosMes[$nro_mes] = 0; }                            
                                            $OtrosIngresosMes[$nro_mes] += $costoingreso;
                                            
                                            if (!isset($OtrosIngresosMesProducto[$producto_id][$nro_mes])) {
                                                $OtrosIngresosMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                                $OtrosIngresosMesProducto[$producto_id][$nro_mes]['costo_ingreso'] = 0;
                                            }
                                            $OtrosIngresosMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                            $OtrosIngresosMesProducto[$producto_id][$nro_mes]['costo_ingreso'] += $costoingreso;
                                        }
                                    }    
                                }      
                                @endphp  
                            @endforeach
                        @endif
                        <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                            <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nombre }}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                               <td style="text-align: right; padding: 6px 4px;">{{ isset($OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? number_format($OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'], 2) : '0.00' }}</td>
                               <td style="text-align: right; padding: 6px 4px;">{{ isset($OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso']) ? number_format($OtrosIngresosMesProducto[$producto['COD_PRODUCTO']][$i]['costo_ingreso'], 2) : '0.00' }}</td>
                            @endfor          
                        </tr>
                    @endforeach
                @endif
                <tr class="row-total" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                    <td style="padding: 8px 12px;">TOTALES</td>  
                    @for ($i = 1; $i <= 12; $i++)  
                        <td style="text-align: right; padding: 8px 4px;">-</td>              
                        <td style="text-align: right; padding: 8px 4px; font-weight: bold;">{{ isset($OtrosIngresosMes[$i]) ? number_format($OtrosIngresosMes[$i], 2) : '0.00' }}</td>
                    @endfor          
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ==================== SECCIÓN 5: PRODUCTOS VENDIDOS ==================== -->
<div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
        <i class="mdi mdi-trending-up"></i> 2.- Productos Vendidos
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
            <thead>
                <tr style="background-color: #1e293b; color: #ffffff;">
                    <th rowspan="2" style="text-align: left; vertical-align: middle; padding: 10px 12px; width: 20%;">Producto</th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th colspan="2" style="text-align: center; padding: 6px 4px; font-weight: 600; border-bottom: 1px solid #475569;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                        </th>
                    @endfor
                </tr>
                <tr style="background-color: #334155; color: #ffffff;">
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align: center; padding: 4px; font-weight: 500;">Kg</th>
                        <th style="text-align: center; padding: 4px; font-weight: 500;">Costo Venta</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php 
                    $vendidoPorMes = [];
                    $VendidoPorMesProducto = [];
                @endphp
                @if(!empty($ls_Productos))
                    @foreach ($ls_Productos as $producto)                     
                        @php  
                            $nombre = $producto['NOM_PRODUCTO']; 
                            $prod_nombre_lower = strtolower($nombre ?? '');
                        @endphp
                        @if(!empty($ls_Vendido))
                            @foreach($ls_Vendido as $index => $item)       
                                @php   
                                    if ($index == $producto['COD_PRODUCTO']) {
                                        foreach ($item as $centros) {            
                                            foreach ($centros as $det) {
                                                $producto_id    = $det['COD_PRODUCTO'];
                                                $can_kg         = $det['CAN_PRODUCTO'];
                                                $costoventa     = $det['CAN_PRECIO_TOTAL'];
                                                $nro_mes        = $det["NRO_MES"];
                                                
                                                if (!isset($vendidoPorMes[$nro_mes])) { $vendidoPorMes[$nro_mes] = 0; }                            
                                                $vendidoPorMes[$nro_mes] += $costoventa;

                                                if (!isset($VendidoPorMesProducto[$producto_id][$nro_mes])) {
                                                    $VendidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                                    $VendidoPorMesProducto[$producto_id][$nro_mes]['costoventa'] = 0;
                                                }
                                                $VendidoPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                                $VendidoPorMesProducto[$producto_id][$nro_mes]['costoventa'] += $costoventa;
                                            }
                                        }    
                                    }   
                                @endphp   
                            @endforeach
                        @endif
                        <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                            <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nombre }}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? number_format($VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'], 2) : '0.00' }}</td>
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costoventa']) ? number_format($VendidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costoventa'], 2) : '0.00' }}</td>
                            @endfor          
                        </tr>
                    @endforeach
                @endif
                <tr class="row-total" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                    <td style="padding: 8px 12px;">TOTALES</td>  
                    @for ($i = 1; $i <= 12; $i++)                
                         <td style="text-align: right; padding: 8px 4px;">-</td>
                         <td style="text-align: right; padding: 8px 4px; font-weight: bold;">{{ isset($vendidoPorMes[$i]) ? number_format($vendidoPorMes[$i], 2) : '0.00' }}</td>                           
                    @endfor          
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ==================== SECCIÓN 6: SALIDAS POR PROCESO (MAQUILA) ==================== -->
@php 
    $salidaPorMes = [];
    $SalidaPorMesProducto = [];
@endphp
@if(!empty($ls_SalidaMaquila))
    @foreach($ls_SalidaMaquila as $index => $item)
        <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
            <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
                <i class="mdi mdi-arrow-up-bold-box-outline"></i> Salidas: {{ $index }} (S/.)
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
                    <thead>
                        <tr style="background-color: #1e293b; color: #ffffff;">
                            <th style="text-align: left; padding: 10px 12px; width: 20%;">Producto</th>
                            @for ($i = 1; $i <= 12; $i++)
                                <th style="text-align: center; padding: 10px 4px; font-weight: 600;">
                                    {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                                </th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody>
                        @php 
                            $salidaPorMesProceso = [];
                            $SalidaPorMesProductoProceso = [];
                        @endphp
                        @if(!empty($ls_Productos))
                            @foreach ($ls_Productos as $producto)                     
                                @php  
                                    $nombre = $producto['NOM_PRODUCTO']; 
                                    $prod_nombre_lower = strtolower($nombre ?? '');
                                @endphp
                                @if(!empty($item))
                                    @foreach($item as $prodIdx => $prod)
                                        @if($prodIdx == $producto['COD_PRODUCTO']) 
                                            @foreach($prod as $det)       
                                                @php   
                                                    $producto_id    = $det['COD_PRODUCTO'];
                                                    $can_kg         = $det['CAN_PRODUCTO'];
                                                    $costoventa     = $det['CAN_PRECIO_TOTAL'];
                                                    $nro_mes        = $det["NRO_MES"];
                                                    
                                                    if (!isset($salidaPorMesProceso[$nro_mes])) { $salidaPorMesProceso[$nro_mes] = 0; }                            
                                                    $salidaPorMesProceso[$nro_mes] += $costoventa;
                                                    
                                                    if (!isset($SalidaPorMesProductoProceso[$producto_id][$nro_mes])) {
                                                        $SalidaPorMesProductoProceso[$producto_id][$nro_mes]['costoventa'] = 0;
                                                    }
                                                    $SalidaPorMesProductoProceso[$producto_id][$nro_mes]['costoventa'] += $costoventa;

                                                    if (!isset($salidaPorMes[$nro_mes])) { $salidaPorMes[$nro_mes] = 0; }                            
                                                    $salidaPorMes[$nro_mes] += $costoventa;

                                                    if (!isset($SalidaPorMesProducto[$producto_id][$nro_mes])) {
                                                        $SalidaPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                                        $SalidaPorMesProducto[$producto_id][$nro_mes]['costoventa'] = 0;
                                                    }
                                                    $SalidaPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                                    $SalidaPorMesProducto[$producto_id][$nro_mes]['costoventa'] += $costoventa;
                                                @endphp  
                                            @endforeach  
                                        @endif
                                    @endforeach 
                                @endif
                                <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                                    <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nombre }}</td>  
                                    @for ($i = 1; $i <= 12; $i++)                
                                        <td style="text-align: right; padding: 6px 4px;">{{ isset($SalidaPorMesProductoProceso[$producto['COD_PRODUCTO']][$i]['costoventa']) ? number_format($SalidaPorMesProductoProceso[$producto['COD_PRODUCTO']][$i]['costoventa'], 2) : '0.00' }}</td>
                                    @endfor          
                                </tr>
                            @endforeach 
                        @endif
                        <tr class="row-total" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                            <td style="padding: 8px 12px;">TOTAL PROCESO</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; padding: 8px 4px; font-weight: bold;">{{ isset($salidaPorMesProceso[$i]) ? number_format($salidaPorMesProceso[$i], 2) : '0.00' }}</td>                           
                            @endfor 
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
@endif

<!-- ==================== SECCIÓN 7: INVENTARIO FINAL ==================== -->
<div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
    <div class="panel-heading" style="background-color: #f1f5f9; color: #1e293b; font-weight: 700; font-size: 13px; padding: 10px 15px; border-bottom: 1px solid #cbd5e1;">
        <i class="mdi mdi-stop-circle-outline"></i> 4.- Inventario Final
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
            <thead>
                <tr style="background-color: #1e293b; color: #ffffff;">
                    <th rowspan="2" style="text-align: left; vertical-align: middle; padding: 10px 12px; width: 20%;">Producto</th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th colspan="2" style="text-align: center; padding: 6px 4px; font-weight: 600; border-bottom: 1px solid #475569;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                        </th>
                    @endfor
                </tr>
                <tr style="background-color: #334155; color: #ffffff;">
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align: center; padding: 4px; font-weight: 500;">Kg</th>
                        <th style="text-align: center; padding: 4px; font-weight: 500;">S/.</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php 
                    $saldoFinalPorMesKg = [];
                    $saldoFinalPorMesSo = [];
                    $saldoFinalPorMesProducto = [];
                @endphp
                @if(!empty($ls_Productos))
                    @foreach ($ls_Productos as $producto)                     
                        @php  
                            $nombre = $producto['NOM_PRODUCTO']; 
                            $prod_nombre_lower = strtolower($nombre ?? '');
                        @endphp
                        @if(!empty($ls_SaldoFinal))
                            @foreach($ls_SaldoFinal as $item)     
                                @if($item['COD_PRODUCTO'] == $producto['COD_PRODUCTO']) 
                                    @php   
                                        $producto_id = $item['COD_PRODUCTO'];
                                        $can_kg    = $item['CAN_KG'];
                                        $costo     = $item['CAN_SALDO'];
                                        $nro_mes   = $item["NRO_MES"];
                                        
                                        if (!isset($saldoFinalPorMesKg[$nro_mes])) { $saldoFinalPorMesKg[$nro_mes] = 0; }                            
                                        $saldoFinalPorMesKg[$nro_mes] += $can_kg;
                                        if (!isset($saldoFinalPorMesSo[$nro_mes])) { $saldoFinalPorMesSo[$nro_mes] = 0; }                            
                                        $saldoFinalPorMesSo[$nro_mes] += $costo;

                                        if (!isset($saldoFinalPorMesProducto[$producto_id][$nro_mes])) {
                                            $saldoFinalPorMesProducto[$producto_id][$nro_mes]['can_kg'] = 0;
                                            $saldoFinalPorMesProducto[$producto_id][$nro_mes]['costo'] = 0;
                                        }
                                        $saldoFinalPorMesProducto[$producto_id][$nro_mes]['can_kg'] += $can_kg;
                                        $saldoFinalPorMesProducto[$producto_id][$nro_mes]['costo'] += $costo;                              
                                    @endphp   
                                @endif                              
                            @endforeach
                        @endif
                        <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                            <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nombre }}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg']) ? number_format($saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['can_kg'], 2) : '0.00' }}</td>
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo']) ? number_format($saldoFinalPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo'], 2) : '0.00' }}</td>
                            @endfor          
                        </tr>
                    @endforeach
                @endif
                <tr class="row-total" style="background-color: #cbd5e1; font-weight: 700; color: #1e293b;">
                    <td style="padding: 8px 12px;">TOTALES</td>  
                    @for ($i = 1; $i <= 12; $i++)     
                        <td style="text-align: right; padding: 8px 4px; font-weight: bold;">{{ isset($saldoFinalPorMesKg[$i]) ? number_format($saldoFinalPorMesKg[$i], 2) : '0.00' }}</td>  
                        <td style="text-align: right; padding: 8px 4px; font-weight: bold;">{{ isset($saldoFinalPorMesSo[$i]) ? number_format($saldoFinalPorMesSo[$i], 2) : '0.00' }}</td>                           
                    @endfor          
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- ==================== SECCIÓN 8: VALIDACIONES ==================== -->
@php
    // Pre-cálculo de Costo Producido según Kardex
    $CostoProducidoPorMes = [];
    $CostoProducidoPorMesProducto = [];
    if (!empty($ls_Productos)) {
        foreach ($ls_Productos as $producto) {
            if (!empty($ls_Producido)) {
                foreach ($ls_Producido as $index => $item) {
                    if ($index == $producto['COD_PRODUCTO']) {
                        foreach ($item as $centros) {
                            foreach ($centros as $det) {
                                $producto_id = $det['COD_PRODUCTO'];
                                $costo       = $det['CAN_PRECIO_TOTAL'];
                                $nro_mes     = $det["NRO_MES"];

                                if (!isset($CostoProducidoPorMes[$nro_mes])) { $CostoProducidoPorMes[$nro_mes] = 0; }
                                $CostoProducidoPorMes[$nro_mes] += $costo;

                                if (!isset($CostoProducidoPorMesProducto[$producto_id][$nro_mes])) {
                                    $CostoProducidoPorMesProducto[$producto_id][$nro_mes]['costo'] = 0;
                                }
                                $CostoProducidoPorMesProducto[$producto_id][$nro_mes]['costo'] += $costo;
                            }
                        }
                    }
                }
            }
        }
    }

    // Pre-cálculo de Ecuación (If - Io + Sal + CV) para comparar totales mes a mes
    $CostoCalculoProducidoPorMes = [];
    $CostoCalculoProducidoPorMesProducto = [];
    if (!empty($ls_Productos)) {
        foreach ($ls_Productos as $prodCalc) {
            for ($mIdx = 1; $mIdx <= 12; $mIdx++) {
                if ($mIdx <= $max_mes) {
                    $sal_fin = isset($saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo']) ? $saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] : 0;
                    $sal_fin_mes_ant = isset($saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx-1]['costo']) ? $saldoFinalPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx-1]['costo'] : 0;
                    $cos_ven = isset($VendidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa']) ? $VendidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa'] : 0;
                    $cos_sal = isset($SalidaOtrosPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costosalida']) ? $SalidaOtrosPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costosalida'] : 0;
                    $cos_ing_transf = isset($IngresoTransferenciaLocalMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso']) ? $IngresoTransferenciaLocalMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso'] : 0;
                    $cos_ing_otros = isset($OtrosIngresosMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso']) ? $OtrosIngresosMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo_ingreso'] : 0;
                    $sal_maq = isset($SalidaPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa']) ? $SalidaPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costoventa'] : 0;

                    $costoCalc = ($sal_fin + $cos_ven + $sal_maq + $cos_sal - $cos_ing_transf - $cos_ing_otros);
                    $costoCalc = $costoCalc - $sal_fin_mes_ant;

                    $salini_sum = collect(array_filter($ls_SaldoInicial, function($item) use ($prodCalc) {
                        return $item['COD_PRODUCTO'] == $prodCalc['COD_PRODUCTO'];
                    }))->sum('CAN_SALDO');

                    if ($mIdx == 1) {
                        $costoCalc -= $salini_sum;
                    }

                    // Normalizar residuo menor a 5 céntimos si el producto no tuvo producción en Kardex
                    $prodKxMes = $CostoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] ?? 0;
                    if (abs($prodKxMes) < 0.0001 && abs($costoCalc) < 0.05) {
                        $costoCalc = 0;
                    }

                    if (stripos((string)$costoCalc, 'e') !== false) {
                        $costoCalc = sprintf('%.10f', $costoCalc);
                    }
                } else {
                    $costoCalc = 0;
                }

                if (!isset($CostoCalculoProducidoPorMes[$mIdx])) { $CostoCalculoProducidoPorMes[$mIdx] = 0; }
                $CostoCalculoProducidoPorMes[$mIdx] += $costoCalc;

                if (!isset($CostoCalculoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx])) {
                    $CostoCalculoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] = 0;
                }
                $CostoCalculoProducidoPorMesProducto[$prodCalc['COD_PRODUCTO']][$mIdx]['costo'] += $costoCalc;
            }
        }
    }
@endphp
<div class="panel panel-default" style="border: 2px solid #22c55e; border-radius: 8px; overflow: hidden; margin-bottom: 25px;">
    <div class="panel-heading" style="background-color: #22c55e; color: #ffffff; font-weight: 700; font-size: 13px; padding: 10px 15px;">
        <i class="mdi mdi-checkbox-marked-circle-outline"></i> Validaciones
    </div>
    
    <!-- 8.1 Costo de Producción según Kardex -->
    <div style="padding: 10px 15px; background-color: #f0fdf4; border-bottom: 1px solid #bbf7d0; font-weight: 700; color: #166534; font-size: 12px;">
        1.- Costo de Producción según Kardex (S/.)
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
            <thead>
                <tr style="background-color: #166534; color: #ffffff;">
                    <th style="text-align: left; padding: 10px 12px; width: 20%;">Producto</th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align: center; padding: 10px 4px; font-weight: 600;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                        </th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @if(!empty($ls_Productos))
                    @foreach ($ls_Productos as $producto)                     
                        @php  
                            $nombre = $producto['NOM_PRODUCTO']; 
                            $prod_nombre_lower = strtolower($nombre ?? '');
                        @endphp

                        <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                            <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nombre }}</td>  
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; padding: 6px 4px;">{{ isset($CostoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo']) ? number_format($CostoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo'], 2) : '0.00' }}</td>
                            @endfor          
                        </tr>
                    @endforeach
                @endif
                <tr class="row-total" style="font-weight: 700;">
                    <td style="padding: 8px 12px; background-color: #bbf7d0; color: #166534;">TOTAL KARDEX</td>  
                    @for ($i = 1; $i <= 12; $i++)
                        @php
                            $totKx = $CostoProducidoPorMes[$i] ?? 0;
                            $totCalc = $CostoCalculoProducidoPorMes[$i] ?? 0;
                            $difKxCalc = abs($totKx - $totCalc);
                            if ($i <= $max_mes) {
                                if ($difKxCalc >= 1.00) {
                                    $bgCelda = '#fca5a5';
                                    $colorCelda = '#991b1b';
                                    $tooltipVal = 'Diferencia mayor: S/. ' . number_format($difKxCalc, 4);
                                } elseif ($difKxCalc >= 0.01) {
                                    $bgCelda = '#D9DCC0';
                                    $colorCelda = '#166534';
                                    $tooltipVal = 'Diferencia por redondeo decimal: S/. ' . number_format($difKxCalc, 4);
                                } else {
                                    $bgCelda = '#bbf7d0';
                                    $colorCelda = '#166534';
                                    $tooltipVal = 'Cuadrado';
                                }
                            } else {
                                $bgCelda = '#bbf7d0';
                                $colorCelda = '#166534';
                                $tooltipVal = '';
                            }
                        @endphp
                        <td style="text-align: right; padding: 8px 4px; font-weight: bold; background-color: {{ $bgCelda }}; color: {{ $colorCelda }};" title="{{ $tooltipVal }}">
                            {{ isset($CostoProducidoPorMes[$i]) ? number_format($CostoProducidoPorMes[$i], 2) : '0.00' }}
                        </td>
                    @endfor          
                </tr>
            </tbody>
        </table>
    </div>

    <!-- 8.2 Según información extraída: If - Io + Sal + CV -->
    <div style="padding: 10px 15px; background-color: #f0fdf4; border-top: 1px solid #bbf7d0; border-bottom: 1px solid #bbf7d0; font-weight: 700; color: #166534; font-size: 12px;">
        2.- Según información extraída: If - Io + Sal + CV (S/.)
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover table-fw-widget" style="margin-bottom: 0; font-size: 11px; color: #334155; width: 100%;">
            <thead>
                <tr style="background-color: #166534; color: #ffffff;">
                    <th style="text-align: left; padding: 10px 12px; width: 20%;">Producto</th>
                    @for ($i = 1; $i <= 12; $i++)
                        <th style="text-align: center; padding: 10px 4px; font-weight: 600;">
                            {{ ucfirst((new IntlDateFormatter('es_ES', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMMM'))->format(DateTime::createFromFormat('!m', $i))) }}
                        </th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @if(!empty($ls_Productos))
                    @foreach ($ls_Productos as $producto)                     
                        @php  
                            $nom = $producto['NOM_PRODUCTO']; 
                            $prod_nombre_lower = strtolower($nom ?? '');
                        @endphp
                        <tr class="row-producto" data-producto="{{ $prod_nombre_lower }}">
                            <td style="padding: 6px 12px; font-weight: 500; background-color: #f8fafc;">{{ $nom }}</td>                            
                            @for ($i = 1; $i <= 12; $i++)                
                                <td style="text-align: right; padding: 6px 4px;"> 
                                    {{ isset($CostoCalculoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo']) ? number_format($CostoCalculoProducidoPorMesProducto[$producto['COD_PRODUCTO']][$i]['costo'], 2) : '0.00' }}
                                </td>
                            @endfor                             
                        </tr>  
                    @endforeach
                @endif
                <tr class="row-total" style="font-weight: 700;">
                    <td style="padding: 8px 12px; background-color: #bbf7d0; color: #166534;">TOTAL CÁLCULO</td>  
                    @for ($i = 1; $i <= 12; $i++)
                        @php
                            $totKx = $CostoProducidoPorMes[$i] ?? 0;
                            $totCalc = $CostoCalculoProducidoPorMes[$i] ?? 0;
                            $difKxCalc = abs($totKx - $totCalc);
                            if ($i <= $max_mes) {
                                if ($difKxCalc >= 1.00) {
                                    $bgCelda = '#fca5a5';
                                    $colorCelda = '#991b1b';
                                    $tooltipVal = 'Diferencia mayor: S/. ' . number_format($difKxCalc, 4);
                                } elseif ($difKxCalc >= 0.01) {
                                    $bgCelda = '#D9DCC0';
                                    $colorCelda = '#166534';
                                    $tooltipVal = 'Diferencia por redondeo decimal: S/. ' . number_format($difKxCalc, 4);
                                } else {
                                    $bgCelda = '#bbf7d0';
                                    $colorCelda = '#166534';
                                    $tooltipVal = 'Cuadrado';
                                }
                            } else {
                                $bgCelda = '#bbf7d0';
                                $colorCelda = '#166534';
                                $tooltipVal = '';
                            }
                        @endphp
                        <td style="text-align: right; padding: 8px 4px; font-weight: bold; background-color: {{ $bgCelda }}; color: {{ $colorCelda }};" title="{{ $tooltipVal }}">
                            {{ isset($CostoCalculoProducidoPorMes[$i]) ? number_format($CostoCalculoProducidoPorMes[$i], 2) : '0.00' }}
                        </td>
                     @endfor          
                </tr>
            </tbody>
        </table>
    </div>
</div>
