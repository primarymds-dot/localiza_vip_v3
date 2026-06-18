@props(['campos' => []])

@foreach ($campos as $label => $valor)
    <x-consulta.campo :label="$label" :valor="$valor" />
@endforeach
