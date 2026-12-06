<?php

namespace App\Services\Assessment;

use App\Models\Assessment;
use App\Models\Client;
use App\Models\User;

class VisitAssessor
{
    public function __construct(private BaseAssessorImpl $base) {}

    public function run(Client $client, array $trip, User $by, ?Assessment $parent = null, ?int $caseId = null): Assessment
    {
        return $this->base->runVisit($client, $trip, $by, $parent, $caseId);
    }
}
