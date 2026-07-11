<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use LonghornOpen\LaravelCelticLTI\LtiTool;

class LtiJwksController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $tool = LtiTool::getLtiTool();
        return response()->json($tool->getJWKS());
    }
}
