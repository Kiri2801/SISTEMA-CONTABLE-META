<?php

namespace App\Traits;

use App\Modelos\WEBCuentaCtbleCategoria;

trait CuentaCtbleCategoriaTraits
{
    private function am_lista_cuenta_categoria($empresa_id, $categoria_superior, $categoria, $anio, $tipo)
    {
        $listacuentacategoria = array();
        $abreviatura_tipo = '';
        if($tipo == 'CTP0000000000002'){
            $abreviatura_tipo = 'SFM';
        }else {
            $abreviatura_tipo = 'CSE';
        }
        if($categoria <> ''){
            $listacuentacategoria = WEBCuentaCtbleCategoria::where('COD_EMPR', '=', $empresa_id)
                ->leftJoin('CMP.CATEGORIA AS CAT', 'CAT.COD_CATEGORIA', '=', 'WEB.CUENTA_CTBLE_CATEGORIA.COD_CATEGORIA')
                ->where('WEB.CUENTA_CTBLE_CATEGORIA.EJERCICIO', '=', $anio)
                ->where('CAT.COD_CATEGORIA', '=', $categoria)
                ->orderBy('WEB.CUENTA_CTBLE_CATEGORIA.COD_CTA_CTBLE_CAT', 'asc')
                ->select('WEB.CUENTA_CTBLE_CATEGORIA.*')
                ->get();
        } else if($categoria_superior <> ''){
            $listacuentacategoria = WEBCuentaCtbleCategoria::where('COD_EMPR', '=', $empresa_id)
                ->leftJoin('CMP.CATEGORIA AS CAT', 'CAT.COD_CATEGORIA', '=', 'WEB.CUENTA_CTBLE_CATEGORIA.COD_CATEGORIA')
                ->where('WEB.CUENTA_CTBLE_CATEGORIA.EJERCICIO', '=', $anio)
                ->where('CAT.COD_CATEGORIA_SUP', '=', $categoria_superior)
                ->orderBy('WEB.CUENTA_CTBLE_CATEGORIA.COD_CTA_CTBLE_CAT', 'asc')
                ->select('WEB.CUENTA_CTBLE_CATEGORIA.*')
                ->get();
        } else {
            $listacuentacategoria = WEBCuentaCtbleCategoria::where('COD_EMPR', '=', $empresa_id)
                ->leftJoin('CMP.CATEGORIA AS CAT', 'CAT.COD_CATEGORIA', '=', 'WEB.CUENTA_CTBLE_CATEGORIA.COD_CATEGORIA')
                ->where('WEB.CUENTA_CTBLE_CATEGORIA.EJERCICIO', '=', $anio)
                ->where('CAT.TXT_PREFIJO', '=', $abreviatura_tipo)
                ->orderBy('WEB.CUENTA_CTBLE_CATEGORIA.COD_CTA_CTBLE_CAT', 'asc')
                ->select('WEB.CUENTA_CTBLE_CATEGORIA.*')
                ->get();
        }

        return $listacuentacategoria;

    }
}