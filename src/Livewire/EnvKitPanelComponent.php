<?php

declare(strict_types=1);

namespace Simtabi\Laranail\EnvKit\WebUI\Livewire;

use Livewire\Component;
use Illuminate\Contracts\View\View;
use Simtabi\Laranail\EnvKit\Headless\EnvKit;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Simtabi\Laranail\EnvKit\WebUI\Support\PanelAccess;
use Simtabi\Laranail\EnvKit\Headless\Backup\BackupFile;
use Simtabi\Laranail\EnvKit\Headless\Security\SecretRedactor;
use Simtabi\Laranail\EnvKit\Headless\Exceptions\EnvKitException;

/**
 * Optional reactive panel. Registered only when Livewire is installed (the
 * provider class_exists-guards it). Every mutation drives the headless engine,
 * so it inherits the engine's atomic/guarded/audited commit path.
 *
 * The panel deliberately holds NO copy of the key policy. It offers the control
 * for every key and lets the engine refuse, because a second copy of
 * "which keys are writable" in the UI is a copy that can disagree with the one
 * that actually decides. A refusal is surfaced inline, secret-safe.
 */
final class EnvKitPanelComponent extends Component
{
    /** @var list<array{key: string, value: string, secret: bool, revealed: bool}> */
    public array $variables = [];

    public ?string $editingKey = null;

    public string $draft = '';

    /** Filters by KEY only — never by value, which would make the box a probe for secrets. */
    public string $search = '';

    /** @var list<string> Keys the actor has unmasked, and only while the config permits it. */
    public array $revealed = [];

    public bool $adding = false;

    public string $newKey = '';

    public string $newValue = '';

    /** Delete and restore are two-step: nothing destructive happens on one click. */
    public ?string $confirmingDelete = null;

    public bool $showingBackups = false;

    /** @var list<array{name: string, size: int, at: string}> */
    public array $backups = [];

    public ?string $confirmingRestore = null;

    public function mount(): void
    {
        // The component drives engine writes, so it must honour the same gate as
        // the HTTP surface — otherwise embedding it bypasses disabled/auth.
        abort_unless(PanelAccess::allowed(), 403);

        $this->refreshVariables();
    }

    public function updatedSearch(): void
    {
        $this->refreshVariables();
    }

    // -- editing ---------------------------------------------------------

    public function startEditing(string $key): void
    {
        $this->editingKey = $key;
        $this->draft = $this->engine()->getString($key) ?? '';
    }

    public function cancel(): void
    {
        $this->editingKey = null;
        $this->draft = '';
    }

    public function save(): void
    {
        if ($this->editingKey === null) {
            return;
        }

        try {
            $this->engine()->set($this->editingKey, $this->draft);
        } catch (EnvKitException $e) {
            // Surface guard/validation failures inline (messages are secret-safe).
            $this->addError('draft', $e->getMessage());

            return;
        }

        $this->cancel();
        $this->refreshVariables();
    }

    // -- creating --------------------------------------------------------

    public function startAdding(): void
    {
        $this->adding = true;
        $this->newKey = '';
        $this->newValue = '';
    }

    public function cancelAdding(): void
    {
        $this->adding = false;
        $this->newKey = '';
        $this->newValue = '';
        $this->resetErrorBag(['newKey', 'newValue']);
    }

    public function create(): void
    {
        $key = trim($this->newKey);

        if ($key === '') {
            $this->addError('newKey', __('laranail-env-kit-webui::messages.key_required'));

            return;
        }

        // Refused here rather than by the engine, because `set` on an existing key
        // is a legitimate update: silently overwriting from an ADD form is not.
        if ($this->engine()->keyExists($key)) {
            $this->addError('newKey', __('laranail-env-kit-webui::messages.key_exists', ['key' => $key]));

            return;
        }

        try {
            $this->engine()->set($key, $this->newValue);
        } catch (EnvKitException $e) {
            $this->addError('newKey', $e->getMessage());

            return;
        }

        $this->cancelAdding();
        $this->refreshVariables();
    }

    // -- deleting --------------------------------------------------------

    public function confirmDelete(string $key): void
    {
        $this->confirmingDelete = $key;
        $this->resetErrorBag('delete');
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = null;
    }

    public function delete(string $key): void
    {
        // Only the key the actor confirmed can be removed, so a stale or forged
        // click cannot delete a different one.
        if ($this->confirmingDelete !== $key) {
            return;
        }

        try {
            $this->engine()->forget($key);
        } catch (EnvKitException $e) {
            $this->addError('delete', $e->getMessage());

            return;
        }

        $this->confirmingDelete = null;
        if ($this->editingKey === $key) {
            $this->cancel();
        }
        $this->refreshVariables();
    }

    // -- revealing -------------------------------------------------------

    /** Whether unmasking is permitted at all. The config is the authority, not the UI. */
    public function revealAllowed(): bool
    {
        return (bool) config('laranail.env-kit-webui.reveal_secrets', false);
    }

    public function toggleReveal(string $key): void
    {
        if (! $this->revealAllowed()) {
            return;
        }

        $this->revealed = in_array($key, $this->revealed, true)
            ? array_values(array_filter($this->revealed, static fn (string $k): bool => $k !== $key))
            : [...$this->revealed, $key];

        $this->refreshVariables();
    }

    // -- backups ---------------------------------------------------------

    public function toggleBackups(): void
    {
        $this->showingBackups = ! $this->showingBackups;
        $this->confirmingRestore = null;

        $this->backups = $this->showingBackups ? $this->readBackups() : [];
    }

    public function confirmRestore(string $name): void
    {
        $this->confirmingRestore = $name;
        $this->resetErrorBag('backups');
    }

    public function cancelRestore(): void
    {
        $this->confirmingRestore = null;
    }

    public function restore(string $name): void
    {
        if ($this->confirmingRestore !== $name) {
            return;
        }

        try {
            $this->engine()->restore($name);
        } catch (EnvKitException $e) {
            $this->addError('backups', $e->getMessage());

            return;
        }

        $this->confirmingRestore = null;
        $this->cancel();
        $this->backups = $this->readBackups();
        $this->refreshVariables();
    }

    public function render(): View
    {
        return app(ViewFactory::class)->make('laranail/env-kit-webui::livewire.env-kit-panel');
    }

    /** @return list<array{name: string, size: int, at: string}> */
    private function readBackups(): array
    {
        return array_map(static fn (BackupFile $b): array => [
            'name' => $b->name,
            'size' => $b->size,
            'at'   => date('Y-m-d H:i:s', $b->timestamp),
        ], $this->engine()->backups()->all());
    }

    private function refreshVariables(): void
    {
        $redactor = app(SecretRedactor::class);
        $reveal = $this->revealAllowed();
        $needle = mb_strtolower(trim($this->search));

        $this->variables = [];
        foreach ($this->engine()->all() as $key => $value) {
            if ($needle !== '' && ! str_contains(mb_strtolower((string) $key), $needle)) {
                continue;
            }

            $secret = $redactor->isSecretKey($key);
            $shown = $reveal && in_array($key, $this->revealed, true);

            $this->variables[] = [
                'key'      => $key,
                'value'    => ($secret && ! $shown) ? $redactor->forKey($key, $value) : $value,
                'secret'   => $secret,
                'revealed' => $secret && $shown,
            ];
        }
    }

    private function engine(): EnvKit
    {
        return app(EnvKit::class);
    }
}
