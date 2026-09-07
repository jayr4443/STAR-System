<?php

namespace App\Http\Controllers\Api;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LdapRecord\Container;

class AuthController extends ApiController
{
    /**
     * POST /api/auth/login
     * Body: { "username": "...", "password": "..." }
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $key = 'login:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return $this->error("Too many login attempts. Retry in {$seconds}s.", 429);
        }

        $username = trim($request->username);
        $password = $request->password;

        // ===== LOCAL ADMIN BYPASS (NO LDAP) =====
        if ($username === 'admin') {
            $adminUser = User::where('username', 'admin')
                ->orWhere('email', 'admin@cobankiat.com.ph')
                ->first();
            
            if ($adminUser && password_verify($password, $adminUser->password)) {
                RateLimiter::clear($key);
                $adminUser->load('role');
                
                $adminUser->tokens()->delete();
                $token = $adminUser->createToken('api-token')->plainTextToken;
                
                return $this->success([
                    'token'      => $token,
                    'token_type' => 'Bearer',
                    'user'       => [
                        'id'         => $adminUser->id,
                        'name'       => $adminUser->name,
                        'username'   => $adminUser->username,
                        'email'      => $adminUser->email,
                        'role'       => $adminUser->role?->slug,
                        'role_label' => $adminUser->role?->name,
                        'is_admin'   => true,
                        'is_sales_admin'   => $adminUser->isSalesAdmin(),
                        'is_warehouse'     => $adminUser->isWarehouse(),
                        'is_dpc'           => $adminUser->isDpc(),
                        'is_finance'       => $adminUser->isFinance(),
                    ],
                ], 'Admin login successful.');
            } else {
                RateLimiter::hit($key, 60);
                return $this->error('Invalid admin credentials.', 401);
            }
        }
        // ===== END LOCAL ADMIN BYPASS =====

        // For non-admin users, try LDAP
        try {
            $connection = Container::getDefaultConnection();
            
            $dnFormats = [
                $username . '@cobankiat.com.ph',
                'CBKHI\\' . $username,
                $username,
            ];

            $authenticated = false;
            foreach ($dnFormats as $dn) {
                if ($connection->auth()->attempt($dn, $password)) {
                    $authenticated = true;
                    break;
                }
            }

            if (!$authenticated) {
                RateLimiter::hit($key, 60);
                return $this->error('Invalid username or password.', 401);
            }

            RateLimiter::clear($key);

            $user = User::firstOrCreate(
                ['email' => $username . '@cobankiat.com.ph'],
                [
                    'name'     => $username,
                    'username' => $username,
                    'password' => bcrypt(Str::random(32)),
                ]
            );

            if (!$user->role_id) {
                try {
                    $ldapUser = $user->getLdapUser();
                    if ($ldapUser) {
                        $roleName = $ldapUser->getAppRole();
                        $role     = Role::where('slug', $roleName)->first();
                        if ($role) {
                            $user->update(['role_id' => $role->id]);
                        }
                    }
                } catch (\Throwable $e) {
                    // ignore role mapping errors
                }
            }

            $user->load('role');

            $user->tokens()->delete();
            $token = $user->createToken('api-token')->plainTextToken;

            return $this->success([
                'token'      => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id'         => $adminUser->id,
                    'name'       => $adminUser->name,
                    'username'   => $adminUser->username,
                    'email'      => $adminUser->email,
                    'role'       => $adminUser->role?->slug,
                    'role_label' => $adminUser->role?->name,

                    'is_admin'       => $adminUser->role?->slug === 'admin',
                    'is_sales_admin' => $adminUser->role?->slug === 'sales_admin',
                    'is_warehouse'   => $adminUser->role?->slug === 'warehouse',
                    'is_dpc'         => $adminUser->role?->slug === 'dpc',
                    'is_finance'     => $adminUser->role?->slug === 'finance',
                    'is_industrial'  => $adminUser->role?->slug === 'industrial',
                    'is_fairbanks'   => $adminUser->role?->slug === 'fairbanks',
                    'is_projects'    => $adminUser->role?->slug === 'projects',
                    'is_service'     => $adminUser->role?->slug === 'service',
                    'is_new_market'  => $adminUser->role?->slug === 'new_market',
                    'is_web_sales'   => $adminUser->role?->slug === 'web_sales',
                    'is_cmcu'        => $adminUser->role?->slug === 'cmcu',
                ],
            ], 'Login successful.');

        } catch (\Throwable $e) {
            return $this->error('LDAP Error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return $this->success(null, 'Logged out successfully.');
    }

    /**
     * GET /api/auth/me
     */

    private function userPayload(User $user): array
    {
        return [
            'id'             => $user->id,
            'name'           => $user->name,
            'username'       => $user->username,
            'email'          => $user->email,
            'role'           => $user->role?->slug,
            'role_label'     => $user->role?->name,
            'is_admin'       => $user->isAdmin(),
            'is_sales_admin' => $user->isSalesAdmin(),
            'is_warehouse'   => $user->isWarehouse(),
            'is_dpc'         => $user->isDpc(),
            'is_finance'     => $user->isFinance(),
            'is_industrial'  => $user->isIndustrial(),
            'is_fairbanks'   => $user->isFairbanks(),
            'is_projects'    => $user->isProjects(),
            'is_service'     => $user->isService(),
            'is_new_market'  => $user->isNewMarket(),
            'is_web_sales'   => $user->isWebSales(),
            'is_cmcu'        => $user->isCmcu(),
        ];
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('role');

        return $this->success($this->userPayload($user));
    }
}