<?php

declare(strict_types=1);

require_once __DIR__.'/packages.php';

final class PluginRuntime
{
    private array $loaded = [];

    public array $errors = [];

    public static function definition(string $directory): array
    {
        $definition = require $directory.'/plugin.php';
        if (! is_array($definition)) {
            throw new RuntimeException('Eklenti başlatılamadı.');
        }

        return $definition;
    }

    public function __construct(private PDO $db, private PluginPackages $packages, public readonly array $registry)
    {
        foreach ($registry as $slug => $p) {
            if (! $p['active']) {
                continue;
            }
            try {
                $this->loaded[$slug] = self::definition($packages->directory($p));
            } catch (Throwable $error) {
                $this->errors[$slug] = true;
                error_log($error->getMessage());
            }
        }
    }

    public function ready(string $slug): bool
    {
        return isset($this->loaded[$slug]);
    }

    public function hook(string $name, mixed $value, ?string $exclude = null): mixed
    {
        foreach ($this->loaded as $slug => $definition) {
            if ($slug !== $exclude && isset($definition['hooks'][$name])) {
                $value = $definition['hooks'][$name]($value, $this->db);
            }
        }

        return $value;
    }

    public function hasAdmin(string $slug): bool
    {
        return is_callable($this->loaded[$slug]['admin'] ?? null);
    }

    public function settings(string $slug, ?array $new = null): array
    {
        if (! $this->ready($slug)) {
            throw new RuntimeException('Eklenti etkin değil.');
        }
        $key = 'plugin.settings.'.$slug;
        if ($new !== null) {
            $this->db->prepare('REPLACE INTO options VALUES (?,?)')->execute([$key, json_encode($new, JSON_THROW_ON_ERROR)]);

            return $new;
        }
        $stmt = $this->db->prepare('SELECT value FROM options WHERE `key`=?');
        $stmt->execute([$key]);

        return json_decode($stmt->fetchColumn() ?: '{}', true, 32, JSON_THROW_ON_ERROR);
    }

    public function assets(string $nonce): string
    {
        $html = '';
        foreach ($this->loaded as $slug => $definition) {
            foreach ($definition['assets'] ?? [] as $name) {
                if (! preg_match('~^[a-z0-9_-]+\.(css|js)$~D', $name, $m)) {
                    continue;
                }
                $url = (PHP_SAPI === 'cli-server' ? '/index.php' : '').'/plugin-assets/'.$slug.'/'.$name.'?v='.rawurlencode($this->registry[$slug]['version']);
                $html .= $m[1] === 'css' ? '<link rel="stylesheet" href="'.$url.'">' : '<script defer nonce="'.e($nonce).'" src="'.$url.'"></script>';
            }
        }

        return $html;
    }

    public function admin(string $slug): string
    {
        return ($this->loaded[$slug]['admin'])($this->db, $this);
    }

    public function dispatch(string $path): void
    {
        if (preg_match('~^/(?:index\.php/)?plugin-assets/([a-z0-9-]+)/([a-z0-9_-]+\.(css|js))$~D', $path, $m)) {
            $file = $this->ready($m[1]) ? $this->packages->directory($this->registry[$m[1]]).'/assets/'.$m[2] : '';
            if (! is_file($file) || ! in_array($m[2], $this->loaded[$m[1]]['assets'] ?? [], true)) {
                http_response_code(404);
                exit;
            }
            header('Content-Type: '.($m[3] === 'css' ? 'text/css' : 'text/javascript').'; charset=UTF-8');
            readfile($file);
            exit;
        }
        if (! preg_match('~^/plugin/([a-z0-9-]+)/([a-z0-9-]+)$~D', $path, $parts)) {
            return;
        }
        $handler = $this->loaded[$parts[1]]['routes'][$_SERVER['REQUEST_METHOD'].' '.$parts[2]] ?? null;
        if (! $handler) {
            http_response_code(404);
            exit('İşlem bulunamadı.');
        }
        $handler($this->db, $this);
        exit;
    }

    public function blocks(string $markup, array $templates): array
    {
        $values = [];
        preg_match_all('~{{plugin:([a-z0-9-]+):([a-z0-9-]+)}}~', $markup, $matches, PREG_SET_ORDER);
        foreach ($matches as [$tag,$slug,$name]) {
            if (isset($values[$tag])) {
                continue;
            }
            $values[$tag] = '';
            $block = $this->loaded[$slug]['blocks'][$name] ?? null;
            if (! $block) {
                continue;
            }
            try {
                $path = $this->packages->directory($this->registry[$slug]).'/templates/'.$name.'.tpl';
                $tpl = $templates["plugins/$slug/$name.tpl"] ?? (is_file($path) ? file_get_contents($path) : '');
                $values[$tag] = $block($this->db, $tpl, $this);
            } catch (Throwable $error) {
                error_log($error->getMessage());
            }
        }

        return $values;
    }
}
