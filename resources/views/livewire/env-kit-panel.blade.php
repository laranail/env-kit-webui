<div>
    {{-- Filter. Keys only, by design: see messages.search. --}}
    <div>
        <label for="env-kit-search">{{ __('laranail-env-kit-webui::messages.search') }}</label>
        <input id="env-kit-search" type="search" wire:model.live.debounce.300ms="search">
        @if ($search !== '')
            <button type="button" wire:click="$set('search', '')">{{ __('laranail-env-kit-webui::messages.clear_search') }}</button>
        @endif
    </div>

    {{-- Create. --}}
    <div>
        @if ($adding)
            <div>
                <label for="env-kit-new-key">{{ __('laranail-env-kit-webui::messages.new_key') }}</label>
                <input id="env-kit-new-key" type="text" wire:model="newKey">

                <label for="env-kit-new-value">{{ __('laranail-env-kit-webui::messages.new_value') }}</label>
                <input id="env-kit-new-value" type="text" wire:model="newValue">

                <button type="button" wire:click="create">{{ __('laranail-env-kit-webui::messages.create') }}</button>
                <button type="button" wire:click="cancelAdding">{{ __('laranail-env-kit-webui::messages.cancel') }}</button>

                @error('newKey')<p role="alert">{{ $message }}</p>@enderror
                @error('newValue')<p role="alert">{{ $message }}</p>@enderror
            </div>
        @else
            <button type="button" wire:click="startAdding">{{ __('laranail-env-kit-webui::messages.add') }}</button>
        @endif
    </div>

    @error('delete')<p role="alert">{{ $message }}</p>@enderror

    <table>
        <thead>
            <tr>
                <th scope="col">{{ __('laranail-env-kit-webui::messages.key') }}</th>
                <th scope="col">{{ __('laranail-env-kit-webui::messages.value') }}</th>
                <th scope="col">{{ __('laranail-env-kit-webui::messages.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($variables as $variable)
                <tr wire:key="{{ $variable['key'] }}">
                    <td>
                        {{ $variable['key'] }}
                        @if ($variable['secret'])
                            <span>({{ __('laranail-env-kit-webui::messages.secret') }})</span>
                        @endif
                    </td>
                    <td>
                        @if ($editingKey === $variable['key'])
                            <input type="text" wire:model="draft" aria-label="{{ $variable['key'] }}">
                            <button type="button" wire:click="save">{{ __('laranail-env-kit-webui::messages.save') }}</button>
                            <button type="button" wire:click="cancel">{{ __('laranail-env-kit-webui::messages.cancel') }}</button>
                            @error('draft')<p role="alert">{{ $message }}</p>@enderror
                        @else
                            <span>{{ $variable['value'] }}</span>
                        @endif
                    </td>
                    <td>
                        @if ($editingKey !== $variable['key'])
                            <button type="button" wire:click="startEditing('{{ $variable['key'] }}')">{{ __('laranail-env-kit-webui::messages.edit') }}</button>

                            {{-- Offered only where the config permits unmasking at all. --}}
                            @if ($variable['secret'] && $this->revealAllowed())
                                <button type="button" wire:click="toggleReveal('{{ $variable['key'] }}')">
                                    {{ $variable['revealed'] ? __('laranail-env-kit-webui::messages.hide') : __('laranail-env-kit-webui::messages.reveal') }}
                                </button>
                            @endif

                            @if ($confirmingDelete === $variable['key'])
                                <span role="alert">{{ __('laranail-env-kit-webui::messages.confirm_delete', ['key' => $variable['key']]) }}</span>
                                <button type="button" wire:click="delete('{{ $variable['key'] }}')">{{ __('laranail-env-kit-webui::messages.confirm') }}</button>
                                <button type="button" wire:click="cancelDelete">{{ __('laranail-env-kit-webui::messages.keep') }}</button>
                            @else
                                <button type="button" wire:click="confirmDelete('{{ $variable['key'] }}')">{{ __('laranail-env-kit-webui::messages.delete') }}</button>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3">
                        @if ($search !== '')
                            {{ __('laranail-env-kit-webui::messages.no_matches', ['search' => $search]) }}
                        @else
                            {{ __('laranail-env-kit-webui::messages.empty') }}
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Backups. --}}
    <div>
        <button type="button" wire:click="toggleBackups">
            {{ $showingBackups ? __('laranail-env-kit-webui::messages.hide_backups') : __('laranail-env-kit-webui::messages.show_backups') }}
        </button>

        @if ($showingBackups)
            <h2>{{ __('laranail-env-kit-webui::messages.backups') }}</h2>
            @error('backups')<p role="alert">{{ $message }}</p>@enderror

            @forelse ($backups as $backup)
                <div wire:key="backup-{{ $backup['name'] }}">
                    <span>{{ $backup['name'] }}</span>
                    <span>{{ __('laranail-env-kit-webui::messages.taken_at') }}: {{ $backup['at'] }}</span>
                    <span>{{ __('laranail-env-kit-webui::messages.size') }}: {{ $backup['size'] }}</span>

                    @if ($confirmingRestore === $backup['name'])
                        <span role="alert">{{ __('laranail-env-kit-webui::messages.confirm_restore', ['name' => $backup['name']]) }}</span>
                        <button type="button" wire:click="restore('{{ $backup['name'] }}')">{{ __('laranail-env-kit-webui::messages.confirm_restore_yes') }}</button>
                        <button type="button" wire:click="cancelRestore">{{ __('laranail-env-kit-webui::messages.cancel') }}</button>
                    @else
                        <button type="button" wire:click="confirmRestore('{{ $backup['name'] }}')">{{ __('laranail-env-kit-webui::messages.restore') }}</button>
                    @endif
                </div>
            @empty
                <p>{{ __('laranail-env-kit-webui::messages.no_backups') }}</p>
            @endforelse
        @endif
    </div>
</div>
