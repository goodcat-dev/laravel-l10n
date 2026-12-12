<?php

namespace Goodcat\L10n\Ziggy\Output;

use Goodcat\L10n\Ziggy\LocalizedZiggy;
use Tighten\Ziggy\Output\Json as ZiggyJson;
use Tighten\Ziggy\Ziggy;

class Json extends ZiggyJson
{
    public function __construct(Ziggy $ziggy)
    {
        parent::__construct(new LocalizedZiggy($ziggy));
    }
}
