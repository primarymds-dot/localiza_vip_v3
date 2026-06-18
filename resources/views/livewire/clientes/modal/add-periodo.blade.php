<div id='addSaldoModal' class="modal fade" tabindex="-9" role="dialog" aria-labelledby="myModalLabel3" aria-hidden="true"
    wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title mt-0" id="myModalLabel3">
                    {{ ($usaEstoquePlanos ?? false) && $role === 'Vendedor' ? 'Aplicar Plano do Estoque' : 'Adicionar Período' }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form wire:submit.prevent='addPeriodo'>
                <div class="modal-body ">

                    <div class="row ">

                        <div class="col-12 col-md-12">
                            @if (($usaEstoquePlanos ?? false) && $role === 'Vendedor')
                                <div class="form-floating mb-3">
                                    <select class="form-select @error('plano_id') invalid @enderror"
                                        wire:model="plano_id" aria-label="Floating label select example">
                                        <option value="">Selecione</option>
                                        @if ($planos_estoque ?? false)
                                            @foreach ($planos_estoque as $item)
                                                <option value="{{ $item->plano_id }}" wire:key='estoque-plano-{{ $item->id }}'>
                                                    {{ $item->plano?->nome }}
                                                    ({{ $item->plano?->periodo }}
                                                    {{ ($item->plano?->periodo ?? 0) > 1 ? 'dias' : 'dia' }})
                                                    — estoque: {{ $item->quantidade }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @error('plano_id')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            @else
                                <div class="form-floating mb-3">
                                    <select class="form-select @error('periodo_id') invalid @enderror"
                                        wire:model="periodo_id" aria-label="Floating label select example">
                                        <option value="">Selecione</option>
                                        @if ($periodos_diponiveis ?? false)
                                            @foreach ($periodos_diponiveis as $item)
                                                <option value="{{ $item->id }}" wire:key='pepep-{{ $item->id }}'>
                                                    Período de {{ $item->periodo }}
                                                    {{ $item->periodo > 1 ? 'dias' : 'dia' }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @error('periodo_id')
                                        <div class="text-invalid">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif
                        </div>

                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary waves-effect waves-light" type="submit" wire:target='addPeriodo'>
                        <span wire:target='addPeriodo' wire:loading.attr='disabled' wire:loading.remove>
                            {{ ($usaEstoquePlanos ?? false) && $role === 'Vendedor' ? 'Aplicar' : 'Adicionar' }}
                        </span>
                        <span wire:target='addPeriodo' wire:loading.attr='disabled' wire:loading> Processando
                            <div class="spinner-border spinner-border-sm text-secundary me-2" role="status">
                            </div>
                        </span>
                    </button>

                </div>

            </form>
        </div>
    </div>
</div>
