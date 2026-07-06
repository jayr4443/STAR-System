<?php

namespace App\Http\Livewire\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;
use LdapRecord\Container;

class Login extends Component
{
    public string $username     = '';
    public string $password     = '';
    public bool   $remember     = false;
    public string $errorMessage = '';

    protected array $rules = [
        'username' => 'required|string',
        'password' => 'required|string',
    ];

    public function login(): void
    {
        $this->validate();
        $this->errorMessage = '';

        $key = 'login:' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $this->errorMessage = "Too many login attempts. Please try again in {$seconds} seconds.";
            return;
        }

        $login    = trim($this->username);
        $password = $this->password;
        $isEmail  = filter_var($login, FILTER_VALIDATE_EMAIL);
        $username = $isEmail ? Str::before($login, '@') : $login;
        $email    = $isEmail ? $login : $username . '@cobankiat.com.ph';

        if ($username === 'admin' || $email === 'admin@cobankiat.com.ph') {
            $this->loginLocalAdmin($username, $password, $key);
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | LOCAL tbl_users LOGIN FIRST
        |--------------------------------------------------------------------------
        | If user exists in tbl_users and password is correct,
        | login directly without LDAP.
        */
        $localUser = User::where('username', $username)
            ->orWhere('email', $email)
            ->first();

        if ($localUser && Hash::check($password, $localUser->password)) {
            RateLimiter::clear($key);

            Auth::login($localUser, $this->remember);
            session()->regenerate();

            $this->redirectBasedOnRole($localUser->fresh('role'));
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | LDAP LOGIN FALLBACK
        |--------------------------------------------------------------------------
        */
        try {
            $connection = Container::getDefaultConnection();

            $authenticated = false;
            $authedDn      = null;

            foreach ([$email, 'CBKHI\\' . $username, $username] as $dn) {
                if ($connection->auth()->attempt($dn, $password)) {
                    $authenticated = true;
                    $authedDn      = $dn;
                    break;
                }
            }

            if (!$authenticated) {
                RateLimiter::hit($key, 60);
                $this->errorMessage = 'Invalid username or password.';
                $this->password = '';
                return;
            }

            RateLimiter::clear($key);

            try {
                $connection->connect();
                $connection->auth()->bind($authedDn, $password);
            } catch (\Throwable $e) {
                // Non-fatal
            }

            $ldapUser = $this->findLdapUser($username, $email);

            $email      = $ldapUser?->getFirstAttribute('mail') ?: $email;
            $name       = $ldapUser?->getFirstAttribute('displayname')
                       ?: $ldapUser?->getFirstAttribute('cn')
                       ?: $username;
            $company    = $ldapUser?->getFirstAttribute('company')
                       ?: $ldapUser?->getFirstAttribute('o');
            $position   = $ldapUser?->getFirstAttribute('title')
                       ?: $ldapUser?->getFirstAttribute('description');
            $department = $ldapUser?->getFirstAttribute('department')
                       ?: $ldapUser?->getFirstAttribute('physicaldeliveryofficename');
            $employeeId = $ldapUser?->getFirstAttribute('employeeid');

            $roleId = null;

            if ($ldapUser) {
                try {
                    $roleSlug = $ldapUser->getAppRole();
                    $roleId   = Role::where('slug', $roleSlug)->value('id');
                } catch (\Throwable) {
                    $roleId = null;
                }
            }

            $existingUser = User::where('email', $email)
                ->orWhere('username', $username)
                ->first();

            $data = [
                'name'        => $name,
                'email'       => $email,
                'username'    => $username,
                'is_active'   => 1,
                'password'    => $existingUser?->password ?: Hash::make(Str::random(32)),
                'company'     => $company    ?: ($existingUser?->company),
                'position'    => $position   ?: ($existingUser?->position),
                'department'  => $department ?: ($existingUser?->department),
                'employee_id' => $employeeId ?: ($existingUser?->employee_id),
                'role_id'     => $roleId     ?: ($existingUser?->role_id),
            ];

            \Log::debug('LDAP LOGIN SYNC', [
                'username'   => $username,
                'company'    => $company,
                'position'   => $position,
                'department' => $department,
                'employeeId' => $employeeId,
                'data'       => $data,
            ]);

            if ($existingUser) {
                $existingUser->update($data);
                $user = $existingUser->fresh();
            } else {
                $user = User::create($data);
            }

            Auth::login($user, $this->remember);
            session()->regenerate();

            $this->redirectBasedOnRole($user->fresh('role'));

        } catch (\Throwable $e) {
            RateLimiter::hit($key, 60);
            $this->errorMessage = 'LDAP Error: ' . $e->getMessage();
            $this->password = '';
        }
    }

    private function findLdapUser(string $username, string $email): ?\App\Ldap\User
    {
        try {
            $safeUsername = $this->escapeLdapFilterValue($username);
            $safeEmail    = $this->escapeLdapFilterValue($email);

            $user = \App\Ldap\User::query()
                ->rawFilter("(|(sAMAccountName={$safeUsername})(mail={$safeEmail})(userPrincipalName={$safeEmail}))")
                ->first();

            if ($user) {
                \Log::debug('=== USER FOUND ===', $user->getAttributes());
            } else {
                \Log::debug('=== USER NOT FOUND ===', compact('username', 'email'));
            }

            return $user;

        } catch (\Throwable $e) {
            \Log::error('LDAP findLdapUser failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function escapeLdapFilterValue(string $value): string
    {
        return str_replace(
            ['\\', '*', '(', ')', "\x00"],
            ['\5c', '\2a', '\28', '\29', '\00'],
            $value
        );
    }

    private function loginLocalAdmin(string $username, string $password, string $key): void
    {
        $adminUser = User::where('username', $username)
            ->orWhere('email', 'admin@local.test')
            ->orWhere('email', 'admin@cobankiat.com.ph')
            ->first();

        if ($adminUser && Hash::check($password, $adminUser->password)) {
            RateLimiter::clear($key);

            Auth::login($adminUser, $this->remember);
            session()->regenerate();

            $this->redirectBasedOnRole($adminUser->fresh('role'));
            return;
        }

        RateLimiter::hit($key, 60);
        $this->errorMessage = 'Invalid admin credentials.';
        $this->password = '';
    }

    private function redirectBasedOnRole(User $user): void
    {
        if ($user->isAdmin()) {
            redirect()->route('bookings.index');
        } elseif ($user->isSalesAdmin()) {
            redirect()->route('bookings.index');
        } elseif ($user->isWarehouse()) {
            redirect()->route('warehouse.queue');
        } elseif ($user->isDpc()) {
            redirect()->route('picklists.index');
        } elseif ($user->isFinance()) {
            redirect()->route('bookings.index');
        } elseif ($user->isIndustrial()) {
            redirect()->route('bookings.index');
        } elseif ($user->isFairbanks()) {
            redirect()->route('bookings.index');
        } elseif ($user->isProjects()) {
            redirect()->route('bookings.index');
        } elseif ($user->isService()) {
            redirect()->route('bookings.index');
        } elseif ($user->isNewMarket()) {
            redirect()->route('bookings.index');
        } elseif ($user->isWebSales()) {
            redirect()->route('bookings.index');
        } elseif ($user->isCmcu()) {
            redirect()->route('aging.index');
        } else {
            redirect()->route('dashboard');
        }
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('layouts.guest');
    }
}