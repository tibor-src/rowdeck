<?php

namespace App\Desktop;

use Native\Desktop\Dialog;

final class NativeFilePicker implements FilePicker
{
    /**
     * @param  array<string, list<string>>  $filters
     */
    public function pickFile(string $title, array $filters = [], ?string $defaultPath = null): ?string
    {
        $dialog = Dialog::new()
            ->title($title)
            ->button('Select')
            ->files();

        foreach ($filters as $name => $extensions) {
            $dialog->filter($name, $extensions);
        }

        if (is_string($defaultPath) && $defaultPath !== '') {
            $dialog->defaultPath($defaultPath);
        }

        $result = $dialog->open();

        if (is_array($result)) {
            $result = $result[0] ?? null;
        }

        return is_string($result) && $result !== '' ? $result : null;
    }
}
