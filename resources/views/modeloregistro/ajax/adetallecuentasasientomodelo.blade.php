@if(count($listaasientomodelodetalle) > 0)
  <div class="table-responsive">
    <table class="table table-striped table-bordered table-hover" style="margin-bottom: 0;">
      <thead>
        <tr style="background-color: #2c3e50; color: #ffffff; font-size: 11px; text-transform: uppercase;">
          <th style="width: 70px; text-align: center;">Orden</th>
          <th style="width: 140px; text-align: center;">Cuenta contable</th>
          <th>Nombre de Cuenta</th>
          <th style="width: 150px; text-align: center; background-color: #27ae60; color: #fff;">Debe</th>
          <th style="width: 150px; text-align: center; background-color: #c0392b; color: #fff;">Haber</th>
        </tr>
      </thead>
      <tbody style="font-size: 13px;">
        @foreach($listaasientomodelodetalle as $index => $item)
          <tr>
            <td style="text-align: center; font-weight: bold; vertical-align: middle;">
              {{ $item->orden }}
            </td>
            <td style="text-align: center; vertical-align: middle;">
              <span class="label label-primary" style="font-size: 12px; padding: 4px 8px; font-weight: bold;">
                {{ $item->cuentacontable ? $item->cuentacontable->nro_cuenta : 'S/N' }}
              </span>
            </td>
            <td style="vertical-align: middle; font-weight: 500; color: #34495e;">
              {{ $item->cuentacontable ? $item->cuentacontable->nombre : 'Sin nombre' }}
            </td>
            <td style="text-align: center; vertical-align: middle;">
              @if($item->partida_id == 'COP0000000000001')
                <b class="text-success" style="font-size: 13px;">
                  <i class="mdi mdi-check-circle" style="margin-right: 3px;"></i>
                  {{ $item->cuentacontable ? $item->cuentacontable->nro_cuenta : '' }}
                </b>
              @else
                <span class="text-muted" style="opacity: 0.5;">-</span>
              @endif
            </td>
            <td style="text-align: center; vertical-align: middle;">
              @if($item->partida_id == 'COP0000000000002')
                <b class="text-danger" style="font-size: 13px;">
                  <i class="mdi mdi-check-circle" style="margin-right: 3px;"></i>
                  {{ $item->cuentacontable ? $item->cuentacontable->nro_cuenta : '' }}
                </b>
              @else
                <span class="text-muted" style="opacity: 0.5;">-</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@else
  <div class="alert alert-warning" style="margin-bottom: 0; padding: 12px 15px; border-radius: 4px;">
    <i class="mdi mdi-alert-circle-outline" style="font-size: 16px; margin-right: 6px;"></i>
    Este asiento modelo no tiene cuentas contables configuradas actualmente.
  </div>
@endif
