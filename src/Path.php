<?php

namespace Jeffreyvr\WPJobScheduler;

final class Path
{
    public static function normalize(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }

    public static function isInside(string $file, string $root): bool
    {
        $file = self::normalize($file);
        $root = self::normalize($root);

        return $file === $root || str_starts_with($file, $root.'/');
    }
}
