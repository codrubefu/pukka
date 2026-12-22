<?php

namespace App\Http\Controllers\Api\V1;

use OpenApi\Attributes as OA;

/**
 * Shared OpenAPI schemas (documentation only).
 */
#[OA\Schema(
    schema: 'ValidationError',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The name field is required.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            example: ['name' => ['The name field is required.']],
            additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')),
        ),
    ],
)]
#[OA\Schema(
    schema: 'Error',
    properties: [new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.')],
)]
#[OA\Response(response: 'Unauthenticated', description: 'Missing, invalid or expired token', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'NotFound', description: 'Resource not found', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
#[OA\Response(response: 'ValidationFailed', description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError'))]
#[OA\Response(response: 'TooManyRequests', description: 'Rate limit exceeded', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
final class Schemas {}
