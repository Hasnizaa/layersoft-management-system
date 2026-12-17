<?php

namespace App\Console\Commands;

use App\Models\Board;
use App\Models\BoardMilestone;
use App\Models\Card;
use App\Models\User;
use App\Notifications\CardDueSoonNotification;
use App\Notifications\CardOverdueNotification;
use App\Notifications\ProjectDeadlineNotification;
use App\Notifications\ProjectMilestoneNotification;
use Illuminate\Console\Command;

class NotifyProjectDueCards extends Command
{
    protected $signature = 'projects:notify-due';
    protected $description = 'Notify project card members, milestone owners, and project members about due-soon and overdue phases (once per phase).';

    public function handle(): int
    {
        $now = now();
        $sent = 0;
        $sent += $this->notifyCards($now);
        $sent += $this->notifyMilestones($now);
        $sent += $this->notifyProjects($now);

        $this->info("Project due notifications processed. Sent: {$sent}.");
        return self::SUCCESS;
    }

    private function notifyCards($now): int
    {
        $soonCutoff = $now->copy()->addDay();
        $cards = Card::query()
            ->with(['members', 'boardList.board'])
            ->where('is_done', false)
            ->where('is_archived', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<=', $soonCutoff)
            ->whereHas('boardList.board', fn ($q) => $q->where('is_archived', false))
            ->get();

        $sent = 0;
        foreach ($cards as $card) {
            $phase = $card->due_at->isPast() ? 'overdue' : 'due_soon';
            foreach ($card->members as $member) {
                if (! $member->is_active) {
                    continue;
                }
                if ($this->alreadySent($member, $phase === 'overdue' ? CardOverdueNotification::class : CardDueSoonNotification::class, 'card_id', $card->id, $phase)) {
                    continue;
                }
                $notification = $phase === 'overdue' ? new CardOverdueNotification($card) : new CardDueSoonNotification($card);
                $member->notify($notification);
                $sent++;
            }
        }
        return $sent;
    }

    private function notifyMilestones($now): int
    {
        $milestones = BoardMilestone::query()
            ->with('board.members')
            ->where('is_done', false)
            ->whereDate('due_date', '<=', $now->copy()->addDays(3)->toDateString())
            ->whereHas('board', fn ($q) => $q->where('is_archived', false))
            ->get();

        $sent = 0;
        foreach ($milestones as $milestone) {
            $phase = $milestone->due_date->lt($now->copy()->startOfDay()) ? 'overdue' : 'due_soon';
            foreach ($this->boardRecipients($milestone->board, true) as $recipient) {
                if ($this->alreadySent($recipient, ProjectMilestoneNotification::class, 'milestone_id', $milestone->id, $phase)) {
                    continue;
                }
                $notification = new ProjectMilestoneNotification($milestone, $phase);
                $recipient->notify($notification);
                $sent++;
            }
        }
        return $sent;
    }

    private function notifyProjects($now): int
    {
        $boards = Board::query()
            ->with('members')
            ->where('is_archived', false)
            ->where('status', '!=', 'completed')
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<=', $now->copy()->addDays(7)->toDateString())
            ->get();

        $sent = 0;
        foreach ($boards as $board) {
            $phase = $board->end_date->lt($now->copy()->startOfDay()) ? 'overdue' : 'due_soon';
            foreach ($this->boardRecipients($board, true) as $recipient) {
                if ($this->alreadySent($recipient, ProjectDeadlineNotification::class, 'board_deadline_id', $board->id, $phase)) {
                    continue;
                }
                $notification = new ProjectDeadlineNotification($board, $phase);
                $recipient->notify($notification);
                $sent++;
            }
        }
        return $sent;
    }

    /**
     * Board members receive all project reminders. Milestone and project
     * reminders also go to the owner and active administrators.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function boardRecipients(Board $board, bool $includeOwnerAndAdmins = false)
    {
        $members = $board->relationLoaded('members') ? $board->members : $board->members()->get();
        $recipients = $members->filter(fn (User $user) => $user->is_active);

        if ($includeOwnerAndAdmins) {
            $owner = $board->relationLoaded('owner') ? $board->owner : $board->owner()->first();
            if ($owner && $owner->is_active) {
                $recipients->push($owner);
            }

            foreach (User::query()->where('is_admin', true)->where('is_active', true)->get() as $admin) {
                $recipients->push($admin);
            }
        }

        return $recipients->unique('id')->values();
    }

    private function alreadySent(User $user, string $type, string $key, int $id, string $phase): bool
    {
        return $user->notifications()
            ->where('type', $type)
            ->where('data->'.$key, $id)
            ->where('data->phase', $phase)
            ->exists();
    }
}
