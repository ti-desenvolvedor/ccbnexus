<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ScopedAccessService;
use Illuminate\Console\Command;

class BackfillScopedRoleAssignments extends Command
{
    protected $signature = 'nexus:backfill-scoped-assignments';

    protected $description = 'Cria scoped_role_assignments a partir da home (regional/adm) e roles Spatie atuais';

    public function handle(ScopedAccessService $scoped): int
    {
        $count = 0;
        User::query()->where('is_super_admin', false)->orderBy('id')->each(function (User $user) use ($scoped, &$count) {
            if ($scoped->backfillFromUserHome($user)) {
                $count++;
            }
        });
        $this->info("Atribuições criadas: {$count}");

        return self::SUCCESS;
    }
}
