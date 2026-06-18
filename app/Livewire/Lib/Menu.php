<?php

namespace App\Livewire\Lib;

use App\Models\Configuracao;
use Livewire\Component;

class Menu extends Component
{
    public $active;
    public $role;
    public $config;

    public function mount()
    {
        $this->role = auth()->user()->roles->first()?->name ?? 'Master';
        $this->config = Configuracao::current();
    }

    public function render()
    {
        return view('livewire.lib.menu');
    }
}
