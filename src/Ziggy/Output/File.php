<?php

namespace Goodcat\L10n\Ziggy\Output;

use Goodcat\L10n\Ziggy\LocalizedZiggy;
use Tighten\Ziggy\Output\File as ZiggyFile;
use Tighten\Ziggy\Ziggy;

class File extends ZiggyFile
{
    public function __construct(Ziggy $ziggy)
    {
        parent::__construct(new LocalizedZiggy($ziggy));
    }
}
