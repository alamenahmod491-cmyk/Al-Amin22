<?php

namespace App\Services\Assessment;

use App\Models\Assessment;
use App\Models\Client;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentAssessor
{
    public function __construct(private BaseAssessorImpl $base) {}

    public function run(Client $client, array $prefs, User $by, ?Assessment $parent = null, ?int $caseId = null): Assessment
    {
        return $this->base->runStudent($client, $prefs, $by, $parent, $caseId);
    }
}
