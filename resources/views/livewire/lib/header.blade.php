<div>
    @section('style')
        <title>{{ $config->nome }}</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="{{ $config->nome }}">
        <meta name="keywords" content="{{ $config->nome }}">
        <meta name="generator" content="{{ $config->nome }}">
    @endsection


    <div class="page-header">
        <nav class="navbar navbar-expand-lg d-flex justify-content-between">
            <div class="header-title flex-fill">
                <a href="#" id="sidebar-toggle" class="sidebar-mobile-toggle" aria-label="Abrir menu de navegação" wire:ignore.self>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-menu" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                </a>
                @if ($role == 'Cliente')
                    <small class="text-success d-block">Saldo: R$ {{ number_format($saldo, 2, ',', '.') }}</small>
                    @if (auth()->user()->data_vencimento)
                        <small class="text-success">Vencimento: {{ date('d/m/Y H:i', strtotime(auth()->user()->data_vencimento)) }}</small>
                    @endif
                @elseif ($role == 'Vendedor')
                    <small class="text-success d-block">Saldo: R$ {{ number_format($saldo, 2, ',', '.') }}</small>
                    @if (auth()->user()->data_vencimento)
                        <small class="text-success">Vencimento: {{ date('d/m/Y H:i', strtotime(auth()->user()->data_vencimento)) }}</small>
                    @endif
                @endif
            </div>

            <div class="flex-fill" id="headerNav">
                <ul class="navbar-nav">
                 
                    @if($role != 'Cliente')
                    <li class="nav-item" wire:ignore>
                        <a class="nav-link activity-trigger" href="#" id="activity-sidebar-toggle"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-grid"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg></a>
                    </li>
                    @endif

                    <li class="nav-item dropdown">
                        <a class="nav-link profile-dropdown" href="#" id="profileDropDown" role="button"
                            data-bs-toggle="dropdown" aria-expanded="false"><img
                                src="{{ asset('storage/user/' . $model->img) }}" alt=""></a>
                        <div class="dropdown-menu dropdown-menu-end profile-drop-menu"
                            aria-labelledby="profileDropDown">
                            <a class="dropdown-item" href="!#" class="dropdown-item" data-bs-toggle="modal"
                                data-bs-target="#perfilModal"><i data-feather="user"></i>Perfil</a>

                            <div class="dropdown-divider"></div>

                            <a class="dropdown-item" href="{{ route('logaut') }}"><i data-feather="log-out"></i>Sair</a>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>
    </div>

    <div class="activity-sidebar">
        <a href="#" id="activity-sidebar-close"><i class="material-icons">Fechar</i></a>
       
        <div class="activity-header mt-2">
            <h5>{{ ($usaEstoquePlanos ?? false) ? 'Seu estoque de planos' : 'Seu Pedidos não alocados' }}</h5>
            <hr>
        </div>
        <div class="activity-body">
            <ul class="activity-list list-unstyled">
                @if ($usaEstoquePlanos ?? false)
                    @forelse ($estoquePlanos as $item)
                        <li class="activity-item" wire:key='estoque-plano-{{ $item->id }}'>
                            <div class="activity-icon tr-img tr-card-img">{{ $item->quantidade }}</div>
                            <div class="activity-text">{{ $item->plano?->nome }}
                                <span>{{ $item->plano?->periodo }} {{ ($item->plano?->periodo ?? 0) > 1 ? 'dias' : 'dia' }} disponíveis</span>
                            </div>
                        </li>
                    @empty
                        <li class="activity-item"><div class="activity-text text-muted">Nenhum plano em estoque.</div></li>
                    @endforelse
                @else
                    @foreach ($pedidos2 as $item)
                        <li class="activity-item" wire:key='pedidos-periodos-{{$item->id}}'>
                            <div class="activity-icon tr-img tr-card-img">R$</div>
                            <div class="activity-text">{{$item->periodo}} {{$item->periodo > 1 ? 'dias' : 'dia'}}
                                <span>Período pendente para ativação de {{$item->periodo}} {{$item->periodo > 1 ? 'dias' : 'dia'}}</span>
                            </div>
                        </li>
                    @endforeach
                @endif
            </ul>
        </div>
    </div>

    @include('livewire.lib.modal.perfil')

</div>
