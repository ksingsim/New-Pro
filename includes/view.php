<?php

declare(strict_types=1);


function renderView(string $template, array $data = []): void
{
    extract($data);
    include TEMPLATES_DIR . '/' . $template . '.php';
}
