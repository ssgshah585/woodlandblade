<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $file = base_path('app/Views/' . str_replace('.', '/', $template) . '.php');
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$template}");
        }

        $vars = array_merge(self::$shared, $data);
        extract($vars, EXTR_SKIP);

        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        if ($layout !== null) {
            $layoutFile = base_path('app/Views/' . str_replace('.', '/', $layout) . '.php');
            if (!is_file($layoutFile)) {
                throw new \RuntimeException("Layout not found: {$layout}");
            }
            $vars['content'] = $content;
            extract($vars, EXTR_SKIP);
            ob_start();
            require $layoutFile;
            $content = (string) ob_get_clean();
        }

        Session::clearOld();
        return $content;
    }

    public static function partial(string $template, array $data = []): string
    {
        return self::render($template, $data, null);
    }
}

