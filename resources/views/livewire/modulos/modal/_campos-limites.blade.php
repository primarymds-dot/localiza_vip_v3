<div class="col-12 col-md-6">
    <div class="form-floating mb-3">
        <input type="number" min="0" step="1"
            wire:model="modulo.qtd_diaria"
            class="form-control @error('modulo.qtd_diaria') invalid @enderror"
            id="moduloLimiteDiario" placeholder="0">
        <label for="moduloLimiteDiario">Limite diário</label>
        @error('modulo.qtd_diaria')
            <div class="text-invalid">{{ $message }}</div>
        @enderror
        <small class="text-muted">0 = ilimitado (por usuário, no painel)</small>
    </div>
</div>

<div class="col-12 col-md-6">
    <div class="form-floating mb-3">
        <input type="number" min="0" step="1"
            wire:model="modulo.qtd_mensal"
            class="form-control @error('modulo.qtd_mensal') invalid @enderror"
            id="moduloLimiteMensal" placeholder="0">
        <label for="moduloLimiteMensal">Limite mensal</label>
        @error('modulo.qtd_mensal')
            <div class="text-invalid">{{ $message }}</div>
        @enderror
        <small class="text-muted">0 = ilimitado (por usuário, no painel)</small>
    </div>
</div>
