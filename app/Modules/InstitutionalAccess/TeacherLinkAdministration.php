<?php

namespace App\Modules\InstitutionalAccess;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Validator;

final class TeacherLinkAdministration
{
    public const PERMISSION = 'teacher-links.manage';

    public function change(Connection $db, User $operator, string $userId, string $teacherId, array $evidence, bool $revoke): bool
    {
        $validation = Validator::make($evidence, [
            'official_record_reference' => 'required|string|max:200',
            'school_confirmation_reference' => 'required|string|max:200',
            'reason' => 'required|string|max:500',
        ]);
        if ($validation->fails() || ! preg_match('/\A[1-9][0-9]{0,39}\z/', $teacherId)
            || ! preg_match('/\A[1-9][0-9]*\z/', $userId) || filter_var($userId, FILTER_VALIDATE_INT) === false) {
            return false;
        }

        return $db->transaction(function () use ($db, $operator, $userId, $teacherId, $evidence, $revoke): bool {
            $institution = Institution::on($db->getName())->where('code', config('cuaderno.institution_code'))->first();
            if (! $institution || (string) $operator->id === $userId
                || ! $this->hasGrant($db, $institution->id, $operator->id)
                || ! User::on($db->getName())->find($operator->id)?->hasInstitutionalAccess()) {
                throw new AuthorizationException;
            }

            $user = User::on($db->getName())->find($userId);
            if (! $user || (! $revoke && ! $user->hasInstitutionalAccess())) {
                return false;
            }
            $link = TeacherLink::on($db->getName())->where('user_id', $user->id)->lockForUpdate()->first();
            $now = now();

            if ($revoke) {
                if (! $link || $link->institution_id !== $institution->id || $link->external_teacher_id !== $teacherId || $link->revoked_at) {
                    return false;
                }
                $link->update(['revoked_at' => $now]);
            } else {
                if ($link) {
                    return false;
                }
                $link = TeacherLink::on($db->getName())->create([
                    'institution_id' => $institution->id, 'user_id' => $user->id,
                    'external_teacher_id' => $teacherId, 'verified_at' => $now,
                ]);
            }

            $db->table('teacher_link_audits')->insert([
                'teacher_link_id' => $link->id,
                'operator_id' => $operator->id,
                'user_id' => $user->id,
                'institution_id' => $institution->id,
                'external_teacher_id' => $teacherId,
                'operation' => $revoke ? 'revoked' : 'created',
                'reason' => $evidence['reason'],
                'official_record_reference' => $evidence['official_record_reference'],
                'school_confirmation_reference' => $evidence['school_confirmation_reference'],
                'occurred_at' => $now,
            ]);

            return true;
        }, 3);
    }

    private function hasGrant(Connection $db, int $institution, int $operator): bool
    {
        if ($db->getDriverName() === 'pgsql') {
            return (bool) $db->scalar('select lock_teacher_link_grant(?, ?, ?)', [$institution, $operator, self::PERMISSION]);
        }

        return (bool) $db->table('institutional_permission_grants')
            ->where('institution_id', $institution)->where('user_id', $operator)
            ->where('permission', self::PERMISSION)->whereNull('revoked_at')->lockForUpdate()->first();
    }
}
