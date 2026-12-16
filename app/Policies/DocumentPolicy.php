<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccess('documents');
    }

    public function view(User $user, Document $document): bool
    {
        return $user->is_admin
            || ($user->canAccess('documents') && $document->created_by === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->canAccess('documents');
    }

    public function update(User $user, Document $document): bool
    {
        return $document->isDraft()
            && $document->is_latest
            && ($user->is_admin || ($user->canAccess('documents') && $document->created_by === $user->id));
    }

    public function issue(User $user, Document $document): bool
    {
        return $document->isDraft()
            && $document->is_latest
            && ($user->is_admin || ($user->canAccess('documents') && $document->created_by === $user->id));
    }

    public function revise(User $user, Document $document): bool
    {
        return $document->isIssued()
            && $document->is_latest
            && ($user->is_admin || ($user->canAccess('documents') && $document->created_by === $user->id));
    }

    public function void(User $user, Document $document): bool
    {
        return $user->is_admin
            && ! $document->isVoid()
            && $document->is_latest;
    }

    public function delete(User $user, Document $document): bool
    {
        return false;
    }
}
