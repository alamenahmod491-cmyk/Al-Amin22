<?php

namespace App\Events;

use App\Models\RequirementVersion;
use Illuminate\Foundation\Events\Dispatchable;

class RequirementPublished
{
    use Dispatchable;

    public function __construct(public RequirementVersion $version, public bool $important) {}
}
