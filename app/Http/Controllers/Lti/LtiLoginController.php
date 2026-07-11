<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use LonghornOpen\LaravelCelticLTI\LtiTool;

class LtiLoginController extends Controller
{
    /**
     * Handle the OIDC login initiation.
     */
    public function __invoke(): void
    {
        $tool = LtiTool::getLtiTool();
        $tool->handleRequest();
    }
}
