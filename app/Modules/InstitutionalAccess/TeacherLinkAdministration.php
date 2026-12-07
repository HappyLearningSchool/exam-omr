<?php

namespace App\Modules\InstitutionalAccess;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class TeacherLinkAdministration
{
    public const PERMISSION = 'teacher-links.manage';

    public function change(User $operator, string $userId, string $teacherId, array $evidence, bool $revoke): bool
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

        return DB::transaction(function () use ($operator, $userId, $teacherId, $evidence, $revoke): bool {
            $institution = Institution::where('code', config('cuaderno.institution_code'))->first();
            if (! $institution || (string) $operator->id === $userId
                || ! DB::table('institutional_permission_grants')
                    ->where('institution_id', $institution->id)
                    ->where('user_id', $operator->id)
                    ->where('permission', self::PERMISSION)
                    ->whereNull('revoked_at')->lockForUpdate()->first()) {
                throw new AuthorizationException;
            }

            $user = User::find($userId);
            if (! $user) {
                return false;
            }
            $link = TeacherLink::where('user_id', $user->id)->lockForUpdate()->first();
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
                $link = TeacherLink::create([
                    'institution_id' => $institution->id, 'user_id' => $user->id,
                    'external_teacher_id' => $teacherId, 'verified_at' => $now,
                ]);
            }

            DB::table('teacher_link_audits')->insert([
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
}
