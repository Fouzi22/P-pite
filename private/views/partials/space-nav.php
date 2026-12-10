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
        ['new_project', '/dev/projets/nouveau', 'plus'],
        ['stats', '/dev/statistiques', 'chart'],
        ['studio', '/dev/studio', 'user'],
        ['favorites', '/compte', 'heart'],
        ['boost', '/dev/boost', 'rocket'],
        ['orders', '/dev/commandes', 'card'],
        ['profile', '/compte/profil', 'user'],
    ],
    'moderator' => [
        ['queue', '/moderation', 'inbox'],
        ['reports', '/moderation/signalements', 'flag'],
        ['history', '/moderation/historique', 'history'],
        ['profile', '/compte/profil', 'user'],
    ],
    'admin' => [
        ['overview', '/admin', 'grid'],
        ['queue', '/moderation', 'inbox'],
        ['projects', '/admin/projets', 'folder'],
        ['categories', '/admin/categories', 'tags'],
        ['selections', '/admin/selections', 'star'],
        ['reports', '/moderation/signalements', 'flag'],
        ['history', '/moderation/historique', 'history'],
        ['orders', '/admin/boost/commandes', 'card'],
        ['campaigns', '/admin/boost/campagnes', 'megaphone'],
        ['offers', '/admin/boost/offres', 'rocket'],
        ['users', '/admin/utilisateurs', 'users'],
        ['moderators', '/admin/moderateurs', 'shield'],
        ['translations', '/admin/traductions', 'lang'],
        ['settings', '/admin/parametres', 'gear'],
        ['log', '/admin/journal', 'list'],
        ['profile', '/compte/profil', 'user'],
    ],
    default => [],
};
return $items;
