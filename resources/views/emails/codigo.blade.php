<x-mail::message>
<h5># Código de verificação de email </h5>

Foi solicitado uma recuperação de senha para esse e-mail, caso não tenha solicitado por favor melhore a segurança da sua senha.
   
E-mail: <strong> {{ $data['email'] }} </strong>
   
Código de verificação: <strong> {{ $codigo }} </strong>
    
   
    {{ config('app.name') }}
</x-mail::message>

