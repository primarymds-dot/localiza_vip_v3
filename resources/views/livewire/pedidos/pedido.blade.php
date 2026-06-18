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

                        <section class="pricingplan-section pricing-page ">
                            <div class="section-heading">
                                <div class="container">



                                    @if ($pedido->status == 'Aguardando' && $pedido->tipo_recebimento != 'Manual')
                                        <div class="row" style="margin-top: 10px !important;">
                                            <div class="col-12  text-center">
                                                <p>
                                                <h3> Vencimento do QR CODE </h3>
                                                </p>
                                                <div wire:ignore x-data="{ countdown: {{ max(0, strtotime($pedido->vencimento) - time()) }}, showCountdown: true }" x-init="() => {
                                                    setInterval(() => {
                                                        countdown = Math.max(0, countdown - 1);
                                                        if (countdown === 0) clearInterval(interval); // Para o intervalo quando countdown atingir zero
                                                        if (countdown > 0) showCountdown = true; // Exibe o contador apenas quando countdown for maior que zero
                                                    }, 1000);
                                                }">
                                                    <h3 x-text="String(Math.floor(countdown / 60)).padStart(2, '0') + ':' + String(countdown % 60).padStart(2, '0')"
                                                        x-show="showCountdown"></h3>
                                                    <h3 x-text="'00:00'" x-show="!showCountdown"></h3>
                                                </div>
                                                <p>Aponte a câmero do celular para o qrcode ou copie o codigo
                                                    abaixo.</p>
                                            </div>
                                        </div>
                                    @endif



                                </div>
                            </div>
                            <div class="container">
                                <div class="row">
                                    <div class="col-12">
                                        <div class=" text-center">
                                            <div class="price-head">

                                                <div wire:poll>
                                                    @if ($pedido->status == 'Aprovado')
                                                        <img src="{{ asset('storage/config/pago.jpg') }}"
                                                            style="width: 250px">
                                                    @elseif($pedido->status_reembolso && $pedido->status_reembolso != 'Aprovado')
                                                        <img src="{{ asset('storage/config/em.jpg') }}"
                                                            style="width: 250px">
                                                    @elseif($pedido->status_reembolso && $pedido->status_reembolso == 'Aprovado')
                                                        <img src="{{ asset('storage/config/devolvido.jpg') }}"
                                                            style="width: 250px">
                                                    @elseif($pedido->status != 'Aprovado' && date('Y-m-d H:i:s') > $pedido->vencimento && $pedido->tipo_recebimento != 'Manual')
                                                        <img src="{{ asset('storage/config/vencido.jpg') }}"
                                                            style="width: 250px">
                                                    @elseif($pedido->tipo_recebimento == 'Manual')
                                                        <img src="{{ $pedido->qrcode }}" style="width: 250px">
                                                    @else
                                                        <img src="data:image/jpeg;base64,{{ $pedido->qrcode }}"
                                                            style="width: 250px">
                                                    @endif
                                                </div>
                                                <div class="price-level">
                                                    <h1>R$ {{ number_format($pedido->valor, 2, ',', '.') }}
                                                    </h1>
                                                </div>
                                            </div>
                                            <div class="price-body mt-5">

                                                <div>
                                                    <h3 class="inv-title-1 mb-10">Copia e Cola</h3>

                                                    <p><input type="text" value='{{ $pedido->copia_e_cola }}'
                                                            id="copia" class="form-control border-start-0"></p>

                                                    <a class="btn btn-primary btn-md mt-3 text-white"
                                                        wire:click='copiar()'>Copiar Pix</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </section>

                    </div>

                    <!-- FOOTER -->
                    @include('livewire.lib.footer')
                    <!-- END: FOOTER -->
            </div>

    </div>

    <div class="activity-sidebar-overlay"></div>

    @push('scripts')
        <script>
            function copiarJs() {
                const campoDeEntrada = document.getElementById('copia');
                campoDeEntrada.select();
                document.execCommand('copy');
            }
        </script>
    @endpush
</div>


