<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Document $doc): bool
    {
        if ($user->hasRole('admin')) return true;

        if ($user->hasRole('manager')) {
            return $doc->access_level === 'public'
                || ($doc->access_level === 'department' && $doc->department_id === $user->department_id)
                || ($doc->uploaded_by === $user->id); 
        }

        return $doc->access_level === 'public';
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['admin','manager']); 
    }

    public function update(User $user, Document $doc): bool
    {
        if ($user->hasRole('admin')) return true;

        if ($user->hasRole('manager')) {
            return $doc->uploaded_by === $user->id; 
        }

        return false;
    }

    public function delete(User $user, Document $doc): bool
    {
        if ($user->hasRole('admin')) return true;

        if ($user->hasRole('manager')) {
            return $doc->uploaded_by === $user->id; 
        }

        return false;
    }
}