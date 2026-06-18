<!-- Modal -->
<div class="modal fade" id="termoModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
    wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered  modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title fs-5" id="exampleModalLabel">Termos de Serviço do Sistema </h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                
            </div>

            <div class="modal-body breadcrumb-theme">

                {!! $termos !!}

            </div>
            <div class="modal-footer">

            </div>

        </div>
    </div>
</div>
