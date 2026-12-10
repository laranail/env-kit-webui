<?php

declare(strict_types=1);

return [
    'title'              => 'EnvKit',
    'heading'            => 'EnvKit — :theme',
    'production_warning' => 'Production environment — writes are guarded.',
    'key'                => 'Key',
    'value'              => 'Value',
    'empty'              => 'No variables.',

    // Search. Filters by key only: matching on values would turn the box into a
    // way of confirming a masked secret one guess at a time.
    'search'       => 'Filter by key',
    'no_matches'   => 'No key matches :search.',
    'clear_search' => 'Clear filter',

    // Create.
    'add'          => 'Add a key',
    'new_key'      => 'New key',
    'new_value'    => 'New value',
    'create'       => 'Create',
    'key_required' => 'A key is required.',
    'key_exists'   => ':key already exists — edit it instead.',

    // Edit and delete.
    'actions'        => 'Actions',
    'edit'           => 'Edit',
    'save'           => 'Save',
    'cancel'         => 'Cancel',
    'delete'         => 'Delete',
    'confirm_delete' => 'Delete :key? This rewrites the file.',
    'confirm'        => 'Yes, delete it',
    'keep'           => 'Keep it',

    // Reveal. Only offered when config('laranail.env-kit-webui.reveal_secrets') is on.
    'secret' => 'secret',
    'reveal' => 'Reveal',
    'hide'   => 'Hide',

    // Backups.
    'backups'             => 'Backups',
    'show_backups'        => 'Show backups',
    'hide_backups'        => 'Hide backups',
    'no_backups'          => 'No backups yet.',
    'taken_at'            => 'Taken',
    'size'                => 'Size',
    'restore'             => 'Restore',
    'confirm_restore'     => 'Restore :name? This replaces the current file.',
    'confirm_restore_yes' => 'Yes, restore it',
];
