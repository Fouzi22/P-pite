<?php
declare(strict_types=1);

namespace Pepite\Controllers;

final class ModerationController extends Controller
{
    public function home(): void
    {
        $this->requireRole('moderator', 'admin');
        $this->space('moderation/home', [], t('space.mod.queue'), 'queue');
    }
}
