<?php

namespace App\Services;

use Illuminate\Http\Request;

interface BiodataService
{
    function updateWali($type, Request $request);
}
