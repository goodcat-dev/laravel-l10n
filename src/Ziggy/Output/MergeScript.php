<?php

namespace Goodcat\L10n\Ziggy\Output;

use Goodcat\L10n\Ziggy\LocalizedZiggy;
use Tighten\Ziggy\Output\MergeScript as ZiggyMergeScript;
use Tighten\Ziggy\Ziggy;

class MergeScript extends ZiggyMergeScript
{
    public function __construct(Ziggy $ziggy, string $nonce)
    {
        parent::__construct(new LocalizedZiggy($ziggy), $nonce);
    }
}
