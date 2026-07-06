<?php

namespace App\Http\Livewire\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Livewire\WithPagination;

class UserManagement extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $filterRole   = '';
    public string $filterStatus = '';

    public bool   $showModal  = false;
    public bool   $isEditing  = false;
    public ?int   $editUserId = null;   // ← single source of truth

    public string $form_name             = '';
    public string $form_email            = '';
    public string $form_username         = '';
    public string $form_password         = '';
    public string $form_password_confirm = '';
    public string $form_company          = '';
    public string $form_position         = '';
    public string $form_department       = '';
    public string $form_employee_id      = '';
    public string $form_role_id          = '';
    public bool   $form_is_active        = true;
    public array  $user_permissions      = [];

    public bool   $showDeactivateModal = false;
    public ?int   $deactivateUserId    = null;
    public string $deactivateUserName  = '';

    protected function rules(): array
    {
        $uniqueEmail    = $this->isEditing
            ? 'nullable|email|unique:tbl_users,email,' . $this->editUserId
            : 'nullable|email|unique:tbl_users,email';
        $uniqueUsername = $this->isEditing
            ? 'nullable|string|max:100|unique:tbl_users,username,' . $this->editUserId
            : 'nullable|string|max:100|unique:tbl_users,username';
        $passwordRule = $this->isEditing
            ? 'nullable|string|min:8|same:form_password_confirm'
            : 'required|string|min:8|same:form_password_confirm';

        return [
            'form_name'             => 'required|string|max:255',
            'form_email'            => $uniqueEmail,
            'form_username'         => $uniqueUsername,
            'form_password'         => $passwordRule,
            'form_password_confirm' => '',
            'form_role_id'          => 'required|exists:tbl_roles,id',
            'form_company'          => 'nullable|string|max:255',
            'form_position'         => 'nullable|string|max:255',
            'form_department'       => 'nullable|string|max:255',
            'form_employee_id'      => 'nullable|string|max:100',
        ];
    }

    protected array $validationAttributes = [
        'form_name'             => 'name',
        'form_email'            => 'email',
        'form_username'         => 'username',
        'form_password'         => 'password',
        'form_password_confirm' => 'password confirmation',
        'form_role_id'          => 'role',
    ];

    public function mount(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
    }

    public function updatedSearch(): void       { $this->resetPage(); }
    public function updatedFilterRole(): void   { $this->resetPage(); }
    public function updatedFilterStatus(): void { $this->resetPage(); }

    // ── Open create ──────────────────────────────────────────

    public function openCreate(): void
    {
        $this->resetForm();
        $this->isEditing  = false;
        $this->editUserId = null;
        $this->showModal  = true;
    }

    // ── Open edit ────────────────────────────────────────────

    public function openEdit(int $userId): void
    {
        $user = User::findOrFail($userId);

        // Block editing LDAP users via this modal
        if (!empty($user->guid)) {
            session()->flash('error', 'This users cannot be edited manually. Changes sync from our Active Directory.');
            return;
        }

        $this->resetForm();
        $this->isEditing             = true;
        $this->editUserId            = $user->id;
        $this->form_name             = $user->name;
        $this->form_email            = $user->email ?? '';
        $this->form_username         = $user->username ?? '';
        $this->form_company          = $user->company ?? '';
        $this->form_position         = $user->position ?? '';
        $this->form_department       = $user->department ?? '';
        $this->form_employee_id      = $user->employee_id ?? '';
        $this->form_role_id          = (string) ($user->role_id ?? '');
        $this->form_is_active        = (bool) $user->is_active;
        $this->form_password         = '';
        $this->form_password_confirm = '';
        $this->showModal             = true;
        $this->user_permissions      = $this->getUserPermissions($userId);
    }

    // ── Close modal ──────────────────────────────────────────

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
        $this->resetErrorBag();
    }

    // ── Save ─────────────────────────────────────────────────

    public function save(): void
    {
        $this->validate($this->rules());

        if ($this->isEditing) {
            $user = User::findOrFail($this->editUserId);

            // Double-check: never allow editing LDAP users through this form
            if (!empty($user->guid)) {
                session()->flash('error', 'LDAP users cannot be edited manually.');
                $this->closeModal();
                return;
            }

            $updateData = [
                'name'        => $this->form_name,
                'email'       => $this->form_email       ?: null,
                'username'    => $this->form_username    ?: null,
                'company'     => $this->form_company     ?: null,
                'position'    => $this->form_position    ?: null,
                'department'  => $this->form_department  ?: null,
                'employee_id' => $this->form_employee_id ?: null,
                'role_id'     => $this->form_role_id     ?: null,
                'is_active'   => $this->form_is_active,
            ];

            if ($this->form_password) {
                $updateData['password'] = Hash::make($this->form_password);
            }

            $user->update($updateData);
            session()->flash('success', 'User updated successfully.');

        } else {
            User::create([
                'name'        => $this->form_name,
                'email'       => $this->form_email       ?: null,
                'username'    => $this->form_username    ?: null,
                'company'     => $this->form_company     ?: null,
                'position'    => $this->form_position    ?: null,
                'department'  => $this->form_department  ?: null,
                'employee_id' => $this->form_employee_id ?: null,
                'role_id'     => $this->form_role_id     ?: null,
                'is_active'   => true,
                'password'    => Hash::make($this->form_password),
            ]);
            session()->flash('success', 'User created successfully.');
        }

        $this->closeModal();
        $this->resetPage();
    }

    // ── Toggle active ─────────────────────────────────────────

    public function confirmDeactivate(int $userId): void
    {
        if ($userId === Auth::id()) {
            session()->flash('error', 'You cannot deactivate your own account.');
            return;
        }
        $user = User::findOrFail($userId);
        $this->deactivateUserId    = $userId;
        $this->deactivateUserName  = $user->name;
        $this->showDeactivateModal = true;
    }

    public function toggleActive(): void
    {
        if (!$this->deactivateUserId) return;

        $user      = User::findOrFail($this->deactivateUserId);
        $newStatus = $user->is_active ? 0 : 1;
        $user->update(['is_active' => $newStatus]);
        $label = $newStatus ? 'activated' : 'deactivated';

        session()->flash('success', "User \"{$user->name}\" has been {$label}.");
        $this->showDeactivateModal = false;
        $this->deactivateUserId    = null;
    }

    public function closeDeactivateModal(): void
    {
        $this->showDeactivateModal = false;
        $this->deactivateUserId    = null;
    }

    // ── Helpers ───────────────────────────────────────────────

    private function getUserPermissions(int $userId): array
    {
        try {
            $results = DB::select('CALL sp_get_user_permissions(?)', [$userId]);
            return collect($results)->pluck('slug')->toArray();
        } catch (\Exception $e) {
            $user = User::with('role.permissions')->find($userId);
            return $user?->role?->permissions->pluck('slug')->toArray() ?? [];
        }
    }

    private function getRolePermissions(): array
    {
        try {
            return DB::table('v_role_permissions')
                ->orderBy('role_id')
                ->orderBy('permission_slug')
                ->get()
                ->groupBy('role_name')
                ->map(fn($g) => $g->pluck('permission_slug')->toArray())
                ->toArray();
        } catch (\Exception $e) {
            return Role::with('permissions')->get()
                ->mapWithKeys(fn($r) => [$r->name => $r->permissions->pluck('slug')->toArray()])
                ->toArray();
        }
    }

    // ── Reset form ────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->form_name             = '';
        $this->form_email            = '';
        $this->form_username         = '';
        $this->form_password         = '';
        $this->form_password_confirm = '';
        $this->form_company          = '';
        $this->form_position         = '';
        $this->form_department       = '';
        $this->form_employee_id      = '';
        $this->form_role_id          = '';
        $this->form_is_active        = true;
        $this->user_permissions      = [];
    }

    // ── Render ────────────────────────────────────────────────

    public function render()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        try {
            $users = DB::table('v_user_list')
                ->when($this->search, fn($q) => $q
                    ->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%')
                    ->orWhere('username', 'like', '%' . $this->search . '%')
                    ->orWhere('employee_id', 'like', '%' . $this->search . '%'))
                ->when($this->filterRole, fn($q) => $q->where('role_id', $this->filterRole))
                ->when($this->filterStatus !== '', fn($q) => $q->where('is_active', $this->filterStatus === '1' ? 1 : 0))
                ->orderBy('name')
                ->paginate(20);

            $users->getCollection()->transform(function ($user) {
                $role = isset($user->role_id) ? Role::find($user->role_id) : null;
                $user->role_name = $role?->name;
                $user->role_slug = $role?->slug;
                return $user;
            });

        } catch (\Exception $e) {
            $users = User::with('role')
                ->when($this->search, fn($q) => $q
                    ->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%')
                    ->orWhere('username', 'like', '%' . $this->search . '%')
                    ->orWhere('employee_id', 'like', '%' . $this->search . '%'))
                ->when($this->filterRole, fn($q) => $q->where('role_id', $this->filterRole))
                ->when($this->filterStatus !== '', fn($q) => $q->where('is_active', $this->filterStatus === '1' ? 1 : 0))
                ->orderBy('name')
                ->paginate(20);
        }

        return view('livewire.admin.user-management', [
            'users'           => $users,
            'roles'           => Role::orderBy('name')->get(),
            'rolePermissions' => $this->getRolePermissions(),
        ])->layout('layouts.app', ['title' => 'User Management']);
    }
}