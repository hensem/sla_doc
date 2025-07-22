<?php

namespace App\Http\Controllers;

class FallbackController extends Controller
{
    public function index()
    {
        return response()->json(['code' => '404', 'message' => 'No route found'], 404);
    }
}
