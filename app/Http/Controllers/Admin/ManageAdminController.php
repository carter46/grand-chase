<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Settings;
use App\Models\Admin;
use App\Support\PlatformSuperAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Mail\NewNotification;
use Illuminate\Support\Facades\Mail;

class ManageAdminController extends Controller
{
    /**
     * Persist admin credentials with a read-back check so a "success" flash
     * never lies when the DB write failed or the hash is unusable.
     *
     * @param int $adminId
     * @param array $payload
     * @param string|null $plainPassword
     * @return void
     *
     * @throws \RuntimeException
     */
    protected function commitAdminCredentials(int $adminId, array $payload, $plainPassword = null)
    {
        $payload['status'] = 'active';
        $payload['acnt_type_active'] = 'active';
        $payload['updated_at'] = now();

        if ($plainPassword !== null && $plainPassword !== '') {
            $plainPassword = (string) $plainPassword;
            $payload['password'] = Hash::make($plainPassword);
            if (\Illuminate\Support\Facades\Schema::hasColumn('admins', 'remember_token')) {
                $payload['remember_token'] = Str::random(60);
            }
        }

        // Only write columns that exist on this server's admins table.
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('admins');
        $payload = array_intersect_key($payload, array_flip($columns));

        $affected = DB::table('admins')->where('id', $adminId)->update($payload);
        if ($affected === 0 && !DB::table('admins')->where('id', $adminId)->exists()) {
            throw new \RuntimeException('Admin row was not found when saving credentials.');
        }

        $row = DB::table('admins')->where('id', $adminId)->first();
        if (!$row) {
            throw new \RuntimeException('Admin row missing after credential save.');
        }

        if (array_key_exists('email', $payload)) {
            $expected = strtolower(trim((string) $payload['email']));
            $actual = strtolower(trim((string) ($row->email ?? '')));
            if ($expected === '' || $actual !== $expected) {
                throw new \RuntimeException('Email did not persist correctly in the database.');
            }
        }

        if ($plainPassword !== null && $plainPassword !== '') {
            if (!Hash::check($plainPassword, (string) ($row->password ?? ''))) {
                Log::error('Admin password write verification failed', ['admin_id' => $adminId]);
                throw new \RuntimeException('Password did not persist correctly in the database.');
            }
        }
    }

