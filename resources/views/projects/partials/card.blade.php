@php
    $labels = $card->labels;
    $members = $card->members;
    $due = $card->due_at;
    $isDone = (bool) $card->is_done;
    $isOverdue = $card->isOverdue();
    $isDueSoon = $card->isDueSoon();
    $initials = fn($name) => collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->take(2)->map(fn($p)=>mb_strtoupper(mb_substr($p,0,1)))->implode('');
    $progress = $card->checklistProgress();
    $commentsCount = $card->comments_count ?? ($card->relationLoaded('comments') ? $card->comments->count() : 0);
    $attachmentsCount = $card->attachments_count ?? ($card->relationLoaded('attachments') ? $card->attachments->count() : 0);
    $memberIds = $members->pluck('id')->implode(',');
    $labelIds = $labels->pluck('id')->implode(',');
    $dueBucket = 'none';
    if ($due) {
        if ($isOverdue && ! $isDone) $dueBucket = 'overdue';
        elseif ($due->isSameWeek(now())) $dueBucket = 'week';
        else $dueBucket = 'upcoming';
    }
    $searchText = mb_strtolower($card->title.' '.($card->description ?? ''));
@endphp
<div class="board-card group cursor-pointer rounded-xl border border-gray-200 bg-white p-3 shadow-sm hover:border-gray-300 hover:shadow transition"
     data-card-id="{{ $card->id }}"
     data-list-id="{{ $card->board_list_id }}"
     data-title="{{ e(mb_strtolower($card->title)) }}"
     data-search="{{ e($searchText) }}"
     data-member-ids="{{ $memberIds }}"
     data-label-ids="{{ $labelIds }}"
     data-due-bucket="{{ $dueBucket }}"
     @click="openCard({{ $card->id }})">
    @if($labels->isNotEmpty())
        <div class="mb-2 flex flex-wrap gap-1 card-labels">
            @foreach($labels as $label)
                <span class="inline-flex h-2.5 min-w-[2.25rem] rounded-full px-1.5 ring-1 ring-black/5" style="background-color: {{ $label->colorHex() }}; color: {{ $label->textHex() }};" title="{{ $label->name }}"></span>
            @endforeach
        </div>
    @else
        <div class="mb-2 flex flex-wrap gap-1 card-labels hidden"></div>
    @endif

    <p class="text-sm font-medium text-gray-900 whitespace-pre-wrap break-words card-title">{{ $card->title }}</p>

    <div class="mt-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 flex-wrap text-[11px] text-muted">
            @if($due)
                @php
                    $badgeClass = $isDone ? 'bg-green-100 text-green-700' : ($isOverdue ? 'bg-red-100 text-red-700' : ($isDueSoon ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700'));
                @endphp
                <span class="card-due inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-medium {{ $badgeClass }}" data-done="{{ $isDone ? '1' : '0' }}" data-overdue="{{ $isOverdue ? '1' : '0' }}" data-soon="{{ $isDueSoon ? '1' : '0' }}">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <span class="card-due-text">{{ $due->format('d/m') }}</span>
                </span>
            @else
                <span class="card-due hidden"></span>
            @endif
            @if($progress['total'] > 0)
                <span class="card-checklist inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 {{ $progress['done'] === $progress['total'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}" title="{{ __('projects.checklist') }}">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <span class="card-checklist-text">{{ $progress['done'] }}/{{ $progress['total'] }}</span>
                </span>
            @else
                <span class="card-checklist hidden"></span>
            @endif
            @if($commentsCount > 0)
                <span class="card-comments inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 bg-gray-100 text-gray-700" title="{{ __('projects.comments') }}">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                    <span class="card-comments-text">{{ $commentsCount }}</span>
                </span>
            @else
                <span class="card-comments hidden"></span>
            @endif
            @if($attachmentsCount > 0)
                <span class="card-attachments inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 bg-gray-100 text-gray-700" title="{{ __('projects.attachments') }}">
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13"/></svg>
                    <span class="card-attachments-text">{{ $attachmentsCount }}</span>
                </span>
            @else
                <span class="card-attachments hidden"></span>
            @endif
        </div>
        <div class="flex -space-x-1.5 card-members {{ $members->isEmpty() ? 'hidden' : '' }}">
            @foreach($members->take(4) as $member)
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full border border-white bg-brand-100 text-[9px] font-bold text-brand-700" title="{{ $member->name }}">{{ $initials($member->name) }}</span>
            @endforeach
        </div>
    </div>
</div>
