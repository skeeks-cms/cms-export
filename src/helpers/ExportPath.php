<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\export\helpers;

use yii\base\InvalidConfigException;

/**
 * The path of an export file as it is typed in the settings of an export task.
 *
 * The path is added to a base folder (the web root). It must stay inside that
 * folder and must name a data file: an export writes content that comes from
 * the site data, so a path like `/../config/x.php` or `/feed.php` would let the
 * author of a task overwrite project files or create a script on the site.
 *
 * Pass the trusted base to check links as well. resolve() always checks both.
 */
class ExportPath
{
    /**
     * Extensions an export file may have. A name without an extension is allowed too.
     */
    const EXTENSIONS = ['xml', 'csv', 'tsv', 'yml', 'yaml', 'txt', 'json', 'xlsx', 'gz', 'zip'];

    /**
     * @param mixed $path
     * @param bool  $isDirectory the path names a folder for generated files (no extension check)
     * @return string|null text of the problem for a person, null when the path is acceptable
     */
    public static function error($path, bool $isDirectory = false, ?string $base = null): ?string
    {
        if (!is_string($path) || $path === '') {
            return 'Путь не указан.';
        }
        if ($path[0] !== '/' || strpos($path, '//') !== false) {
            return 'Путь должен начинаться с одного «/» и не содержать «//», например /export/file.xml.';
        }
        if (strpos($path, ':') !== false || strpos($path, "\0") !== false || strpos($path, '\\') !== false || preg_match('/[\x00-\x1F]/', $path)) {
            return 'Путь содержит недопустимые символы.';
        }

        $segments = explode('/', substr($path, 1));
        if ($isDirectory && end($segments) === '') {
            array_pop($segments);
        }
        if (!$segments) {
            return $isDirectory ? null : 'Не указано имя файла.';
        }
        if ($base !== null) {
            $current = \Yii::getAlias($base);
            clearstatcache(true);
        }
        foreach ($segments as $segment) {
            if ($segment === '' || $segment[0] === '.') {
                return 'Путь не может содержать «..», «.» и имена, начинающиеся с точки.';
            }
            if ($base !== null) {
                $current .= '/' . $segment;
                if (is_link($current)) {
                    return 'Путь выгрузки не должен содержать символических ссылок.';
                }
            }
        }
        if ($isDirectory) {
            return null;
        }

        $parts = explode('.', strtolower(end($segments)));
        if (count($parts) > 1) {
            if (!in_array(end($parts), static::EXTENSIONS, true)) {
                return 'Недопустимое расширение файла. Разрешены: '.implode(', ', static::EXTENSIONS).'.';
            }
            // name.php.xml: some web servers choose the handler by any of the extensions
            foreach (array_slice($parts, 1, -1) as $part) {
                if (preg_match('/^(php\d?|phtml|pht|phar|phps|cgi|pl|py|sh|asp|aspx|jsp|shtml|htaccess|htpasswd)$/', $part)) {
                    return 'Недопустимое имя файла.';
                }
            }
        }

        return null;
    }

    /**
     * @param string $base folder or alias the path is added to (`@webroot`)
     * @param mixed  $path
     * @return string full path
     * @throws InvalidConfigException when the path is not acceptable: nothing is read or written by such a path
     */
    public static function resolve(string $base, $path, bool $isDirectory = false): string
    {
        if (($error = static::error($path, $isDirectory, $base)) !== null) {
            throw new InvalidConfigException('Путь к файлу экспорта не принят. '.$error);
        }

        return \Yii::getAlias($base) . $path;
    }
}
