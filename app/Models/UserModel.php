<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['email', 'password_hash', 'role', 'teacher_id'];

    public function findByEmail($email)
    {
        return $this->where('email', $email)->first();
    }

    /**
     * Syncs the teacher's email when a user's email changes.
     * Returns true on success (or if no sync was necessary), false if a conflict prevented the teacher update.
     */
    public function syncTeacherEmail(int $userId, string $newEmail): bool
    {
        $user = $this->find($userId);
        if (! $user) return false;
        $teacherId = $user['teacher_id'] ?? null;
        if (empty($teacherId)) return true;

        $teacherModel = new \App\Models\TeacherModel();
        $teacher = $teacherModel->find($teacherId);
        if (! $teacher) return true;

        // If the teacher already has the target email, nothing to do
        $currentTeacherEmail = $teacher['email'] ?? null;
        if ($currentTeacherEmail === $newEmail) {
            return true;
        }

        // Prevent clobbering another teacher's email
        $existing = $teacherModel->where('email', $newEmail)->where('id !=', $teacherId)->first();
        if ($existing) {
            // Conflict: another teacher uses this email. Do not update teacher record.
            log_message('warning', "UserModel::syncTeacherEmail - teacher email conflict for user={$userId}, teacher={$teacherId}, email={$newEmail}");
            return false;
        }

        // Perform the update skipping model validation to avoid is_unique rule issues at model layer
        try {
            $teacherModel->skipValidation(true);
            $teacherModel->update($teacherId, ['email' => $newEmail]);
            log_message('info', "UserModel::syncTeacherEmail - updated teacher={$teacherId} email to {$newEmail} for user={$userId}");
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'UserModel::syncTeacherEmail exception: ' . $e->getMessage());
            return false;
        }
    }
}
