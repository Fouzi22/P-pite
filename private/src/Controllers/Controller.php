<?php
declare(strict_types=1);

namespace Pepite\Controllers;

use Pepite\Auth;
use Pepite\HttpException;
use Pepite\View;

abstract class Controller
{
    protected function view(string $template, array $data = [], array $meta = [], string $layout = 'public'): void
    {
        View::show($template, $data, $layout, $meta);
    }

    /** Private spaces share one layout with a role-based side menu. */
    protected function space(string $template, array $data, string $title, string $active): void
    {
        View::show($template, $data, 'space', ['title' => $title, 'active' => $active]);
    }

    protected function input(): array
    {
        return array_map(static fn($v) => is_string($v) ? $v : '', $_POST);
    }

    /** Defence in depth: controllers re-check the role even though the router already did. */
    protected function requireRole(string ...$roles): array
    {
        if (!Auth::is(...$roles)) {
            throw new HttpException(403);
        }
        return Auth::user();
    }
}
