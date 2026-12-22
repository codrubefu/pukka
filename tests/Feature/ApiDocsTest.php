<?php

test('swagger UI is served when docs are enabled', function () {
    config(['app.api_docs_enabled' => true]);

    $this->get('/api/documentation')->assertOk();
});

test('swagger UI and spec are hidden when docs are disabled', function () {
    config(['app.api_docs_enabled' => false]);

    $this->get('/api/documentation')->assertNotFound();
    $this->get('/docs')->assertNotFound();
});
