<div>
    <div class="pb-2">
        <x-title>Novo Grupo</x-title>
    </div>
    <form wire:submit.prevent='save' class="mt-6 space-y-6">
        @csrf
        <div>
            <x-input-label for="group_name" :value="__('Nome do grupo')" />
            <x-text-input id="group_name" name="group_name" type="text" wire:model.defer='name' class="block w-full mt-1"
                autocomplete="new-group" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="group_description" :value="__('Descrição')" />
            <x-text-input id="group_description" name="group_description" type="text" wire:model.defer='description'
                class="block w-full mt-1" />
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>



        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>
        </div>
    </form>
</div>