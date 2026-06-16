<?php

use Illuminate\Support\Facades\Route;

// Redirect root to the interactive API docs.
Route::get('/', fn () => redirect('/docs'));

// Serve the OpenAPI spec (kept in public/ but returned via PHP so the nginx
// container can stay a pure reverse-proxy with no application files).
Route::get('/openapi.yaml', function () {
    abort_unless(is_file($path = public_path('openapi.yaml')), 404);

    return response()->file($path, ['Content-Type' => 'application/yaml']);
});

// Swagger UI rendered from the static /openapi.yaml spec (served from public/).
Route::get('/docs', function () {
    return response(<<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notification Service — API docs</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>body { margin: 0; }</style>
</head>
<body>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.onload = () => {
            window.ui = SwaggerUIBundle({
                url: '/openapi.yaml',
                dom_id: '#swagger-ui',
                deepLinking: true,
            });
        };
    </script>
</body>
</html>
HTML, 200, ['Content-Type' => 'text/html']);
});
