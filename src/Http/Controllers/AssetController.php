<?php

namespace Sario\CrudDataTable\Http\Controllers;

use Illuminate\Http\Response;

class AssetController
{
    public function css(): Response
    {
        $published = public_path('vendor/crud-datatable/crud-datatable.css');
        $path = is_file($published)
            ? $published
            : __DIR__.'/../../../resources/assets/css/crud-datatable.css';

        $contents = is_file($path) ? (string) file_get_contents($path) : '';

        return response($contents, 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function js(): Response
    {
        $published = public_path('vendor/crud-datatable/crud-datatable.js');
        $path = is_file($published)
            ? $published
            : __DIR__.'/../../../resources/assets/js/crud-datatable.js';

        $contents = is_file($path) ? (string) file_get_contents($path) : '';

        return response($contents, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
