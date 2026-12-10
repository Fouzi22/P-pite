<?php
declare(strict_types=1);

namespace Pepite;

/**
 * Images téléversées : type vérifié par le contenu (pas par l'extension), dimensions contrôlées,
 * ré-encodage complet avec GD (supprime les métadonnées et tout contenu caché), nom aléatoire.
 */
final class Uploads
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Taille maximale réellement acceptée par l'hébergement (php.ini) et par Pépite. */
    public static function maxBytes(): int
    {
        return min(self::MAX_BYTES, self::iniBytes((string) ini_get('upload_max_filesize')), self::iniBytes((string) ini_get('post_max_size')));
    }

    public static function iniBytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1' || $v === '0') {
            return PHP_INT_MAX;
        }
        $n = (float) $v;
        return (int) match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /** Normalise $_FILES['x'] (simple ou multiple) en liste de fichiers. */
    public static function files(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f) {
            return [];
        }
        if (!is_array($f['name'])) {
            return ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$f];
        }
        $out = [];
        foreach ($f['name'] as $i => $name) {
            if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }

    /**
     * @param string $kind logo | cover | shot
     * @return array{ok:bool, error?:string, vars?:array, path?:string, width?:int, height?:int}
     */
    public static function image(array $file, string $kind, int $projectId): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int) $file['size'] > self::maxBytes()) {
            return ['ok' => false, 'error' => 'upload.too_big', 'vars' => ['max' => self::human(self::maxBytes())]];
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return ['ok' => false, 'error' => 'upload.failed'];
        }
        $tmp = (string) $file['tmp_name'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        if (!isset(self::TYPES[$mime])) {
            return ['ok' => false, 'error' => 'upload.type'];
        }
        $info = @getimagesize($tmp);
        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            return ['ok' => false, 'error' => 'upload.type'];
        }
        [$w, $h] = $info;
        if ($w * $h > 25_000_000) {
            return ['ok' => false, 'error' => 'upload.too_large_px'];
        }
        $min = ['logo' => 128, 'cover' => 600, 'shot' => 320][$kind];
        if (min($w, $h) < ($kind === 'cover' ? 300 : $min) || ($kind === 'cover' && $w < $min)) {
            return ['ok' => false, 'error' => 'upload.too_small', 'vars' => ['min' => $min]];
        }
        if ($kind === 'logo' && ($w / $h < 0.8 || $w / $h > 1.25)) {
            return ['ok' => false, 'error' => 'upload.logo_square'];
        }

        $dir = 'p/' . $projectId;
        $abs = self::root() . '/' . $dir;
        if (!is_dir($abs) && !mkdir($abs, 0755, true) && !is_dir($abs)) {
            return ['ok' => false, 'error' => 'upload.failed'];
        }
        $name = bin2hex(random_bytes(12));

        if (!extension_loaded('gd')) {
            // Sans GD : fichier validé conservé tel quel, sous un nom aléatoire et une extension sûre.
            $ext = self::TYPES[$mime];
            if (!move_uploaded_file($tmp, $abs . '/' . $name . '.' . $ext)) {
                return ['ok' => false, 'error' => 'upload.failed'];
            }
            return ['ok' => true, 'path' => $dir . '/' . $name . '.' . $ext, 'width' => $w, 'height' => $h];
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/png' => @imagecreatefrompng($tmp),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        };
        if (!$src) {
            return ['ok' => false, 'error' => 'upload.type'];
        }
        $maxSide = ['logo' => 512, 'cover' => 1920, 'shot' => 1600][$kind];
        $scale = min(1, $maxSide / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        $png = $kind === 'logo';
        if ($png) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        } else {
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $file = $name . ($png ? '.png' : '.jpg');
        $ok = $png ? imagepng($dst, $abs . '/' . $file, 6) : imagejpeg($dst, $abs . '/' . $file, 86);
        imagedestroy($src);
        imagedestroy($dst);
        if (!$ok) {
            return ['ok' => false, 'error' => 'upload.failed'];
        }
        @chmod($abs . '/' . $file, 0644);
        return ['ok' => true, 'path' => $dir . '/' . $file, 'width' => $nw, 'height' => $nh];
    }

    /** Supprime un fichier seulement s'il n'est plus utilisé par aucune version (en ligne ou non). */
    public static function deleteIfUnused(?string $path): void
    {
        if (!$path || !str_starts_with($path, 'p/') || str_contains($path, '..')) {
            return;
        }
        $used = Db::value(
            'SELECT 1 FROM project_images WHERE path = ? UNION SELECT 1 FROM project_revisions WHERE logo_path = ? OR cover_path = ? LIMIT 1',
            [$path, $path, $path]
        );
        if (!$used && is_file(self::root() . '/' . $path)) {
            @unlink(self::root() . '/' . $path);
        }
    }

    public static function root(): string
    {
        return (defined('PUBLIC_DIR') ? PUBLIC_DIR : dirname(PRIVATE_DIR) . '/public') . '/uploads';
    }

    public static function human(int $bytes): string
    {
        return $bytes >= 1048576 ? I18n::number($bytes / 1048576, $bytes % 1048576 ? 1 : 0) . ' ' . t('unit.mb') : I18n::number((int) ceil($bytes / 1024)) . ' ' . t('unit.kb');
    }
}
