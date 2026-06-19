<?php

$file = 'c:\\laragon\\www\\meta\\app\\Http\\Controllers\\ArchivoController.php';
$content = file_get_contents($file);

// 1. WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE
$pattern_compras = '/foreach \(\$periodos_rango as \$p\) \{\s*\$stmt = DB::connection\(\'sqlsrv\'\)->getPdo\(\)->prepare\(\'SET NOCOUNT ON;EXEC WEB\.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = \?,\s*@COD_EMPRESA = \?\'\);\s*\$cod_periodo = \$p->COD_PERIODO;\s*\$stmt->bindParam\(1, \$cod_periodo, PDO::PARAM_STR\);\s*\$stmt->bindParam\(2, \$empresa, PDO::PARAM_STR\);\s*\$stmt->execute\(\);\s*\$resultado_parcial = \$stmt->fetchAll\(PDO::FETCH_ASSOC\);\s*\$listaasiento = array_merge\(\$listaasiento, \$resultado_parcial\);\s*\}/';
$replace_compras = '$stmt = DB::connection(\'sqlsrv\')->getPdo()->prepare(\'SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = ?, @COD_EMPRESA = ?\');
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                foreach ($periodos_rango as $p) {
                    $cod_periodo = $p->COD_PERIODO;
                    $stmt->bindParam(1, $cod_periodo, PDO::PARAM_STR);
                    $stmt->execute();
                    $resultado_parcial = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($resultado_parcial as $row) {
                        $listaasiento[] = $row;
                    }
                }';

$content = preg_replace($pattern_compras, $replace_compras, $content);

// 2. WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE
$pattern_ventas = '/foreach \(\$periodos_rango as \$p\) \{\s*\$stmt = DB::connection\(\'sqlsrv\'\)->getPdo\(\)->prepare\(\'SET NOCOUNT ON;EXEC WEB\.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = \?,\s*@COD_EMPRESA = \?,\s*@IND_TG = \?\'\);\s*\$cod_periodo = \$p->COD_PERIODO;\s*\$stmt->bindParam\(1, \$cod_periodo, PDO::PARAM_STR\);\s*\$stmt->bindParam\(2, \$empresa, PDO::PARAM_STR\);\s*\$stmt->bindParam\(3, \$trangratuita, PDO::PARAM_STR\);\s*\$stmt->execute\(\);\s*\$resultado_parcial = \$stmt->fetchAll\(PDO::FETCH_ASSOC\);\s*\$listaasiento = array_merge\(\$listaasiento, \$resultado_parcial\);\s*\}/';
$replace_ventas = '$stmt = DB::connection(\'sqlsrv\')->getPdo()->prepare(\'SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_TG = ?\');
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $trangratuita, PDO::PARAM_STR);
                foreach ($periodos_rango as $p) {
                    $cod_periodo = $p->COD_PERIODO;
                    $stmt->bindParam(1, $cod_periodo, PDO::PARAM_STR);
                    $stmt->execute();
                    $resultado_parcial = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($resultado_parcial as $row) {
                        $listaasiento[] = $row;
                    }
                }';

$content = preg_replace($pattern_ventas, $replace_ventas, $content);

// 3. WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR
$pattern_diariomayor = '/foreach \(\$periodos_rango as \$p\) \{\s*\$stmt = DB::connection\(\'sqlsrv\'\)->getPdo\(\)->prepare\(\'SET NOCOUNT ON;EXEC WEB\.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = \?,\s*@COD_EMPRESA = \?, @IND_LIBRO = \?\'\);\s*\$cod_periodo = \$p->COD_PERIODO;\s*\$stmt->bindParam\(1, \$cod_periodo, PDO::PARAM_STR\);\s*\$stmt->bindParam\(2, \$empresa, PDO::PARAM_STR\);\s*\$stmt->bindParam\(3, \$tipo_asiento_id, PDO::PARAM_STR\);\s*\$stmt->execute\(\);\s*\$resultado_parcial = \$stmt->fetchAll\(PDO::FETCH_ASSOC\);\s*\$listaasiento = array_merge\(\$listaasiento, \$resultado_parcial\);\s*\}/';
$replace_diariomayor = '$stmt = DB::connection(\'sqlsrv\')->getPdo()->prepare(\'SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_LIBRO = ?\');
                $stmt->bindParam(2, $empresa, PDO::PARAM_STR);
                $stmt->bindParam(3, $tipo_asiento_id, PDO::PARAM_STR);
                foreach ($periodos_rango as $p) {
                    $cod_periodo = $p->COD_PERIODO;
                    $stmt->bindParam(1, $cod_periodo, PDO::PARAM_STR);
                    $stmt->execute();
                    $resultado_parcial = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($resultado_parcial as $row) {
                        $listaasiento[] = $row;
                    }
                }';

$content = preg_replace($pattern_diariomayor, $replace_diariomayor, $content);

file_put_contents($file, $content);
echo "Optimized successfully!";

?>
