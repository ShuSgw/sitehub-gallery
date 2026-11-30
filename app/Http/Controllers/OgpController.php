<?php

namespace App\Http\Controllers;

use App\Services\OgpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OgpController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $request->validate([
            'url' => [
                'required',
                'string',
                'max:2048',
                'url:http,https'
            ],
        ]);

        $ogp = new OgpService();
        $info = $ogp->inspect($request->query('url'));
        $image = $info['og_image_url'];

        return response()->json([
            'og_image_url' => ($image && strlen($image) <= 2048) ? $image : null,
        ]);
    }
}
