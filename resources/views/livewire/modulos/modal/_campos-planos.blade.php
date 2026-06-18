@if (!empty($planosDisponiveis))
    <div class="col-12">
        <label class="form-label mb-2">Planos com acesso</label>
        <p class="text-muted small mb-2">
            Se nenhum plano for selecionado, o módulo ficará disponível para todos os usuários.
        </p>
        <div class="row g-2">
            @foreach ($planosDisponiveis as $plano)
                <div class="col-12 col-md-6">
                    <div class="form-check">
                        <input class="form-check-input"
                            type="checkbox"
                            value="{{ $plano->id }}"
                            id="plano-modulo-{{ $plano->id }}"
                            wire:model="planoIds">
                        <label class="form-check-label" for="plano-modulo-{{ $plano->id }}">
                            {{ $plano->nome }}
                        </label>
                    </div>
                </div>
            @endforeach
        </div>
        @error('planoIds')
            <div class="text-invalid">{{ $message }}</div>
        @enderror
    </div>
@endif
