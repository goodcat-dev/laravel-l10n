<?php

namespace Goodcat\L10n\Ziggy\Output;

use Goodcat\L10n\Ziggy\LocalizedZiggy;
use Tighten\Ziggy\Output\Script as ZiggyScript;
use Tighten\Ziggy\Ziggy;

class Script extends ZiggyScript
{
    public function __construct(Ziggy $ziggy, string $function, string $nonce = '')
    {
        parent::__construct(new LocalizedZiggy($ziggy), $function, $nonce);
    }
}
