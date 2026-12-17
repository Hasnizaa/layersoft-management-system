<?php

namespace App\Services;

use App\Contracts\CalendarEventProvider;
use App\Models\User;
use App\Services\Calendar\CompanyEventProvider;
use App\Services\Calendar\LeaveEventProvider;
use App\Services\Calendar\ProjectTimelineProvider;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class CalendarService
{
    /**
     * @var list<CalendarEventProvider>
     */
    private array $providers;

    public function __construct()
    {
        // Providers are registered here so other modules can be added later.
        $this->providers = [
            new LeaveEventProvider(),
            new CompanyEventProvider(),
            new ProjectTimelineProvider(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function events(CarbonInterface $start, CarbonInterface $end, User $user): Collection
    {
        return collect($this->providers)
            ->flatMap(fn (CalendarEventProvider $provider) => $provider->events($start, $end, $user))
            ->values();
    }

    public function parseRange(string $start, string $end): array
    {
        return [Carbon::parse($start), Carbon::parse($end)];
    }
}
