<table>
    <thead>
    <tr>
        <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">SUCURSAL</th>
        @foreach($lista_cabecera as $item)
            <th style="background: #0b81bb;border: 1px solid #000000;text-align: center; color: #ffffff">{{$item[0]}}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>

    @foreach($lista_migracion as $item1)
        <tr >
            <td style="border: 1px solid #000000;text-align: left; color: #000000">{{$item1[0]}}</td>
            @for ($i = 1; $i <= $contador; $i++)
                <td style="border: 1px solid #000000;
                text-align: right;
                background: @if($item1[$i]<=0.0000) #ff0000 @else @if($item1[$i]>0.0000 and $item1[$i]<=20.0000) #fca1a1 @else #ffffff @endif @endif;
                font-weight: @if($item1[$i]<=20.0000) bold @else normal @endif;
                color: @if($item1[$i]<=0.0000) #000000 @else @if($item1[$i]>0.0000 and $item1[$i]<=20.0000) #5b0000 @else #000000 @endif @endif;
                ">{{$item1[$i]}}</td>
            @endfor
        </tr>
    @endforeach
    </tbody>
</table>