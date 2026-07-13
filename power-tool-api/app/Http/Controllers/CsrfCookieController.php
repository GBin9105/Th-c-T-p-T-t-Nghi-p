<?php

namespace Laravel\Sanctum\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CsrfCookieController
{
    /**
     * Trả về một phản hồi trống chỉ để kích hoạt việc lưu trữ 
     * cookie CSRF trong trình duyệt.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function show(Request $request): Response|JsonResponse
    {
        return response()->noContent();
    }
}