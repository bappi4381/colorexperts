<?php

namespace App\Livewire;

use App\Services\DivisionContext;
use Livewire\Component;

class DivisionSwitcher extends Component
{
    public string|int $context;

    public function mount(DivisionContext $divisionContext): void
    {
        $this->context = $divisionContext->current();
    }

    public function updatedContext(string|int $value): void
    {
        app(DivisionContext::class)->set($value);
        $this->context = app(DivisionContext::class)->current();

        $this->dispatch('division-context-updated');
        $this->redirect(request()->header('Referer') ?? url()->current(), navigate: true);
    }

    public function select(string|int $value): void
    {
        $this->updatedContext($value);
    }

    public function render()
    {
        if (request()->routeIs('filament.admin.pages.menu-builder')) {
            return view('livewire.division-switcher-hidden');
        }

        $divisionContext = app(DivisionContext::class);

        return view('livewire.division-switcher', [
            'options' => $divisionContext->options(),
            'current' => $divisionContext->current(),
            'label' => $divisionContext->label(),
            'accent' => $divisionContext->accentColor(),
        ]);
    }
}
