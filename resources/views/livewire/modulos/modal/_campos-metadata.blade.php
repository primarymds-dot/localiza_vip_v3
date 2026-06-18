<div class="col-12">
    <div class="form-floating mb-3">
        <input type="text"
            class="form-control @error('modulo.titulo') invalid @enderror"
            wire:model="modulo.titulo"
            id="moduloTitulo"
            placeholder="Título de exibição">
        <label for="moduloTitulo">Título de exibição</label>
        @error('modulo.titulo')
            <div class="text-invalid">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="col-12">
    <div class="form-floating mb-3">
        <textarea
            class="form-control @error('modulo.descricao') invalid @enderror"
            wire:model="modulo.descricao"
            id="moduloDescricao"
            placeholder="Descrição"
            style="height: 90px"></textarea>
        <label for="moduloDescricao">Descrição</label>
        @error('modulo.descricao')
            <div class="text-invalid">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="col-12 col-md-6">
    <div class="form-floating mb-3">
        <input type="number"
            min="0"
            class="form-control @error('modulo.ordem') invalid @enderror"
            wire:model="modulo.ordem"
            id="moduloOrdem"
            placeholder="Ordem">
        <label for="moduloOrdem">Ordem de exibição</label>
        @error('modulo.ordem')
            <div class="text-invalid">{{ $message }}</div>
        @enderror
    </div>
</div>
