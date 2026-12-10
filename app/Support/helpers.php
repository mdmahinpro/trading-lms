<?php

if (! function_exists('setting')) {
    /**
     * Read an admin-editable setting with a default.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return \App\Models\Setting::get($key, $default);
    }
}
