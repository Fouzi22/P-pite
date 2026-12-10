<?php
declare(strict_types=1);

namespace Pepite;

final class View
{
    /**
     * Renders views/{template}.php inside views/layouts/{layout}.php.
     * $meta: title, description, active (menu key).
     */
    public static function render(string $template, array $data = [], string $layout = 'public', array $meta = []): string
    {
        $form = Session::takeForm();
        $data += ['old' => $form['old'], 'errors' => $form['errors']];
        $content = self::partial($template, $data);
        return self::partial('layouts/' . $layout, $data + ['content' => $content, 'meta' => $meta, 'flashes' => Session::takeFlashes()]);
    }

    public static function partial(string $template, array $data = []): string
    {
        $file = PRIVATE_DIR . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public static function show(string $template, array $data = [], string $layout = 'public', array $meta = []): void
    {
        header('Content-Type: text/html; charset=utf-8');
        echo self::render($template, $data, $layout, $meta);
    }
}
