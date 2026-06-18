<x-mail::message>
<h5># Recuperação de senha </h5>

   
E-mail: <strong> {{ $data['nome'] }} </strong>
   
Nova Senha: <strong> {{ $senha }} </strong>
    
Lembre-se de alterar a senha para uma de sua escolha e segura.

   
    {{ config('app.name') }}
</x-mail::message>
