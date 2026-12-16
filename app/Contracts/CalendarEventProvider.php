<?php

namespace App\Contracts;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface CalendarEventProvider
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function events(CarbonInterface $start, CarbonInterface $end, User $user): Collection;
}
