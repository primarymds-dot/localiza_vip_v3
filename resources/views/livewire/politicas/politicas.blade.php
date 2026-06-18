
<div>
    <div class="page-container">
        <!-- Menu -->
        <livewire:lib.menu :$active>
            <!-- Menu -->

            <div class="page-content">
                <!-- HEADER -->
                <livewire:lib.header>

                    <!-- END: HEADER -->

                    <div class="main-wrapper">

                        <form wire:submit='update'>

                            <div class="card text-center">
                                <div class="card-body ">
                                    <h4 class="card-title mb-4">Políticas</h4>

                                    <div class="mt-4" wire:ignore>
                                        <div wire:key='{{ $preparo }}' ref="{{ $preparo }}"
                                            id="pre">
                                            {!! $this->Contentpreparo !!}
                                        </div>

                                    </div>
                                </div>

                                <div class='text-right'>

                                    <button class="btn btn-primary waves-effect waves-light" type="submit"
                                        wire:target='update'>
                                        <span wire:target='update' wire:loading.attr='disabled'
                                            wire:loading.remove>Atualizar</span>
                                        <span wire:target='update' wire:loading.attr='disabled' wire:loading>
                                            Atualizando
                                            <div class="spinner-border spinner-border-sm text-secundary me-2"
                                                role="status">
                                            </div>
                                        </span>
                                    </button>
                                </div>

                            </div>

                        </form>
                        

                    </div>

                    <!-- FOOTER -->
                    @include('livewire.lib.footer')
                    <!-- END: FOOTER -->
            </div>

    </div>

    <div class="activity-sidebar-overlay"></div>
    @push('scripts')
        <script src="{{ asset('assets/ckeditor5/ckeditor.js') }}"></script>

        <script>
            ClassicEditor.create(document.querySelector('#pre'), {
                    licenseKey: '',
                })
                .then(editor => {
                    editor.model.document.on('change:data', () => {
                        var texto = editor.getData()

                        Livewire.dispatch('inputpreparo', {
                            data: {
                                texto
                            }
                        });
                    })
                })
                .catch(error => {

                });
        </script>
    @endpush

</div>



