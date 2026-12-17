<?php

namespace BradTipper\ElementalJson\Content;

use BradTipper\ElementalJson\ContentException;

/** One configured folder of page files, and where in the site tree its pages go. */
final class Collection
{
    private const KEYS = ['dir', 'holder', 'class'];

    /**
     * @param string $dir folder under <content_dir>
     * @param string|null $holder slug of the page the files hang off; null for the top of the site
     * @param string|null $class page class for files that do not name one
     */
    public function __construct(
        public readonly string $name,
        public readonly string $dir,
        public readonly ?string $holder = null,
        public readonly ?string $class = null,
    ) {
    }

    /** @param array<string, mixed> $settings */
    public static function fromConfig(string $name, array $settings): self
    {
        $unknown = array_diff(array_keys($settings), self::KEYS);
        if ($unknown) {
            throw new ContentException("Collection '$name': unknown setting(s) " . implode(', ', $unknown) . '.');
        }
        $dir = trim((string) ($settings['dir'] ?? $name), '/');
        if ($dir === '' || $dir === 'assets' || str_contains($dir, '..')) {
            throw new ContentException("Collection '$name': '$dir' cannot be used as a folder.");
        }
        $holder = trim((string) ($settings['holder'] ?? ''), '/');
        return new self(
            $name,
            $dir,
            $holder === '' ? null : ContentLoader::normaliseSlug($holder, "Collection '$name'"),
            isset($settings['class']) ? (string) $settings['class'] : null,
        );
    }
}
