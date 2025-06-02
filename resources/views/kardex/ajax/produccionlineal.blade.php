<!-- @DPZ1-->
<html>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  	<style type="text/css">
		.tabladet tr th{
			border: 1px solid;
		}	
		.tabladet tr td{
			border: 1px solid;
		}	
		.border{
			border: 1px solid;
		}
		.cplomo{
			background-color: #eeeeee;
		}
	</style>

	<table class="tabladet">
    <thead>
        <tr>
            @foreach(array_keys($lskardex[0] ?? []) as $columna)
                <th style="text-align: center;">{{ $columna }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($lskardex as $item)
            <tr>
                @foreach($item as $valor)
                    <td style="text-align: {{ is_numeric($valor) ? 'right' : 'left' }};">
                        {{ is_numeric($valor) ? number_format($valor, 2, '.', ',') : $valor }}
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
	
</html>