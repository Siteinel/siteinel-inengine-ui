<?php

namespace Siteinel\GuardUi\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Siteinel\Laravel\Preview;

final class PreviewController
{
    public function __invoke(Request $request, Preview $preview, string $kind): Response
    {
        abort_unless(in_array($kind, Preview::KINDS, true), 404);

        return $preview->respond($request, $kind);
    }
}
