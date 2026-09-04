<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\TalentPoolEntry;
use App\Models\User;
use App\Policies\Concerns\ScopesEmployerAccess;

class TalentPoolEntryPolicy
{
    use ScopesEmployerAccess;

    public function view(User $user, TalentPoolEntry $entry): bool
    {
        return $this->allows($user, $entry->employer_id, Permission::ViewTalentPool);
    }

    public function delete(User $user, TalentPoolEntry $entry): bool
    {
        return $this->allows($user, $entry->employer_id, Permission::ManageTalentPool);
    }
}
