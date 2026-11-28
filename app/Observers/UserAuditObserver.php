<?php

namespace App\Observers;

use App\Models\User;
use App\Support\SecurityLog;

/**
 * Auditoria de altas, cambios y bajas de usuarios (medicos y pacientes).
 * Registra que campos cambiaron, nunca sus valores.
 */
class UserAuditObserver
{
    public function created(User $user): void
    {
        SecurityLog::notice('admin.user.created', $this->target($user));
    }

    public function updated(User $user): void
    {
        $changed = array_values(array_diff(array_keys($user->getChanges()), ['updated_at', 'remember_token']));

        if ($changed === []) {
            return;
        }

        $event = in_array('password', $changed, true) ? 'admin.user.password_changed' : 'admin.user.updated';
        SecurityLog::notice($event, $this->target($user) + ['changed_fields' => implode(',', $changed)]);
    }

    public function deleted(User $user): void
    {
        SecurityLog::warning('admin.user.deleted', $this->target($user));
    }

    private function target(User $user): array
    {
        return [
            'target_user_id' => $user->id,
            'target_account' => $user->email,
            'target_role' => $user->role,
        ];
    }
}
