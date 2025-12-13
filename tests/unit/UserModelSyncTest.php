<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use App\Models\UserModel;
use App\Models\TeacherModel;

// If the environment doesn't have sqlite3 (typical in some dev setups), skip these DB-heavy tests
if (!extension_loaded('sqlite3')) {
    final class UserModelSyncTest extends \PHPUnit\Framework\TestCase
    {
        public function testSkippedDueToMissingSqlite(): void
        {
            $this->markTestSkipped('sqlite3 extension not available in environment');
        }
    }
} else {
    /**
     * @internal
     */
    final class UserModelSyncTest extends CIUnitTestCase
    {
        use DatabaseTestTrait;

        protected $refresh = true; // refresh DB between tests

        public function testTeacherEmailIsSyncedWhenUserEmailChanges(): void
        {
            $teacherModel = new TeacherModel();
            $teacherId = $teacherModel->insert([
                'employee_id' => 'EMP100',
                'first_name' => 'Test',
                'last_name' => 'Teacher',
                'email' => 'teach@example.com',
                'department' => 'TestDept',
                'status' => 'active'
            ]);

            $userModel = new UserModel();
            $userId = $userModel->insert([
                'email' => 'teach@example.com',
                'password_hash' => password_hash('Password1!', PASSWORD_DEFAULT),
                'role' => 'teacher',
                'teacher_id' => $teacherId
            ]);

            $this->assertNotEmpty($userId);
            $this->assertNotEmpty($teacherId);

            $result = $userModel->syncTeacherEmail($userId, 'new-teach@example.com');
            $this->assertTrue($result);

            $teacher = $teacherModel->find($teacherId);
            $this->assertSame('new-teach@example.com', $teacher['email']);
        }

        public function testSyncAfterDirectUserDbUpdate(): void
        {
            $teacherModel = new TeacherModel();
            $teacherId = $teacherModel->insert([
                'employee_id' => 'EMP200',
                'first_name' => 'Direct',
                'last_name' => 'Update',
                'email' => 'direct@example.com',
                'department' => 'TestDept',
                'status' => 'active'
            ]);

            $userModel = new UserModel();
            $userId = $userModel->insert([
                'email' => 'direct@example.com',
                'password_hash' => password_hash('Password1!', PASSWORD_DEFAULT),
                'role' => 'teacher',
                'teacher_id' => $teacherId
            ]);

            // Simulate Users::update using direct DB builder (as Users::update does)
            $db = \Config\Database::connect();
            $builder = $db->table('users');
            $builder->where('id', $userId)->update(['email' => 'direct-new@example.com']);

            // Now call the sync helper which should detect teacher needs update and perform it
            $result = $userModel->syncTeacherEmail($userId, 'direct-new@example.com');
            $this->assertTrue($result);

            $teacher = $teacherModel->find($teacherId);
            $this->assertSame('direct-new@example.com', $teacher['email']);
        }

        public function testSyncPreventedWhenAnotherTeacherHasThatEmail(): void
        {
            $teacherModel = new TeacherModel();
            $t1 = $teacherModel->insert([
                'employee_id' => 'EMP101',
                'first_name' => 'A',
                'last_name' => 'One',
                'email' => 'a1@example.com',
                'department' => 'Test',
                'status' => 'active'
            ]);
            $t2 = $teacherModel->insert([
                'employee_id' => 'EMP102',
                'first_name' => 'B',
                'last_name' => 'Two',
                'email' => 'b2@example.com',
                'department' => 'Test',
                'status' => 'active'
            ]);

            $userModel = new UserModel();
            $u1 = $userModel->insert([
                'email' => 'a1@example.com',
                'password_hash' => password_hash('Password1!', PASSWORD_DEFAULT),
                'role' => 'teacher',
                'teacher_id' => $t1
            ]);

            // Attempt to change u1's email to b2@example.com, which is already used by t2
            $result = $userModel->syncTeacherEmail($u1, 'b2@example.com');
            $this->assertFalse($result);

            // Ensure teacher t1 email remains unchanged
            $t1Row = $teacherModel->find($t1);
            $this->assertSame('a1@example.com', $t1Row['email']);
        }
    }
}
