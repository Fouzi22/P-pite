<?php
declare(strict_types=1);

namespace Pepite\Controllers;

final class DevController extends Controller
{
    public function home(): void
    {
        $this->requireRole('developer');
        $this->space('dev/home', [], t('space.dev.dashboard'), 'dashboard');
    }
}
