<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Pukka API',
    description: 'REST API on SQL Server. Authenticate with POST /api/v1/auth/login, then click "Authorize" and paste the token.',
)]
#[OA\Server(url: '/', description: 'Current server')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    description: 'Sanctum personal access token',
)]
#[OA\Tag(name: 'Auth', description: 'Authentication & tokens')]
#[OA\Tag(name: 'Categories', description: 'Product categories & subcategories')]
#[OA\Tag(name: 'Products', description: 'Products & prices')]
abstract class Controller
{
    //
}
