<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Make the account with email francis.mcsweeney@yourlegalandcpaexpert.store
     * the super-admin (admin role = all Spatie permissions, same as Gerald W. Allen).
     *
     * IMPORTANT: this migration is keyed ONLY on the email address below. It never
     * looks up, touches, or modifies any user by name ("Francis" or otherwise), so an
     * existing user named Francis with a different email is left completely alone.
     *
     * Idempotent: safe to re-run. If the account already exists under this email it is
     * updated and (re)assigned the admin role; otherwise a new user is created with
     * this email. The Spatie permission cache is flushed so the role takes effect
     * immediately on login.
     *
     * @return void
     */
    public function up(): void
    {
        $email = 'francis.mcsweeney@yourlegalandcpaexpert.store';
        $tempPassword = 'TempPass123!';
        $pin = '1234';
        $now = now();

        // Key off the email ONLY — never by name.
        $userId = DB::table('users')->where('email', $email)->value('id');

        if (!$userId) {
            // Create the admin account under the given email.
            $userId = DB::table('users')->insertGetId([
                'name'             => 'Francis McSweeney',
                'email'            => $email,
                'password'         => password_hash($tempPassword, PASSWORD_BCRYPT),
                'phone'            => null,
                'address'          => null,
                'pin_hash'         => password_hash($pin, PASSWORD_BCRYPT),
                'is_temp_password' => 1,
                'is_first_login'   => 1,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        } else {
            // Refresh temp credentials on re-run so the account is always usable.
            // This updates whichever account owns this email, whatever its name.
            DB::table('users')->where('id', $userId)->update([
                'name'             => 'Francis McSweeney',
                'password'         => password_hash($tempPassword, PASSWORD_BCRYPT),
                'pin_hash'         => password_hash($pin, PASSWORD_BCRYPT),
                'is_temp_password' => 1,
                'is_first_login'   => 1,
                'updated_at'       => $now,
            ]);
        }

        // Always ensure the super-admin 'admin' role is assigned (same as Gerald).
        $roleId = DB::table('roles')->where('name', 'admin')->value('id');
        if ($roleId) {
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id'       => $roleId,
                'model_type'    => 'App\Models\User',
                'model_id'      => $userId,
            ]);
        }

        // Mirror Gerald's staff-detail skeleton (pay/billing details left blank
        // for Francis to complete in the portal).
        if (Schema::hasTable('staff_details')) {
            DB::table('staff_details')->insertOrIgnore([
                'user_id'       => $userId,
                'staff_id'      => null,
                'position'      => null,
                'hired_at'      => null,
                'is_active'     => 1,
                'hourly_rate'   => null,
                'next_pay_date' => null,
                'bonus'         => null,
                'debt'          => null,
                'reimbursement' => null,
                'payment_method'=> null,
                'pay_schedule'  => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        // Flush the Spatie permission cache so the newly-assigned role is visible
        // to $user->roles immediately (raw-DB inserts do not auto-flush it).
        try {
            app('cache')->store(config('permission.cache.store') ?? 'default')
                ->forget(config('permission.cache.key'));
        } catch (\Throwable $e) {}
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
        try {
            app('cache')->store(config('permission.cache.store') ?? 'default')
                ->forget(config('permission.cache.key'));
        } catch (\Throwable $e) {}
    }
};
