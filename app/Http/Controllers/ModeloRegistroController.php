<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBModeloRegistro;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBOpcion;
use App\Traits\GeneralesTraits;
use View;
use Session;
use Hashids;

class ModeloRegistroController extends Controller
{
    use GeneralesTraits;

    public function actionListarModeloRegistro($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Ver');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        View::share('titulo','Modelo Registro');

        $listamodels = WEBModeloRegistro::where('COD_EMPRESA', '=', Session::get('empresas_meta')->COD_EMPR)->get();

        $opcion_asiento_modelo = DB::table('WEB.opciones')->where('pagina', '=', 'gestion-asiento-modelo')->first();
        $idopcion_asiento_modelo = $opcion_asiento_modelo ? Hashids::encode(substr($opcion_asiento_modelo->id, -8)) : '';

        $combo_origen = $this->gn_generacion_combo_categoria('OPERACION_ORIGEN', 'Seleccione Origen', '');
        $first_origen = array_slice($combo_origen, 0, 1, true); $rest_origen = array_slice($combo_origen, 1, null, true); asort($rest_origen); $combo_origen = $first_origen + $rest_origen;

        $combo_tipo_documento = $this->gn_generacion_combo_categoria('TIPO_DOCUMENTO', 'Seleccione Tipo Documento', '');
        $first_td = array_slice($combo_tipo_documento, 0, 1, true); $rest_td = array_slice($combo_tipo_documento, 1, null, true); asort($rest_td); $combo_tipo_documento = $first_td + $rest_td;

        $combo_tipo_operacion = $this->gn_generacion_combo_categoria('TIPO_FLUJO', 'Seleccione Tipo Operación', '');
        $first_to = array_slice($combo_tipo_operacion, 0, 1, true); $rest_to = array_slice($combo_tipo_operacion, 1, null, true); asort($rest_to); $combo_tipo_operacion = $first_to + $rest_to;
        
        $combo_tipo_flujo = array('' => 'Seleccione Tipo Flujo');
        $combo_item = array('' => 'Seleccione Ítem');

        $combo_asiento_modelo = DB::table('WEB.asientomodelos')
            ->where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
            ->where('activo', '=', 1)
            ->orderBy('nombre', 'asc')
            ->pluck('nombre', 'id')
            ->toArray();
        $combo_asiento_modelo = array('' => 'Seleccione Asiento Modelo') + $combo_asiento_modelo;

        $funcion = $this;
        
        $estado_recuperado = null;
        if (\Session::has('estado_modelo_registro')) {
            $estado_recuperado = \Session::get('estado_modelo_registro');
            \Session::forget('estado_modelo_registro');
        }

        return View::make('modeloregistro/lista',
                         [
                            'estado_recuperado'       => $estado_recuperado,
                            'listamodels'             => $listamodels,
                            'idopcion'                 => $idopcion,
                            'idopcion_asiento_modelo'  => $idopcion_asiento_modelo,
                            'combo_origen'             => $combo_origen,
                            'combo_tipo_documento'     => $combo_tipo_documento,
                            'combo_tipo_operacion'     => $combo_tipo_operacion,
                            'combo_tipo_flujo'         => $combo_tipo_flujo,
                            'combo_item'               => $combo_item,
                            'combo_asiento_modelo'     => $combo_asiento_modelo,
                            'funcion'                  => $funcion,
                         ]);
    }

    public function actionAgregarModeloRegistro($idopcion, Request $request)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Anadir');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        View::share('titulo','Agregar Modelo Registro');