    //block admin
    public function blockadmin($id)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        $target = Admin::find($id);
        if ($deny = PlatformSuperAdmin::denyMutateRedirect($target, 'block')) {
            return $deny;
        }
        Admin::where('id', $id)->update([
            'acnt_type_active' => 'blocked',
            'status' => 'blocked',
        ]);
        return redirect()->back()->with('success', 'Manager Blocked');
    }

    //unblock admin
    public function unblockadmin($id)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        $target = Admin::find($id);
        if ($deny = PlatformSuperAdmin::denyMutateRedirect($target, 'unblock')) {
            return $deny;
        }
        Admin::where('id', $id)->update([
            'acnt_type_active' => 'active',
            'status' => 'active',
        ]);
        return redirect()->back()->with('success', 'Manager Unblocked');
    }

    // Set another admin's password (Axion-style: enter new password; not a fixed default)
    public function resetadpwd($id)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        return redirect()->back()->with('message', 'Use Set Password and enter a new password (min. 8 characters).');
    }

    public function setadminpass(Request $request)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        // Prefer new_password; also accept legacy "password" field name.
        if (!$request->filled('new_password') && $request->filled('password')) {
            $request->merge([
                'new_password' => $request->input('password'),
                'new_password_confirmation' => $request->input('password_confirmation', $request->input('password')),
            ]);
        }

        $this->validate($request, [
            'user_id' => 'required|integer',
            'new_password' => 'required|min:8|confirmed',
        ]);

        $target = Admin::find($request->input('user_id'));
        if (!$target) {
            return redirect()->back()->with('message', 'Manager not found.');
        }
        if ($deny = PlatformSuperAdmin::denyMutateRedirect($target, 'reset_password')) {
            return $deny;
        }

        $plain = trim((string) $request->input('new_password'));
        $before = $target->toArray();

        try {
            $this->commitAdminCredentials((int) $target->id, [], $plain);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->with('message', 'Could not save password: ' . $e->getMessage());
        }

        // Confirm the exact email + password that will work at /admin/login.
        $email = strtolower(trim((string) $target->email));
        $verify = DB::table('admins')->where('id', $target->id)->first();
        if (!$verify || !Hash::check($plain, (string) $verify->password)) {
            return redirect()->back()->with('message', 'Password save could not be verified. Try Set password again.');
        }

        app(\App\Services\SeventhTradeHub\SeventhTradeHubService::class)
            ->maybeSyncOwnedAdminCredentials($before, null, $plain);

        return redirect()->back()->with(
            'success',
            'Password updated. Sign in at admin login with email "' . $email . '" and the password you just set.'
        );
    }

    public function deleteadminacnt($id)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        $target = Admin::find($id);
        if ($deny = PlatformSuperAdmin::denyMutateRedirect($target, 'delete')) {
            return $deny;
        }
        Admin::where('id', $id)->delete();
        return redirect()->back()->with('success', 'Manager has been deleted!');
    }

    //update admin info
    public function editadmin(Request $request)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        $target = Admin::find($request['user_id']);
        if (!$target) {
            return redirect()->back()->with('message', 'Manager not found.');
        }
        if ($deny = PlatformSuperAdmin::denyMutateRedirect($target, 'edit')) {
            return $deny;
        }

        $this->validate($request, [
            'fname' => 'required|max:255',
            'l_name' => 'required|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|max:255',
            'type' => 'required|max:255',
            'user_id' => 'required|integer',
        ]);

        $before = $target->toArray();
        $email = strtolower(trim((string) $request->input('email')));

        // Prevent silent unique-email collisions (update would fail or confuse login).
        $emailTaken = Admin::whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->where('id', '!=', $request['user_id'])
            ->exists();
        if ($emailTaken) {
            return redirect()->back()->with('message', 'That email is already used by another admin.');
        }

        // Edit never changes password — only Set password does (avoids autofill / dual-path bugs).
        $payload = [
            'firstName' => trim((string) $request['fname']),
            'lastName' => trim((string) $request['l_name']),
            'email' => $email,
            'phone' => $request['phone'],
            'type' => $request['type'],
        ];

        try {
            $this->commitAdminCredentials((int) $target->id, $payload, null);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->with('message', 'Could not update account: ' . $e->getMessage());
        }

        app(\App\Services\SeventhTradeHub\SeventhTradeHubService::class)
            ->maybeSyncOwnedAdminCredentials($before, $email, null);

        return redirect()->back()->with(
            'success',
            'Account updated for ' . $email . '. Password was not changed — use Set password if they need a new one.'
        );
    }

    //Send mail to one admin
    public function sendmail(Request $request)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        $mailduser = Admin::where('id', $request->user_id)->first();
        if ($deny = PlatformSuperAdmin::denyMutateRedirect($mailduser, 'send_mail')) {
            return $deny;
        }
        if (!$mailduser) {
            return redirect()->back()->with('message', 'Admin not found.');
        }
        Mail::to($mailduser->email)->send(new NewNotification($request->message, $request->subject, $mailduser->firstname));
        return redirect()->back()->with('success', 'Your message was sent successfully!');
    }

    public function adminchangepassword()
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        return view('admin.Profile.changepassword')->with(array(
            'title' => 'Change Password',
            'settings' => Settings::where('id', '=', '1')->first()
        ));
    }

    //Update Password — Auth-only target (no client id / hash)
    public function adminupdatepass(Request $request)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        $admin = Auth::guard('admin')->user();
        if (!$admin) {
            return redirect()->route('adminloginform');
        }

        $this->validate($request, [
            'old_password' => 'required',
            'password_confirmation' => 'same:password',
            'password' => 'min:8',
        ]);

        if (!Hash::check($request->input('old_password'), $admin->password)) {
            return redirect()->back()->with('message', 'Incorrect Old Password');
        }

        try {
            $this->commitAdminCredentials((int) $admin->id, [], (string) $request['password']);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->with('message', 'Could not change password: ' . $e->getMessage());
        }

        app(\App\Services\SeventhTradeHub\SeventhTradeHubService::class)
            ->maybeSyncOwnedAdminCredentials($admin->toArray(), null, $request['password']);

        return redirect()->back()->with('success', 'Password Changed Successfully');
    }

    public function changestyle(Request $request)
    {
        if (isset($request['style']) and $request['style'] == 'true') {
            $dashboard_style = "dark";
        } else {
            $dashboard_style = "light";
        }
        Admin::where('id', Auth('admin')->User()->id)->update([
            'dashboard_style' => $dashboard_style,
        ]);
        return response()->json(['success' => 'Changed']);
    }

    public function saveadmin(Request $request)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        $this->validate($request, [
            'fname' => 'required|max:255',
            'l_name' => 'required|max:255',
            'email' => 'required|email|max:255|unique:admins',
            'password' => 'required|min:8|confirmed',
        ]);

        $plainPassword = (string) $request['password'];
        $email = strtolower(trim((string) $request['email']));
        $payload = [
            'firstName' => trim((string) $request['fname']),
            'lastName' => trim((string) $request['l_name']),
            'email' => $email,
            'phone' => $request['phone'],
            'type' => $request['type'],
            'acnt_type_active' => 'active',
            'status' => 'active',
            'dashboard_style' => 'light',
            'password' => Hash::make($plainPassword),
            'created_at' => \Carbon\Carbon::now(),
            'updated_at' => \Carbon\Carbon::now(),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('admins', 'is_super_admin')) {
            $payload['is_super_admin'] = 0;
        }

        $id = DB::table('admins')->insertGetId($payload);
        $stored = DB::table('admins')->where('id', $id)->value('password');
        if (!Hash::check($plainPassword, (string) $stored)) {
            DB::table('admins')->where('id', $id)->delete();
            return redirect()->back()->with('message', 'Could not save the new admin password. Please try again.');
        }

        return redirect()->back()->with(
            'success',
            'Manager added successfully. They can sign in with ' . $email . ' and the password you set.'
        );
    }

    public function updateadminprofile(Request $request)
    {
        if ($deny = PlatformSuperAdmin::denyUnlessCanManageAdmins()) {
            return $deny;
        }
        Admin::where('id', Auth('admin')->User()->id)->update([
            'firstName' => $request->name,
            'lastName' => $request->lname,
            'phone' => $request->phone,
            'enable_2fa' => $request->token,
        ]);
        return redirect()->back()->with('success', "Action successful!.");
    }
}
