<?php
// Menu latéral des espaces privés. 'soon' = module livré dans un lot suivant.
$role = $role ?? 'client';
$items = match ($role) {
    'client' => [
        ['favorites', '/compte', 'heart'],
        ['profile', '/compte/profil', 'user'],
    ],
    'developer' => [
        ['dashboard', '/dev', 'grid'],
        ['projects', null, 'folder'],
        ['favorites', '/compte', 'heart'],
        ['stats', null, 'chart'],
        ['boost', null, 'rocket'],
        ['orders', null, 'card'],
        ['profile', '/compte/profil', 'user'],
    ],
    'moderator' => [
        ['queue', '/moderation', 'inbox'],
        ['reports', null, 'flag'],
        ['history', null, 'history'],
        ['profile', '/compte/profil', 'user'],
    ],
    'admin' => [
        ['overview', '/admin', 'grid'],
        ['queue', '/moderation', 'inbox'],
        ['projects', null, 'folder'],
        ['categories', null, 'tags'],
        ['selections', '/admin/selections', 'star'],
        ['reports', null, 'flag'],
        ['offers', null, 'rocket'],
        ['orders', null, 'card'],
        ['campaigns', null, 'megaphone'],
        ['users', '/admin/utilisateurs', 'users'],
        ['translations', null, 'lang'],
        ['settings', '/admin/parametres', 'gear'],
        ['log', '/admin/journal', 'list'],
        ['profile', '/compte/profil', 'user'],
    ],
    default => [],
};
return $items;
