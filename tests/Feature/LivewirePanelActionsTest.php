<?php

declare(strict_types=1);

use Livewire\Livewire;
use Simtabi\Laranail\EnvKit\WebUI\Tests\TestCase;
use Simtabi\Laranail\EnvKit\Headless\Facades\EnvKit;
use Simtabi\Laranail\EnvKit\WebUI\Livewire\EnvKitPanelComponent;

uses(TestCase::class);

beforeEach(fn () => config(['laranail.env-kit-webui.enabled' => true]));

/** A value that is never a real credential, and never a literal in the file. */
function panelValue(string $purpose = 'value'): string
{
    static $made = [];

    return $made[$purpose] ??= bin2hex(random_bytes(8));
}

// -- filtering -----------------------------------------------------------

it('filters the list by key', function () {
    $this->bindEnv("APP_NAME=Acme\nMAIL_HOST=smtp.test\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->set('search', 'mail')
        ->assertSee('MAIL_HOST')
        ->assertDontSee('APP_NAME');
});

it('filters on the key and never on the value, so the box cannot probe a secret', function () {
    $needle = panelValue('needle');
    $this->bindEnv("APP_NAME={$needle}\n");

    // Searching for the VALUE must not confirm that some key holds it.
    Livewire::test(EnvKitPanelComponent::class)
        ->set('search', $needle)
        ->assertDontSee('APP_NAME')
        ->assertSee('No key matches');
});

it('clearing the filter brings the rows back', function () {
    $this->bindEnv("APP_NAME=Acme\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->set('search', 'zzqq')
        ->assertDontSee('APP_NAME')
        ->set('search', '')
        ->assertSee('APP_NAME');
});

// -- creating ------------------------------------------------------------

it('creates a key from the rendered UI', function () {
    $this->bindEnv("A=1\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('startAdding')
        ->set('newKey', 'FEATURE_FLAG')
        ->set('newValue', 'on')
        ->call('create')
        ->assertSet('adding', false)
        ->assertHasNoErrors();

    expect(EnvKit::get('FEATURE_FLAG'))->toBe('on');
});

it('refuses to create a key that already exists instead of overwriting it', function () {
    $this->bindEnv("A=1\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('startAdding')
        ->set('newKey', 'A')
        ->set('newValue', '999')
        ->call('create')
        ->assertHasErrors('newKey')
        ->assertSet('adding', true);

    expect(EnvKit::get('A'))->toBe('1'); // untouched
});

it('refuses an empty key', function () {
    $this->bindEnv("A=1\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('startAdding')
        ->set('newKey', '   ')
        ->call('create')
        ->assertHasErrors('newKey');
});

it('surfaces the engine refusal when the new key is protected', function () {
    $this->bindEnv("A=1\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('startAdding')
        ->set('newKey', 'APP_KEY') // protected: never writable
        ->set('newValue', panelValue('appkey'))
        ->call('create')
        ->assertHasErrors('newKey');

    expect(EnvKit::has('APP_KEY'))->toBeFalse();
});

// -- deleting ------------------------------------------------------------

it('deletes a key once the deletion is confirmed', function () {
    $this->bindEnv("A=1\nB=2\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('confirmDelete', 'A')
        ->assertSet('confirmingDelete', 'A')
        ->call('delete', 'A')
        ->assertSet('confirmingDelete', null);

    expect(EnvKit::has('A'))->toBeFalse()
        ->and(EnvKit::get('B'))->toBe('2');
});

it('one click does not delete: an unconfirmed delete is a no-op', function () {
    $this->bindEnv("A=1\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('delete', 'A'); // no confirmDelete first

    expect(EnvKit::get('A'))->toBe('1');
});

it('deletes only the key that was confirmed', function () {
    $this->bindEnv("A=1\nB=2\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('confirmDelete', 'A')
        ->call('delete', 'B'); // a different key than the confirmed one

    expect(EnvKit::get('A'))->toBe('1')
        ->and(EnvKit::get('B'))->toBe('2');
});

it('surfaces the engine refusal when the key is protected', function () {
    $secret = panelValue('dbpass');
    $this->bindEnv("DB_PASSWORD={$secret}\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('confirmDelete', 'DB_PASSWORD')
        ->call('delete', 'DB_PASSWORD')
        ->assertHasErrors('delete');

    expect(EnvKit::get('DB_PASSWORD'))->toBe($secret); // still there
});

// -- revealing -----------------------------------------------------------

it('masks a secret by default even when revealing is permitted', function () {
    $secret = panelValue('masked');
    $this->bindEnv("DB_PASSWORD={$secret}\n");
    config(['laranail.env-kit-webui.reveal_secrets' => true]);

    Livewire::test(EnvKitPanelComponent::class)
        ->assertSee('DB_PASSWORD')
        ->assertDontSee($secret);
});

it('reveals one secret at a time when revealing is permitted', function () {
    $secret = panelValue('revealed');
    $this->bindEnv("DB_PASSWORD={$secret}\n");
    config(['laranail.env-kit-webui.reveal_secrets' => true]);

    Livewire::test(EnvKitPanelComponent::class)
        ->call('toggleReveal', 'DB_PASSWORD')
        ->assertSee($secret)
        ->call('toggleReveal', 'DB_PASSWORD')
        ->assertDontSee($secret);
});

it('cannot reveal anything while the config forbids it', function () {
    $secret = panelValue('forbidden');
    $this->bindEnv("DB_PASSWORD={$secret}\n");
    config(['laranail.env-kit-webui.reveal_secrets' => false]);

    Livewire::test(EnvKitPanelComponent::class)
        ->call('toggleReveal', 'DB_PASSWORD')
        ->assertSet('revealed', [])
        ->assertDontSee($secret);
});

// -- backups -------------------------------------------------------------

it('lists the backups on disk', function () {
    $this->bindEnv("A=1\n");
    $backup = EnvKit::backup();

    Livewire::test(EnvKitPanelComponent::class)
        ->call('toggleBackups')
        ->assertSet('showingBackups', true)
        ->assertSee($backup->name);
});

it('restores a backup once the restore is confirmed', function () {
    $this->bindEnv("A=1\n");
    $backup = EnvKit::backup();          // holds A=1
    EnvKit::set('A', '2');
    expect(EnvKit::get('A'))->toBe('2');

    Livewire::test(EnvKitPanelComponent::class)
        ->call('toggleBackups')
        ->call('confirmRestore', $backup->name)
        ->call('restore', $backup->name)
        ->assertSet('confirmingRestore', null)
        ->assertHasNoErrors();

    expect(EnvKit::get('A'))->toBe('1'); // back to the backed-up value
});

it('an unconfirmed restore is a no-op', function () {
    $this->bindEnv("A=1\n");
    $backup = EnvKit::backup();
    EnvKit::set('A', '2');

    Livewire::test(EnvKitPanelComponent::class)
        ->call('toggleBackups')
        ->call('restore', $backup->name); // no confirmRestore first

    expect(EnvKit::get('A'))->toBe('2'); // unchanged
});

it('says so when there are no backups', function () {
    $this->bindEnv("A=1\n");

    Livewire::test(EnvKitPanelComponent::class)
        ->call('toggleBackups')
        ->assertSee('No backups yet');
});
