<?php

class UploadUrlHelper
{
    public static function url($path): string
    {
        $path = trim(str_replace('\\', '/', (string)$path));

        if ($path === '') {
            return '';
        }

        // Admitir rutas antiguas, conservando únicamente el prefijo conocido.
        $path = preg_replace('#^(\./)+#', '', $path);
        $path = '/' . ltrim($path, '/');

        if (str_starts_with($path, '/landing_sgpro/public/uploads/')) {
            $path = substr($path, strlen('/landing_sgpro/public'));
        } elseif (str_starts_with($path, '/public/uploads/')) {
            $path = substr($path, strlen('/public'));
        } elseif (BASE_PATH !== '' && str_starts_with($path, rtrim(BASE_PATH, '/') . '/uploads/')) {
            $path = substr($path, strlen(rtrim(BASE_PATH, '/')));
        }

        if (!str_starts_with($path, '/uploads/')) {
            return '';
        }

        $segments = explode('/', ltrim($path, '/'));

        // No admitir navegación fuera de uploads.
        foreach ($segments as $segment) {
            if ($segment === '.' || $segment === '..' || $segment === '') {
                return '';
            }
        }

        $root = realpath(__DIR__ . '/../../public/uploads');

        if ($root === false) {
            return '';
        }

        $current = $root;
        $resolved = [];

        foreach (array_slice($segments, 1) as $segment) {
            $candidate = $current . '/' . $segment;

            if (!file_exists($candidate)) {
                $found = null;
                $target = Normalizer::normalize($segment, Normalizer::FORM_C);

                foreach (scandir($current) ?: [] as $entry) {
                    if (
                        $entry !== '.' &&
                        $entry !== '..' &&
                        Normalizer::normalize($entry, Normalizer::FORM_C) === $target
                    ) {
                        $found = $entry;
                        break;
                    }
                }

                if ($found === null) {
                    return '';
                }

                $segment = $found;
                $candidate = $current . '/' . $segment;
            }

            $real = realpath($candidate);

            if (
                $real === false ||
                !str_starts_with($real, $root . '/')
            ) {
                return '';
            }

            $current = $real;
            $resolved[] = rawurlencode($segment);
        }

        if (!is_file($current)) {
            return '';
        }

        return rtrim(BASE_PATH, '/') . '/uploads/' . implode('/', $resolved);
    }
}
