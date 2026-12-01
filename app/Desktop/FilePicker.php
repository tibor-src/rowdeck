<?php

namespace App\Desktop;

interface FilePicker
{
    /**
     * Open a native desktop file dialog.
     *
     * @param  array<string, list<string>>  $filters
     */
    public function pickFile(string $title, array $filters = [], ?string $defaultPath = null): ?string;
}
