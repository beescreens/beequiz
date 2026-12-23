<?php

use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public function render(): View
    {
        return $this->view()->title('Se connecter');
    }
};
?>

<section class="mx-auto w-full max-w-md px-6 py-12">
    <flux:heading size="xl">Se connecter</flux:heading>
    <flux:text class="mt-2">Accédez à votre espace {{ config('app.name') }}.</flux:text>

    <form class="mt-8 space-y-5">
        <flux:input label="Adresse e-mail" type="email" autocomplete="username" />
        <flux:input label="Mot de passe" type="password" autocomplete="current-password" />
        <flux:button type="button" variant="primary" class="w-full">Se connecter</flux:button>
        <flux:text size="sm">La connexion sera ajoutée plus tard.</flux:text>
    </form>
</section>
