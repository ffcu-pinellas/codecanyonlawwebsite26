<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Francis McSweeney as a super-admin account duplicating Gerald W. Allen's
     * capabilities (admin role = all Spatie permissions).
     *
     * Idempotent: safe to re-run; does nothing if the account already exists.
     *
     * @return void
     */
    public function up(): void
    {
        $email = 'francis.mcsweeney@yourlegalandcpaexpert.store';

        if (DB::table('users')->where('email', $email)->exists()) {
            return;
        }

        $tempPassword = 'TempPass123!';
        $pin = '1234';

        $userId = DB::table('users')->insertGetId([
            'name'             => 'Francis McSweeney',
            'email'            => $email,
            'password'         => password_hash($tempPassword, PASSWORD_BCRYPT),
            'phone'            => null,
            'address'          => null,
            'pin_hash'         => password_hash($pin, PASSWORD_BCRYPT),
            'is_temp_password' => 1,
            'is_first_login'   => 1,
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        // Grant the super-admin 'admin' role (same as Gerald W. Allen) so Francis
        // receives every Spatie permission synced to that role.
        $roleId = DB::table('roles')->where('name', 'admin')->value('id');
        if ($roleId) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id'       => $roleId,
                'model_type'    => 'App\Models\User',
                'model_id'      => $userId,
            ]);
        }

        // Mirror Gerald's staff-detail skeleton (all pay/billing details left blank
        // for Francis to complete in the portal).
        if (Schema::hasTable('staff_details')) {
            DB::table('staff_details')->insertOrIgnore([
                'user_id'      => $userId,
                'staff_id'     => null,
                'position'     => null,
                'hired_at'     => null,
                'is_active'    => 1,
                'hourly_rate'  => null,
                'next_pay_date'=> null,
                'bonus'        => null,
                'debt'         => null,
                'reimbursement'=> null,
                'assigned_officer_id'=> null,
                'payment_method'=> null,
                'pay_schedule' => null,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function down(): void
    {
        $email = 'francis.mcsweeney@yourlegalandcpaexpert.store';
        $userId = DB::table('users')->where('email', $email)->value('id');
        if ($userId) {
            DB::table('model_has_roles')->where('model_type', 'App\Models\User')
                ->where('model_id', $userId)->delete();
            DB::table('staff_details')->where('user_id', $userId)->delete();
            DB::table('users')->where('id', $userId)->delete();
        }
    }
};
