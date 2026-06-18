<div class="col-12 col-md-6">
    <div class="form-floating mb-3">
        <select class="form-select @error('modulo.tipo_cobranca') invalid @enderror"
            wire:model="modulo.tipo_cobranca" id="moduloTipoCobranca">
            <option value="plano">Incluso no plano</option>
            <option value="prepago">Pré-pago</option>
        </select>
        <label for="moduloTipoCobranca">Tipo de cobrança</label>
        @error('modulo.tipo_cobranca')
            <div class="text-invalid">{{ $message }}</div>
        @enderror
    </div>
</div>

@if (($modulo['tipo_cobranca'] ?? 'plano') === 'prepago')
    <div class="col-12 col-md-6">
        <div class="form-floating mb-3">
            <input type="number" min="0" step="0.01"
                wire:model="modulo.valor"
                class="form-control @error('modulo.valor') invalid @enderror"
                id="moduloCustoCreditos" placeholder="0">
            <label for="moduloCustoCreditos">Custo em créditos</label>
            @error('modulo.valor')
                <div class="text-invalid">{{ $message }}</div>
            @enderror
            <small class="text-muted">Quantidade de créditos descontada por consulta no painel</small>
        </div>
    </div>
@endif