        if($_POST)
        {
            $cod_origen = $request['cod_origen'];
            $cod_tipo_documento = $request['cod_tipo_documento'];
            $cod_tipo_operacion = $request['cod_tipo_operacion'];
            $cod_tipo_flujo = $request['cod_tipo_flujo'];
            $cod_item = $request['cod_item'];
            $cod_asiento_modelo = $request['cod_asiento_modelo'];
            $activo = $request['activo'];

            $origen = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_origen)->first();
            $tipo_doc = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_tipo_documento)->first();
            $tipo_op = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_tipo_operacion)->first();
            $flujo = DB::table('CON.FLUJO_CAJA')->where('COD_FLUJO_CAJA', '=', $cod_tipo_flujo)->first();
            $item = DB::table('CON.ITEM_MOVIMIENTO')
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('COD_ITEM_MOVIMIENTO', '=', $cod_item)
                ->select('TXT_NOMBRE as TXT_ITEM_MOV', 'COD_ITEM_MOVIMIENTO as COD_ITEM_MOV')
                ->first();
            $asiento_modelo = DB::table('WEB.asientomodelos')->where('id', '=', $cod_asiento_modelo)->first();

            $id_modelo_registro = $request['id_modelo_registro'];

            if ($id_modelo_registro) {
                $registro = WEBModeloRegistro::find($id_modelo_registro);
            } else {
                $idmodeloregistro = $this->funciones->getCreateIdMaestra('web.modeloregistros');
                $registro = new WEBModeloRegistro();
                $registro->ID = $idmodeloregistro;
            }
            $registro->COD_EMPRESA = Session::get('empresas_meta')->COD_EMPR;
            $registro->COD_ORIGEN = $cod_origen;
            $registro->TXT_ORIGEN = $origen ? $origen->NOM_CATEGORIA : '';
            $registro->COD_TIPO_DOCUMENTO = $cod_tipo_documento;
            $registro->TXT_TIPO_DOCUMENTO = $tipo_doc ? $tipo_doc->NOM_CATEGORIA : '';
            $registro->COD_TIPO_OPERACION = $cod_tipo_operacion;
            $registro->TXT_TIPO_OPERACION = $tipo_op ? $tipo_op->NOM_CATEGORIA : '';
            $registro->COD_TIPO_FLUJO = $cod_tipo_flujo;
            $registro->TXT_TIPO_FLUJO = $flujo ? $flujo->TXT_NOMBRE : '';
            $registro->COD_ITEM = $cod_item;
            $registro->TXT_ITEM = $item ? $item->TXT_ITEM_MOV : '';
            $registro->COD_ASIENTO_MODELO = $cod_asiento_modelo;
            $registro->TXT_ASIENTO_MODELO = $asiento_modelo ? $asiento_modelo->nombre : '';
            $registro->COD_ESTADO = $activo;
            $registro->FEC_USUARIO_CREA_AUD = $this->fechaactual;
            $registro->COD_USUARIO_CREA_AUD = Session::get('usuario_meta')->id;
            $registro->save();

            return Redirect::to('/modelo-registro/'.$idopcion)->with('bienhecho', 'Modelo Registro creado con éxito');
        }
        else
        {
            $combo_origen = $this->gn_generacion_combo_categoria('OPERACION_ORIGEN', 'Seleccione Origen', '');
            $combo_tipo_documento = $this->gn_generacion_combo_categoria('TIPO_DOCUMENTO', 'Seleccione Tipo Documento', '');
            $combo_tipo_operacion = $this->gn_generacion_combo_categoria('TIPO_FLUJO', 'Seleccione Tipo Operación', '');
            
            $combo_tipo_flujo = array('' => 'Seleccione Tipo Flujo');
            $combo_item = array('' => 'Seleccione Ítem');

            $combo_asiento_modelo = DB::table('WEB.asientomodelos')
                ->where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('activo', '=', 1)
                ->pluck('nombre', 'id')
                ->toArray();
            $combo_asiento_modelo = array('' => 'Seleccione Asiento Modelo') + $combo_asiento_modelo;

            $opcion_asiento_modelo = DB::table('WEB.opciones')->where('pagina', '=', 'gestion-asiento-modelo')->first();
            $idopcion_asiento_modelo = $opcion_asiento_modelo ? Hashids::encode(substr($opcion_asiento_modelo->id, -8)) : '';

            return View::make('modeloregistro/agregar',
                             [
                                'idopcion'                 => $idopcion,
                                'idopcion_asiento_modelo'  => $idopcion_asiento_modelo,
                                'combo_origen'             => $combo_origen,
                                'combo_tipo_documento'     => $combo_tipo_documento,
                                'combo_tipo_operacion'     => $combo_tipo_operacion,
                                'combo_tipo_flujo'         => $combo_tipo_flujo,
                                'combo_item'             => $combo_item,
                                'combo_asiento_modelo'     => $combo_asiento_modelo,
                             ]);
        }
    }

    public function actionModificarModeloRegistro($idopcion, $idmodeloregistro, Request $request)
    {
        /******************* validar url **********************/
        $validarurl = $this->funciones->getUrl($idopcion,'Modificar');
        if($validarurl <> 'true'){return $validarurl;}
        /******************************************************/
        $idmodeloregistro_dec = $this->funciones->decodificarmaestra($idmodeloregistro);
        View::share('titulo','Modificar Modelo Registro');

        $registro = WEBModeloRegistro::find($idmodeloregistro_dec);

        if($_POST)
        {
            $cod_origen = $request['cod_origen'];
            $cod_tipo_documento = $request['cod_tipo_documento'];
            $cod_tipo_operacion = $request['cod_tipo_operacion'];
            $cod_tipo_flujo = $request['cod_tipo_flujo'];
            $cod_item = $request['cod_item'];
            $cod_asiento_modelo = $request['cod_asiento_modelo'];
            $activo = $request['activo'];

            $origen = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_origen)->first();
            $tipo_doc = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_tipo_documento)->first();
            $tipo_op = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_tipo_operacion)->first();
            $flujo = DB::table('CON.FLUJO_CAJA')->where('COD_FLUJO_CAJA', '=', $cod_tipo_flujo)->first();
            $item = DB::table('CON.ITEM_MOVIMIENTO')
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('COD_ITEM_MOVIMIENTO', '=', $cod_item)
                ->select('TXT_NOMBRE as TXT_ITEM_MOV', 'COD_ITEM_MOVIMIENTO as COD_ITEM_MOV')
                ->first();
            $asiento_modelo = DB::table('WEB.asientomodelos')->where('id', '=', $cod_asiento_modelo)->first();

            $registro->COD_ORIGEN = $cod_origen;
            $registro->TXT_ORIGEN = $origen ? $origen->NOM_CATEGORIA : '';
            $registro->COD_TIPO_DOCUMENTO = $cod_tipo_documento;
            $registro->TXT_TIPO_DOCUMENTO = $tipo_doc ? $tipo_doc->NOM_CATEGORIA : '';
            $registro->COD_TIPO_OPERACION = $cod_tipo_operacion;
            $registro->TXT_TIPO_OPERACION = $tipo_op ? $tipo_op->NOM_CATEGORIA : '';
            $registro->COD_TIPO_FLUJO = $cod_tipo_flujo;
            $registro->TXT_TIPO_FLUJO = $flujo ? $flujo->TXT_NOMBRE : '';
            $registro->COD_ITEM = $cod_item;
            $registro->TXT_ITEM = $item ? $item->TXT_ITEM_MOV : '';
            $registro->COD_ASIENTO_MODELO = $cod_asiento_modelo;
            $registro->TXT_ASIENTO_MODELO = $asiento_modelo ? $asiento_modelo->nombre : '';
            $registro->COD_ESTADO = $activo;
            $registro->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $registro->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $registro->save();

            return Redirect::to('/modelo-registro/'.$idopcion)->with('bienhecho', 'Modelo Registro modificado con éxito');
        }
        else
        {
            $combo_origen = $this->gn_generacion_combo_categoria('OPERACION_ORIGEN', 'Seleccione Origen', '');
            $first_origen = array_slice($combo_origen, 0, 1, true); $rest_origen = array_slice($combo_origen, 1, null, true); asort($rest_origen); $combo_origen = $first_origen + $rest_origen;

            $combo_tipo_documento = $this->gn_generacion_combo_categoria('TIPO_DOCUMENTO', 'Seleccione Tipo Documento', '');
            $first_td = array_slice($combo_tipo_documento, 0, 1, true); $rest_td = array_slice($combo_tipo_documento, 1, null, true); asort($rest_td); $combo_tipo_documento = $first_td + $rest_td;

            $combo_tipo_operacion = $this->gn_generacion_combo_categoria('TIPO_FLUJO', 'Seleccione Tipo Operación', '');
            $first_to = array_slice($combo_tipo_operacion, 0, 1, true); $rest_to = array_slice($combo_tipo_operacion, 1, null, true); asort($rest_to); $combo_tipo_operacion = $first_to + $rest_to;
            
            $flujos = DB::table('CON.FLUJO_CAJA')
                ->where('COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('COD_ESTADO', '=', 1)
                ->where('IND_ACTIVO', '=', 1)
                ->select('COD_FLUJO_CAJA', 'TXT_NOMBRE', 'IND_INGRESO_EGRESO')
                ->distinct()
                ->orderBy('TXT_NOMBRE', 'asc')
                ->get();
            $combo_tipo_flujo = array('' => 'Seleccione Tipo Flujo');
            foreach($flujos as $fl) {
                $ini = $fl->IND_INGRESO_EGRESO == '1' ? '(I)' : ($fl->IND_INGRESO_EGRESO == '-1' ? '(E)' : '('.$fl->IND_INGRESO_EGRESO.')');
                $combo_tipo_flujo[$fl->COD_FLUJO_CAJA] = $fl->TXT_NOMBRE . ' ' . $ini;
            }

            $combo_item = DB::table('CON.FLUJO_CAJA_ITEM_MOV as FI')
                ->join('CON.ITEM_MOVIMIENTO as I', 'FI.COD_ITEM_MOV', '=', 'I.COD_ITEM_MOVIMIENTO')
                ->where('FI.COD_EMPR', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('FI.COD_FLUJO_CAJA', '=', $registro->COD_TIPO_FLUJO)
                ->where('FI.COD_ESTADO', '=', 1)
                ->where('I.COD_ESTADO', '=', 1)
                ->orderBy('I.TXT_NOMBRE', 'asc')
                ->pluck('I.TXT_NOMBRE', 'I.COD_ITEM_MOVIMIENTO')
                ->toArray();
            $combo_item = array('' => 'Seleccione Ítem') + $combo_item;

            $combo_asiento_modelo = DB::table('WEB.asientomodelos')
                ->where('empresa_id', '=', Session::get('empresas_meta')->COD_EMPR)
                ->where('activo', '=', 1)
                ->orderBy('nombre', 'asc')
                ->pluck('nombre', 'id')
                ->toArray();
            $combo_asiento_modelo = array('' => 'Seleccione Asiento Modelo') + $combo_asiento_modelo;

            $opcion_asiento_modelo = DB::table('WEB.opciones')->where('pagina', '=', 'gestion-asiento-modelo')->first();
            $idopcion_asiento_modelo = $opcion_asiento_modelo ? Hashids::encode(substr($opcion_asiento_modelo->id, -8)) : '';

            return View::make('modeloregistro/modificar',
                             [
                                'registro'                 => $registro,
                                'idmodeloregistro'         => $idmodeloregistro,
                                'idopcion'                 => $idopcion,
                                'idopcion_asiento_modelo'  => $idopcion_asiento_modelo,
                                'combo_origen'             => $combo_origen,
                                'combo_tipo_documento'     => $combo_tipo_documento,
                                'combo_tipo_operacion'     => $combo_tipo_operacion,
                                'combo_tipo_flujo'         => $combo_tipo_flujo,
                                'combo_item'               => $combo_item,
                                'combo_asiento_modelo'     => $combo_asiento_modelo,
                             ]);
        }
    }



    public function actionAjaxFiltroFlujo(Request $request)
    {
        try {
            $cod_tipo_operacion = $request['cod_tipo_operacion'];
            
            $empresa = Session::get('empresas_meta');
            if (!$empresa) {
                return response()->json(['error' => 'Sesión expirada. Por favor recarga la página.']);
            }
            $cod_empr = $empresa->COD_EMPR;

            $flujos = DB::table('CON.FLUJO_CAJA')
                ->where('COD_EMPR', '=', $cod_empr)
                ->where('COD_ESTADO', '=', 1)
                ->where('IND_ACTIVO', '=', 1)
                ->when($cod_tipo_operacion, function($query) use ($cod_tipo_operacion) {
                    return $query->where('COD_TIPO_FLUJO', '=', $cod_tipo_operacion);
                })
                ->select('COD_FLUJO_CAJA', 'TXT_NOMBRE', 'IND_INGRESO_EGRESO')
                ->distinct()
                ->orderBy('TXT_NOMBRE', 'asc')
                ->get();

            $flujos_formateados = [];
            foreach($flujos as $fl) {
                $ini = $fl->IND_INGRESO_EGRESO == '1' ? '(I)' : ($fl->IND_INGRESO_EGRESO == '-1' ? '(E)' : '('.$fl->IND_INGRESO_EGRESO.')');
                $flujos_formateados[] = [
                    'COD_FLUJO_CAJA' => $fl->COD_FLUJO_CAJA,
                    'TXT_NOMBRE_COMPLETO' => $fl->TXT_NOMBRE . ' ' . $ini
                ];
            }

            return response()->json([
                'debug'         => ['cod_empr' => $cod_empr, 'cod_tipo_operacion' => $cod_tipo_operacion],
                'flujos'        => $flujos_formateados,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ], 500);
        }
    }

    public function actionAjaxFiltroItem(Request $request)
    {
        try {
            $cod_tipo_flujo = $request['cod_tipo_flujo'];
            
            $empresa = Session::get('empresas_meta');
            if (!$empresa) {
                return response()->json(['error' => 'Sesión expirada. Por favor recarga la página.']);
            }
            $cod_empr = $empresa->COD_EMPR;

            $items = DB::table('CON.FLUJO_CAJA_ITEM_MOV as FI')
                ->join('CON.ITEM_MOVIMIENTO as I', 'FI.COD_ITEM_MOV', '=', 'I.COD_ITEM_MOVIMIENTO')
                ->where('FI.COD_EMPR', '=', $cod_empr)
                ->where('FI.COD_FLUJO_CAJA', '=', $cod_tipo_flujo)
                ->where('FI.COD_ESTADO', '=', 1)
                ->where('I.COD_ESTADO', '=', 1)
                ->select('I.COD_ITEM_MOVIMIENTO as COD_ITEM_MOV', 'I.TXT_NOMBRE as TXT_ITEM_MOV')
                ->distinct()
                ->orderBy('I.TXT_NOMBRE', 'asc')
                ->get();

            return response()->json([
                'debug'         => ['cod_empr' => $cod_empr, 'cod_tipo_flujo' => $cod_tipo_flujo],
                'items'         => $items,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ], 500);
        }
    }

    public function actionAjaxEstadoModeloRegistro(Request $request)
    {
        $id_modelo_registro = $request['id_modelo_registro'];
        $registro = WEBModeloRegistro::find($id_modelo_registro);
        
        if($registro) {
            $registro->COD_ESTADO = $registro->COD_ESTADO == 1 ? 0 : 1;
            $registro->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $registro->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $registro->save();
            
            return response()->json([
                'success' => true,
                'nuevo_estado' => $registro->COD_ESTADO,
                'clase_fila' => $this->gn_background_fila_activo($registro->COD_ESTADO)
            ]);
        }
        
        return response()->json(['success' => false]);
    }
    public function actionEliminarModeloRegistro(Request $request)
    {
        $id_modelo_registro = $request['id_modelo_registro'];
        $registro = WEBModeloRegistro::find($id_modelo_registro);
        
        if($registro) {
            $registro->delete();
            return response()->json(['success' => true]);
        }
        
        return response()->json(['success' => false, 'error' => 'Registro no encontrado']);
    }

    public function actionGuardarEstadoModeloRegistro(Request $request)
    {
        $datos = [
            'id_modelo_registro' => $request['id_modelo_registro'],
            'cod_origen'         => $request['cod_origen'],
            'cod_tipo_documento' => $request['cod_tipo_documento'],
            'cod_tipo_operacion' => $request['cod_tipo_operacion'],
            'cod_tipo_flujo'     => $request['cod_tipo_flujo'],
            'cod_item'           => $request['cod_item'],
            'activo'             => $request['activo'],
            'idopcion_origen'    => $request['idopcion_origen'] // to know where to redirect back
        ];
        \Session::put('estado_modelo_registro', $datos);
        
        return response()->json(['success' => true]);
    }
}
