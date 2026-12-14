<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Crypt;
use App\Modelos\WEBModeloRegistro;
use App\Modelos\WEBAsientoModelo;
use App\Modelos\WEBAsientoModeloDetalle;
use App\Modelos\WEBCuentaContable;
use App\Modelos\WEBOpcion;
use App\Traits\GeneralesTraits;
use App\Traits\AsientoModeloTraits;
use View;
use Session;
use Hashids;

class ModeloRegistroController extends Controller
{
    use GeneralesTraits;
    use AsientoModeloTraits;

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

            $empresa_actual_id = Session::get('empresas_meta')->COD_EMPR;

            $origen = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_origen)->first();
            $tipo_doc = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_tipo_documento)->first();
            $tipo_op = DB::table('CMP.CATEGORIA')->where('COD_CATEGORIA', '=', $cod_tipo_operacion)->first();
            $flujo = DB::table('CON.FLUJO_CAJA')->where('COD_FLUJO_CAJA', '=', $cod_tipo_flujo)->first();
            $item = DB::table('CON.ITEM_MOVIMIENTO')
                ->where('COD_EMPR', '=', $empresa_actual_id)
                ->where('COD_ITEM_MOVIMIENTO', '=', $cod_item)
                ->select('TXT_NOMBRE as TXT_ITEM_MOV', 'COD_ITEM_MOVIMIENTO as COD_ITEM_MOV')
                ->first();
            $asiento_modelo = DB::table('WEB.asientomodelos')->where('id', '=', $cod_asiento_modelo)->first();

            $id_modelo_registro = $request['id_modelo_registro'];

            // 1. VALIDACIÓN DE DUPLICADOS EN LA EMPRESA ACTUAL
            $existeQuery = WEBModeloRegistro::where('COD_EMPRESA', '=', $empresa_actual_id)
                ->where('COD_ORIGEN', '=', $cod_origen)
                ->where('COD_TIPO_OPERACION', '=', $cod_tipo_operacion);

            if (!empty($cod_tipo_documento)) {
                $existeQuery->where('COD_TIPO_DOCUMENTO', '=', $cod_tipo_documento);
            } else {
                $existeQuery->where(function($q) {
                    $q->whereNull('COD_TIPO_DOCUMENTO')->orWhere('COD_TIPO_DOCUMENTO', '=', '');
                });
            }

            if (!empty($cod_item)) {
                $existeQuery->where('COD_ITEM', '=', $cod_item);
            } else {
                $existeQuery->where(function($q) {
                    $q->whereNull('COD_ITEM')->orWhere('COD_ITEM', '=', '');
                });
            }

            if (!empty($cod_asiento_modelo)) {
                $existeQuery->where('COD_ASIENTO_MODELO', '=', $cod_asiento_modelo);
            } else {
                $existeQuery->where(function($q) {
                    $q->whereNull('COD_ASIENTO_MODELO')->orWhere('COD_ASIENTO_MODELO', '=', '');
                });
            }

            if ($id_modelo_registro) {
                $existeQuery->where('ID', '<>', $id_modelo_registro);
            }

            $yaExiste = $existeQuery->first();
            if ($yaExiste) {
                return Redirect::to('/modelo-registro/'.$idopcion)->with('errorurl', 'Esta combinación de Origen, Tipo Documento, Tipo Operación, Ítem y Asiento Modelo ya se encuentra registrada en esta empresa.');
            }

            // 2. GUARDAR O MODIFICAR EN EMPRESA ACTUAL
            if ($id_modelo_registro) {
                $registro = WEBModeloRegistro::find($id_modelo_registro);
            } else {
                $idmodeloregistro = $this->funciones->getCreateIdMaestra('web.modeloregistros');
                $registro = new WEBModeloRegistro();
                $registro->ID = $idmodeloregistro;
            }
            $registro->COD_EMPRESA = $empresa_actual_id;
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
            if (!$id_modelo_registro) {
                $registro->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                $registro->COD_USUARIO_CREA_AUD = Session::get('usuario_meta')->id;
            } else {
                $registro->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                $registro->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            }
            $registro->save();

            // 3. ACTUALIZACIÓN / REGISTRO AUTOMÁTICO EN LA EMPRESA ESPEJO (COMER <-> INTER)
            $mensaje_adicional = '';
            $id_comer = 'IACHEM0000007086';
            $id_inter = 'IACHEM0000010394';

            if (in_array($empresa_actual_id, [$id_comer, $id_inter])) {
                $empresa_destino_id = ($empresa_actual_id == $id_comer) ? $id_inter : $id_comer;
                $nombre_empresa_destino = ($empresa_destino_id == $id_inter) ? 'INDUAMERICA INTERNACIONAL' : 'INDUAMERICA COMERCIAL';

                // Buscar Asiento Modelo equivalente (IS_ <-> II_)
                $cod_am_destino = '';
                $txt_am_destino = '';
                if ($asiento_modelo) {
                    $nom_actual = $asiento_modelo->nombre;
                    if ($empresa_actual_id == $id_comer && strpos($nom_actual, 'IS_') === 0) {
                        $nom_destino = 'II_' . substr($nom_actual, 3);
                    } else if ($empresa_actual_id == $id_inter && strpos($nom_actual, 'II_') === 0) {
                        $nom_destino = 'IS_' . substr($nom_actual, 3);
                    } else {
                        $nom_destino = $nom_actual;
                    }

                    $am_dest = DB::table('WEB.asientomodelos')
                        ->where('empresa_id', '=', $empresa_destino_id)
                        ->where('activo', '=', 1)
                        ->where('nombre', '=', $nom_destino)
                        ->first();

                    if ($am_dest) {
                        $cod_am_destino = $am_dest->id;
                        $txt_am_destino = $am_dest->nombre;
                    }
                }

                // Buscar Flujo de Caja equivalente por nombre
                $cod_flujo_destino = '';
                $txt_flujo_destino = '';
                if ($flujo) {
                    $flujo_dest = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', '=', $empresa_destino_id)
                        ->where('COD_ESTADO', '=', 1)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', trim($flujo->TXT_NOMBRE))
                        ->first();

                    if ($flujo_dest) {
                        $cod_flujo_destino = $flujo_dest->COD_FLUJO_CAJA;
                        $txt_flujo_destino = $flujo_dest->TXT_NOMBRE;
                    }
                }

                // Buscar Ítem de Movimiento equivalente por nombre
                $cod_item_destino = '';
                $txt_item_destino = '';
                if ($item) {
                    $item_dest = DB::table('CON.ITEM_MOVIMIENTO')
                        ->where('COD_EMPR', '=', $empresa_destino_id)
                        ->where('COD_ESTADO', '=', 1)
                        ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', trim($item->TXT_ITEM_MOV))
                        ->first();

                    if ($item_dest) {
                        $cod_item_destino = $item_dest->COD_ITEM_MOVIMIENTO;
                        $txt_item_destino = $item_dest->TXT_NOMBRE;
                    }
                }

                // Evaluar si se encontraron los equivalentes necesarios
                $faltantes = [];
                if (!empty($cod_asiento_modelo) && empty($cod_am_destino)) {
                    $faltantes[] = 'Asiento Modelo (' . ($nom_destino ?? 'No encontrado') . ')';
                }
                if (!empty($cod_tipo_flujo) && empty($cod_flujo_destino)) {
                    $faltantes[] = 'Tipo Flujo (' . ($flujo ? $flujo->TXT_NOMBRE : '') . ')';
                }
                if (!empty($cod_item) && empty($cod_item_destino)) {
                    $faltantes[] = 'Ítem (' . ($item ? $item->TXT_ITEM_MOV : '') . ')';
                }

                if (count($faltantes) > 0) {
                    $mensaje_adicional = ' [Aviso: No se pudo sincronizar automáticamente en ' . $nombre_empresa_destino . ' porque no se encontró: ' . implode(', ', $faltantes) . ']';
                } else {
                    if ($id_modelo_registro) {
                        // MODO EDICIÓN: Buscar el registro espejo correspondiente en la otra empresa
                        // Primero buscar por Ítem y Asiento Modelo destino (o Tipo Flujo)
                        $registroEspejo = WEBModeloRegistro::where('COD_EMPRESA', '=', $empresa_destino_id)
                            ->where('COD_ORIGEN', '=', $cod_origen)
                            ->where('COD_TIPO_OPERACION', '=', $cod_tipo_operacion)
                            ->where('COD_ITEM', '=', $cod_item_destino)
                            ->where('COD_ASIENTO_MODELO', '=', $cod_am_destino)
                            ->first();

                        // Si no lo encuentra con el mismo origen, buscar por ítem y asiento modelo (por si cambió origen)
                        if (!$registroEspejo && !empty($cod_item_destino) && !empty($cod_am_destino)) {
                            $registroEspejo = WEBModeloRegistro::where('COD_EMPRESA', '=', $empresa_destino_id)
                                ->where('COD_ITEM', '=', $cod_item_destino)
                                ->where('COD_ASIENTO_MODELO', '=', $cod_am_destino)
                                ->first();
                        }

                        if ($registroEspejo) {
                            $registroEspejo->COD_ORIGEN = $cod_origen;
                            $registroEspejo->TXT_ORIGEN = $origen ? $origen->NOM_CATEGORIA : '';
                            $registroEspejo->COD_TIPO_DOCUMENTO = $cod_tipo_documento;
                            $registroEspejo->TXT_TIPO_DOCUMENTO = $tipo_doc ? $tipo_doc->NOM_CATEGORIA : '';
                            $registroEspejo->COD_TIPO_OPERACION = $cod_tipo_operacion;
                            $registroEspejo->TXT_TIPO_OPERACION = $tipo_op ? $tipo_op->NOM_CATEGORIA : '';
                            $registroEspejo->COD_TIPO_FLUJO = $cod_flujo_destino;
                            $registroEspejo->TXT_TIPO_FLUJO = $txt_flujo_destino;
                            $registroEspejo->COD_ITEM = $cod_item_destino;
                            $registroEspejo->TXT_ITEM = $txt_item_destino;
                            $registroEspejo->COD_ASIENTO_MODELO = $cod_am_destino;
                            $registroEspejo->TXT_ASIENTO_MODELO = $txt_am_destino;
                            $registroEspejo->COD_ESTADO = $activo;
                            $registroEspejo->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                            $registroEspejo->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
                            $registroEspejo->save();

                            $mensaje_adicional = ' ¡Sincronizado también en ' . $nombre_empresa_destino . '!';
                        }
                    } else {
                        // MODO CREACIÓN: Validar si ya existe en la empresa destino antes de insertar
                        $existeDestinoQuery = WEBModeloRegistro::where('COD_EMPRESA', '=', $empresa_destino_id)
                            ->where('COD_ORIGEN', '=', $cod_origen)
                            ->where('COD_TIPO_OPERACION', '=', $cod_tipo_operacion);

                        if (!empty($cod_tipo_documento)) {
                            $existeDestinoQuery->where('COD_TIPO_DOCUMENTO', '=', $cod_tipo_documento);
                        } else {
                            $existeDestinoQuery->where(function($q) {
                                $q->whereNull('COD_TIPO_DOCUMENTO')->orWhere('COD_TIPO_DOCUMENTO', '=', '');
                            });
                        }

                        if (!empty($cod_item_destino)) {
                            $existeDestinoQuery->where('COD_ITEM', '=', $cod_item_destino);
                        } else {
                            $existeDestinoQuery->where(function($q) {
                                $q->whereNull('COD_ITEM')->orWhere('COD_ITEM', '=', '');
                            });
                        }

                        if (!empty($cod_am_destino)) {
                            $existeDestinoQuery->where('COD_ASIENTO_MODELO', '=', $cod_am_destino);
                        } else {
                            $existeDestinoQuery->where(function($q) {
                                $q->whereNull('COD_ASIENTO_MODELO')->orWhere('COD_ASIENTO_MODELO', '=', '');
                            });
                        }

                        $yaExisteDestino = $existeDestinoQuery->first();

                        if ($yaExisteDestino) {
                            $mensaje_adicional = ' (Nota: En ' . $nombre_empresa_destino . ' ya existía previamente este registro).';
                        } else {
                            $idmodeloregistro_dest = $this->funciones->getCreateIdMaestra('web.modeloregistros');
                            $registro_dest = new WEBModeloRegistro();
                            $registro_dest->ID = $idmodeloregistro_dest;
                            $registro_dest->COD_EMPRESA = $empresa_destino_id;
                            $registro_dest->COD_ORIGEN = $cod_origen;
                            $registro_dest->TXT_ORIGEN = $origen ? $origen->NOM_CATEGORIA : '';
                            $registro_dest->COD_TIPO_DOCUMENTO = $cod_tipo_documento;
                            $registro_dest->TXT_TIPO_DOCUMENTO = $tipo_doc ? $tipo_doc->NOM_CATEGORIA : '';
                            $registro_dest->COD_TIPO_OPERACION = $cod_tipo_operacion;
                            $registro_dest->TXT_TIPO_OPERACION = $tipo_op ? $tipo_op->NOM_CATEGORIA : '';
                            $registro_dest->COD_TIPO_FLUJO = $cod_flujo_destino;
                            $registro_dest->TXT_TIPO_FLUJO = $txt_flujo_destino;
                            $registro_dest->COD_ITEM = $cod_item_destino;
                            $registro_dest->TXT_ITEM = $txt_item_destino;
                            $registro_dest->COD_ASIENTO_MODELO = $cod_am_destino;
                            $registro_dest->TXT_ASIENTO_MODELO = $txt_am_destino;
                            $registro_dest->COD_ESTADO = $activo;
                            $registro_dest->FEC_USUARIO_CREA_AUD = $this->fechaactual;
                            $registro_dest->COD_USUARIO_CREA_AUD = Session::get('usuario_meta')->id;
                            $registro_dest->save();

                            $mensaje_adicional = ' ¡Replicado exitosamente en ' . $nombre_empresa_destino . '!';
                        }
                    }
                }
            }

            return Redirect::to('/modelo-registro/'.$idopcion)->with('bienhecho', 'Modelo Registro guardado con éxito.' . $mensaje_adicional);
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
            $nuevo_estado = $registro->COD_ESTADO == 1 ? 0 : 1;
            $registro->COD_ESTADO = $nuevo_estado;
            $registro->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
            $registro->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
            $registro->save();

            // REPLICACIÓN DE ESTADO EN LA EMPRESA ESPEJO (COMER <-> INTER)
            $empresa_actual_id = $registro->COD_EMPRESA;
            $id_comer = 'IACHEM0000007086';
            $id_inter = 'IACHEM0000010394';

            if (in_array($empresa_actual_id, [$id_comer, $id_inter])) {
                $empresa_destino_id = ($empresa_actual_id == $id_comer) ? $id_inter : $id_comer;

                // 1. Buscar asiento modelo espejo por prefijo IS_ <-> II_
                $nom_actual = $registro->TXT_ASIENTO_MODELO;
                $nom_base = (strpos($nom_actual, 'IS_') === 0 || strpos($nom_actual, 'II_') === 0) ? substr($nom_actual, 3) : $nom_actual;
                $prefijo_destino = ($empresa_destino_id == $id_inter) ? 'II_' : 'IS_';
                $nom_destino = $prefijo_destino . $nom_base;

                $am_dest = DB::table('WEB.asientomodelos')
                    ->where('empresa_id', '=', $empresa_destino_id)
                    ->where('nombre', '=', $nom_destino)
                    ->first();

                // 2. Buscar ítem espejo por nombre
                $item_dest = DB::table('CON.ITEM_MOVIMIENTO')
                    ->where('COD_EMPR', '=', $empresa_destino_id)
                    ->where(DB::raw('LTRIM(RTRIM(TXT_NOMBRE))'), '=', trim($registro->TXT_ITEM))
                    ->first();

                // 3. Buscar registro homólogo en la empresa destino
                $queryEspejo = WEBModeloRegistro::where('COD_EMPRESA', '=', $empresa_destino_id)
                    ->where('COD_ORIGEN', '=', $registro->COD_ORIGEN)
                    ->where('COD_TIPO_OPERACION', '=', $registro->COD_TIPO_OPERACION);

                if (!empty($registro->COD_TIPO_DOCUMENTO)) {
                    $queryEspejo->where('COD_TIPO_DOCUMENTO', '=', $registro->COD_TIPO_DOCUMENTO);
                } else {
                    $queryEspejo->where(function($q) {
                        $q->whereNull('COD_TIPO_DOCUMENTO')->orWhere('COD_TIPO_DOCUMENTO', '=', '');
                    });
                }

                if ($item_dest) {
                    $queryEspejo->where('COD_ITEM', '=', $item_dest->COD_ITEM_MOVIMIENTO);
                }

                if ($am_dest) {
                    $queryEspejo->where('COD_ASIENTO_MODELO', '=', $am_dest->id);
                }

                $registroEspejo = $queryEspejo->first();

                // Si no lo encuentra con coincidencia estricta, buscar por ítem y asiento modelo espejo
                if (!$registroEspejo && $item_dest && $am_dest) {
                    $registroEspejo = WEBModeloRegistro::where('COD_EMPRESA', '=', $empresa_destino_id)
                        ->where('COD_ITEM', '=', $item_dest->COD_ITEM_MOVIMIENTO)
                        ->where('COD_ASIENTO_MODELO', '=', $am_dest->id)
                        ->first();
                }

                if ($registroEspejo) {
                    $registroEspejo->COD_ESTADO = $nuevo_estado;
                    $registroEspejo->FEC_USUARIO_MODIF_AUD = $this->fechaactual;
                    $registroEspejo->COD_USUARIO_MODIF_AUD = Session::get('usuario_meta')->id;
                    $registroEspejo->save();
                }
            }
            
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

    public function actionAjaxDetalleCuentasAsientoModelo(Request $request)
    {
        $asiento_modelo_id = $request->get('asiento_modelo_id');

        $asientomodelo = WEBAsientoModelo::where('id', '=', $asiento_modelo_id)->first();

        $listaasientomodelodetalle = WEBAsientoModeloDetalle::where('asiento_modelo_id', '=', $asiento_modelo_id)
            ->where('activo', '=', 1)
            ->orderBy('orden', 'asc')
            ->with('cuentacontable')
            ->get();

        $cuentas = [];
        foreach ($listaasientomodelodetalle as $item) {
            $partida = ($item->partida_id == 'COP0000000000001') ? 'DEBE' : (($item->partida_id == 'COP0000000000002') ? 'HABER' : 'OTRO');
            $cuentas[] = [
                'orden'      => $item->orden,
                'nro_cuenta' => $item->cuentacontable ? $item->cuentacontable->nro_cuenta : '',
                'nombre'     => $item->cuentacontable ? $item->cuentacontable->nombre : '',
                'partida'    => $partida,
                'debe'       => $partida === 'DEBE' ? ($item->cuentacontable ? $item->cuentacontable->nro_cuenta : '') : '',
                'haber'      => $partida === 'HABER' ? ($item->cuentacontable ? $item->cuentacontable->nro_cuenta : '') : '',
            ];
        }

        $funcion = $this;

        $html = View::make('modeloregistro.ajax.adetallecuentasasientomodelo', [
            'asientomodelo'             => $asientomodelo,
            'listaasientomodelodetalle' => $listaasientomodelodetalle,
            'funcion'                   => $funcion,
        ])->render();

        return response()->json([
            'success'       => true,
            'asientomodelo' => $asientomodelo ? $asientomodelo->nombre : '',
            'cuentas'       => $cuentas,
            'html'          => $html
        ]);
    }

    public function actionDescargarExcelModeloRegistro($idopcion, Request $request)
    {
        $empresa_id = Session::get('empresas_meta')->COD_EMPR;
        $query = WEBModeloRegistro::where('COD_EMPRESA', '=', $empresa_id);

        $buscar = $request->get('buscar');
        if (!empty($buscar)) {
            $query->where(function($q) use ($buscar) {
                $q->where('TXT_ORIGEN', 'LIKE', '%'.$buscar.'%')
                  ->orWhere('TXT_TIPO_DOCUMENTO', 'LIKE', '%'.$buscar.'%')
                  ->orWhere('TXT_TIPO_OPERACION', 'LIKE', '%'.$buscar.'%')
                  ->orWhere('TXT_TIPO_FLUJO', 'LIKE', '%'.$buscar.'%')
                  ->orWhere('TXT_ITEM', 'LIKE', '%'.$buscar.'%')
                  ->orWhere('TXT_ASIENTO_MODELO', 'LIKE', '%'.$buscar.'%');
            });
        }
        $listamodels = $query->get();

        // Eager load cuentas configuradas para cada asiento modelo
        $asientoModeloIds = $listamodels->pluck('COD_ASIENTO_MODELO')->filter()->unique()->toArray();
        $detalles = WEBAsientoModeloDetalle::whereIn('asiento_modelo_id', $asientoModeloIds)
            ->where('activo', '=', 1)
            ->with('cuentacontable')
            ->orderBy('orden', 'asc')
            ->get()
            ->groupBy('asiento_modelo_id');

        foreach ($listamodels as $item) {
            if (isset($detalles[$item->COD_ASIENTO_MODELO])) {
                $partes = [];
                foreach ($detalles[$item->COD_ASIENTO_MODELO] as $det) {
                    $nro = $det->cuentacontable ? $det->cuentacontable->nro_cuenta : '';
                    $tipo = ($det->partida_id == 'COP0000000000001') ? 'D' : (($det->partida_id == 'COP0000000000002') ? 'H' : '');
                    if ($nro) {
                        $partes[] = $nro . ($tipo ? ' ('.$tipo.')' : '');
                    }
                }
                $item->cuentas_resumen = implode(' | ', $partes);
            } else {
                $item->cuentas_resumen = '-';
            }
        }

        $titulo = 'Reporte_Modelo_Registro_' . date('Ymd_His');

        \Maatwebsite\Excel\Facades\Excel::create($titulo, function ($excel) use ($listamodels) {
            $excel->sheet('Modelos de Registro', function ($sheet) use ($listamodels) {
                $sheet->loadView('modeloregistro/excel/emodeloregistro', [
                    'listamodels' => $listamodels
                ]);
            });
        })->export('xlsx');
    }

    // =========================================================================
    // PLANILLA Y PROVISION (CON.DOCUMENTOS_FLUJO)
    // =========================================================================

    public function actionAjaxCombosPlanillaProvision(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $flujos = DB::table('CON.FLUJO_CAJA')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_ESTADO', 1)
            ->where('IND_ACTIVO', 1)
            ->select('COD_FLUJO_CAJA', 'TXT_NOMBRE')
            ->orderBy('TXT_NOMBRE')
            ->get();

        $productos = DB::table('ALM.PRODUCTO')
            ->where('IND_MATERIAL_SERVICIO', 'S')
            ->where('COD_ESTADO', 1)
            ->select('COD_PRODUCTO', 'NOM_PRODUCTO')
            ->orderBy('NOM_PRODUCTO')
            ->get();

        $tipos_documento = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', 'TIPO_DOCUMENTO')
            ->where('COD_ESTADO', 1)
            ->select('COD_CATEGORIA', 'NOM_CATEGORIA')
            ->orderBy('NOM_CATEGORIA')
            ->get();

        return response()->json([
            'flujos'          => $flujos,
            'productos'       => $productos,
            'tipos_documento' => $tipos_documento,
        ]);
    }

    public function actionAjaxItemsPorFlujoPlanilla(Request $request)
    {
        $cod_empr  = Session::get('empresas_meta')->COD_EMPR;
        $cod_flujo = $request->input('cod_flujo', '');

        $query = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
            ->where('COD_EMPR', $cod_empr)
            ->where('COD_ESTADO', 1);

        if ($cod_flujo !== '') {
            $query->where('COD_FLUJO_CAJA', $cod_flujo);
        }

        $items = $query->select('COD_FLUJO_CAJA_ITEM_MOV', 'TXT_ITEM_MOV')
            ->orderBy('TXT_ITEM_MOV')
            ->get();

        return response()->json(['items' => $items]);
    }

    public function actionAjaxListarDocumentosFlujo(Request $request)
    {
        $cod_empr = Session::get('empresas_meta')->COD_EMPR;

        $lista = DB::table('CON.DOCUMENTOS_FLUJO')
            ->where('COD_EMPRESA', $cod_empr)
            ->where('estado', 1)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json(['data' => $lista]);
    }

    public function actionAjaxGuardarDocumentoFlujo(Request $request)
    {
        $cod_empr_orig = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::has('usuario_meta')
            ? (Session::get('usuario_meta')->name ?? Session::get('usuario_meta')->id ?? 'SISTEMA')
            : 'SISTEMA';

        $cod_flujo          = trim($request->input('cod_flujo', ''));
        $txt_flujo          = trim($request->input('txt_flujo', ''));
        $cod_item           = trim($request->input('cod_item', ''));
        $txt_item           = trim($request->input('txt_item', ''));
        $cod_producto       = trim($request->input('cod_producto', ''));
        $txt_producto       = trim($request->input('txt_producto', ''));
        $cod_tipo_documento = trim($request->input('cod_tipo_documento', ''));
        $txt_tipo_documento = trim($request->input('txt_tipo_documento', ''));

        if ($cod_flujo === '' || $cod_item === '' || $cod_producto === '' || $cod_tipo_documento === '') {
            return response()->json(['success' => false, 'message' => 'Todos los campos son obligatorios.'], 422);
        }

        $empresas = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', 1)
            ->where('IND_SISTEMA', 1)
            ->pluck('COD_EMPR')
            ->toArray();

        if (!in_array($cod_empr_orig, $empresas)) {
            $empresas[] = $cod_empr_orig;
        }

        $ahora = date('Y-m-d\TH:i:s');

        try {
            foreach ($empresas as $emp) {
                $flujo_emp = $cod_flujo;
                $item_emp  = $cod_item;

                if ($emp !== $cod_empr_orig) {
                    $f_dest = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', $emp)
                        ->where('TXT_NOMBRE', $txt_flujo)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_FLUJO_CAJA');
                    if (!$f_dest) {
                        continue;
                    }
                    $flujo_emp = $f_dest;

                    $i_dest = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
                        ->where('COD_EMPR', $emp)
                        ->where('COD_FLUJO_CAJA', $flujo_emp)
                        ->where('TXT_ITEM_MOV', $txt_item)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_FLUJO_CAJA_ITEM_MOV');
                    if (!$i_dest) {
                        continue;
                    }
                    $item_emp = $i_dest;
                }

                $existe = DB::table('CON.DOCUMENTOS_FLUJO')
                    ->where('COD_EMPRESA', $emp)
                    ->where('cod_flujo', $flujo_emp)
                    ->where('cod_item', $item_emp)
                    ->where('cod_producto', $cod_producto)
                    ->where('COD_TIPO_DOCUMENTO', $cod_tipo_documento)
                    ->where('estado', 1)
                    ->exists();

                if (!$existe) {
                    DB::table('CON.DOCUMENTOS_FLUJO')->insert([
                        'cod_flujo'            => $flujo_emp,
                        'txt_flujo'            => $txt_flujo,
                        'cod_item'             => $item_emp,
                        'txt_item'             => $txt_item,
                        'cod_producto'         => $cod_producto,
                        'txt_producto'         => $txt_producto,
                        'cod_usuario_crea_aud' => $usuario,
                        'fec_usuario_crea_aud' => $ahora,
                        'estado'               => 1,
                        'COD_TIPO_DOCUMENTO'   => $cod_tipo_documento,
                        'TXT_TIPO_DOCUMENTO'   => $txt_tipo_documento,
                        'COD_EMPRESA'          => $emp,
                    ]);
                }
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAjaxEditarDocumentoFlujo(Request $request)
    {
        $cod_empr_orig = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::has('usuario_meta')
            ? (Session::get('usuario_meta')->name ?? Session::get('usuario_meta')->id ?? 'SISTEMA')
            : 'SISTEMA';

        $id                      = $request->input('id');
        $cod_flujo               = trim($request->input('cod_flujo', ''));
        $txt_flujo               = trim($request->input('txt_flujo', ''));
        $cod_item                = trim($request->input('cod_item', ''));
        $txt_item                = trim($request->input('txt_item', ''));
        $cod_producto            = trim($request->input('cod_producto', ''));
        $txt_producto            = trim($request->input('txt_producto', ''));
        $cod_tipo_documento      = trim($request->input('cod_tipo_documento', ''));
        $txt_tipo_documento      = trim($request->input('txt_tipo_documento', ''));

        $orig_txt_flujo          = trim($request->input('orig_txt_flujo', ''));
        $orig_txt_item           = trim($request->input('orig_txt_item', ''));
        $orig_cod_producto       = trim($request->input('orig_cod_producto', ''));
        $orig_cod_tipo_documento = trim($request->input('orig_cod_tipo_documento', ''));

        if ($cod_flujo === '' || $cod_item === '' || $cod_producto === '' || $cod_tipo_documento === '') {
            return response()->json(['success' => false, 'message' => 'Todos los campos son obligatorios.'], 422);
        }

        $empresas = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', 1)
            ->where('IND_SISTEMA', 1)
            ->pluck('COD_EMPR')
            ->toArray();

        if (!in_array($cod_empr_orig, $empresas)) {
            $empresas[] = $cod_empr_orig;
        }

        $ahora = date('Y-m-d\TH:i:s');

        try {
            foreach ($empresas as $emp) {
                $flujo_emp = $cod_flujo;
                $item_emp  = $cod_item;

                if ($emp !== $cod_empr_orig) {
                    $f_dest = DB::table('CON.FLUJO_CAJA')
                        ->where('COD_EMPR', $emp)
                        ->where('TXT_NOMBRE', $txt_flujo)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_FLUJO_CAJA');
                    if (!$f_dest) {
                        continue;
                    }
                    $flujo_emp = $f_dest;

                    $i_dest = DB::table('CON.FLUJO_CAJA_ITEM_MOV')
                        ->where('COD_EMPR', $emp)
                        ->where('COD_FLUJO_CAJA', $flujo_emp)
                        ->where('TXT_ITEM_MOV', $txt_item)
                        ->where('COD_ESTADO', 1)
                        ->value('COD_FLUJO_CAJA_ITEM_MOV');
                    if (!$i_dest) {
                        continue;
                    }
                    $item_emp = $i_dest;
                }

                $query = DB::table('CON.DOCUMENTOS_FLUJO')
                    ->where('COD_EMPRESA', $emp)
                    ->where('estado', 1);

                if ($emp === $cod_empr_orig && $id) {
                    $query->where('id', $id);
                } else {
                    $query->where('txt_flujo', $orig_txt_flujo)
                        ->where('txt_item', $orig_txt_item)
                        ->where('cod_producto', $orig_cod_producto)
                        ->where('COD_TIPO_DOCUMENTO', $orig_cod_tipo_documento);
                }

                $query->update([
                    'cod_flujo'           => $flujo_emp,
                    'txt_flujo'           => $txt_flujo,
                    'cod_item'            => $item_emp,
                    'txt_item'            => $txt_item,
                    'cod_producto'        => $cod_producto,
                    'txt_producto'        => $txt_producto,
                    'COD_TIPO_DOCUMENTO'  => $cod_tipo_documento,
                    'TXT_TIPO_DOCUMENTO'  => $txt_tipo_documento,
                    'cod_usuario_modif_aud' => $usuario,
                    'fec_usuario_modif_aud' => $ahora,
                ]);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAjaxEliminarDocumentoFlujo(Request $request)
    {
        $cod_empr_orig = Session::get('empresas_meta')->COD_EMPR;
        $usuario = Session::has('usuario_meta')
            ? (Session::get('usuario_meta')->name ?? Session::get('usuario_meta')->id ?? 'SISTEMA')
            : 'SISTEMA';

        $id                 = $request->input('id');
        $txt_flujo          = $request->input('txt_flujo', '');
        $txt_item           = $request->input('txt_item', '');
        $cod_producto       = $request->input('cod_producto', '');
        $cod_tipo_documento = $request->input('cod_tipo_documento', '');

        $empresas = DB::table('STD.EMPRESA')
            ->where('COD_ESTADO', 1)
            ->where('IND_SISTEMA', 1)
            ->pluck('COD_EMPR')
            ->toArray();

        $ahora = date('Y-m-d\TH:i:s');

        try {
            DB::table('CON.DOCUMENTOS_FLUJO')
                ->where('id', $id)
                ->update([
                    'estado'                => 0,
                    'cod_usuario_modif_aud' => $usuario,
                    'fec_usuario_modif_aud' => $ahora,
                ]);

            foreach ($empresas as $emp) {
                if ($emp === $cod_empr_orig) continue;
                DB::table('CON.DOCUMENTOS_FLUJO')
                    ->where('COD_EMPRESA', $emp)
                    ->where('txt_flujo', $txt_flujo)
                    ->where('txt_item', $txt_item)
                    ->where('cod_producto', $cod_producto)
                    ->where('COD_TIPO_DOCUMENTO', $cod_tipo_documento)
                    ->where('estado', 1)
                    ->update([
                        'estado'                => 0,
                        'cod_usuario_modif_aud' => $usuario,
                        'fec_usuario_modif_aud' => $ahora,
                    ]);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
