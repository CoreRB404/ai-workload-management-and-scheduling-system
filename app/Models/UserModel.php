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
}
