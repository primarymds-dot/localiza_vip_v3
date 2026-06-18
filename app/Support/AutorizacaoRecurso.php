<?php

namespace App\Support;

use App\Models\Pedido;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class AutorizacaoRecurso
{
    public static function papelAtual(): ?string
    {
        return auth()->user()?->roles->first()?->name;
    }

    public static function ehMaster(): bool
    {
        return self::papelAtual() === 'Master';
    }

    public static function ehVendedor(): bool
    {
        return self::papelAtual() === 'Vendedor';
    }

    public static function podeAcessarPedido(?Pedido $pedido): bool
    {
        if (! $pedido || ! auth()->check()) {
            return false;
        }

        if (self::ehMaster()) {
            return true;
        }

        if (self::ehVendedor()) {
            return (int) $pedido->vendedor_id === (int) auth()->id();
        }

        return false;
    }

    public static function podeAcessarCliente(?User $cliente): bool
    {
        if (! $cliente || ! auth()->check()) {
            return false;
        }

        $cliente->loadMissing('roles');

        if (! $cliente->hasRole('Cliente')) {
            return false;
        }

        if (self::ehMaster()) {
            return true;
        }

        if (self::ehVendedor()) {
            return (int) $cliente->vendedor_id === (int) auth()->id();
        }

        return false;
    }

    public static function podeAplicarPlanoEstoque(User $cliente, int $planoId): bool
    {
        if (! auth()->check()) {
            return false;
        }

        if (self::ehMaster()) {
            return self::podeAcessarCliente($cliente);
        }

        if (! self::ehVendedor()) {
            return false;
        }

        if (! self::podeAcessarCliente($cliente)) {
            return false;
        }

        return EstoquePlano::quantidade((int) auth()->id(), $planoId) > 0;
    }

    public static function podeConsultarPagamentoMp(string $identificadorPagamento): bool
    {
        if (! auth()->check()) {
            return false;
        }

        if (self::ehMaster()) {
            return true;
        }

        if (! self::ehVendedor()) {
            return false;
        }

        return Pedido::query()
            ->where('identificador_pagamento', $identificadorPagamento)
            ->where('vendedor_id', auth()->id())
            ->exists();
    }

    /**
     * @throws AuthorizationException
     */
    public static function exigirPedido(?Pedido $pedido): Pedido
    {
        if (! $pedido) {
            throw new AuthorizationException('Pedido não encontrado.');
        }

        if (! self::podeAcessarPedido($pedido)) {
            throw new AuthorizationException('Sem autorização para este pedido.');
        }

        return $pedido;
    }

    /**
     * @throws AuthorizationException
     */
    public static function exigirCliente(?User $cliente): User
    {
        if (! $cliente) {
            throw new AuthorizationException('Cliente não encontrado.');
        }

        if (! self::podeAcessarCliente($cliente)) {
            throw new AuthorizationException('Sem autorização para este cliente.');
        }

        return $cliente;
    }

    /**
     * @throws AuthorizationException
     */
    public static function exigirAplicacaoPlanoEstoque(User $cliente, int $planoId): void
    {
        if (self::ehMaster()) {
            self::exigirCliente($cliente);

            return;
        }

        if (! self::ehVendedor()) {
            throw new AuthorizationException('Perfil sem permissão para aplicar planos.');
        }

        self::exigirCliente($cliente);

        if (EstoquePlano::quantidade((int) auth()->id(), $planoId) < 1) {
            throw new AuthorizationException('Estoque insuficiente para este plano.');
        }
    }
}
