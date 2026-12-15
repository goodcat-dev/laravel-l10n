<?php

namespace Goodcat\L10n\Ziggy;

use Tighten\Ziggy\Output\File;

class LocalizedFile extends File
{
    public function __toString(): string
    {
        $locale = json_encode(app()->getFallbackLocale(), JSON_HEX_TAG | JSON_THROW_ON_ERROR);

        return parent::__toString()."\nZiggy.canonicalLocale = {$locale};\n";
    }
}
