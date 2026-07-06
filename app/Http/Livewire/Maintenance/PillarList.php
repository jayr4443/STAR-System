<?php
namespace App\Http\Livewire\Maintenance;

use App\Models\Pillar;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class PillarList extends Component
{
    public string $search      = '';
    public bool   $showModal   = false;
    public bool   $isEditing   = false;
    public bool   $showDelete  = false;

    public ?int   $editId      = null;
    public ?int   $deleteId    = null;

    public string $pillar_number = '';
    public string $pillar_name   = '';
    public string $pillar_key    = '';
    public bool   $is_active     = true;
    public string $sort_order    = '0';

    protected function rules(): array
    {
        $uniqueNumber = $this->isEditing
            ? 'unique:tbl_pillars,pillar_number,' . $this->editId
            : 'unique:tbl_pillars,pillar_number';
        $uniqueKey = $this->isEditing
            ? 'unique:tbl_pillars,pillar_key,' . $this->editId
            : 'unique:tbl_pillars,pillar_key';

        return [
            'pillar_number' => "required|string|max:10|{$uniqueNumber}",
            'pillar_name'   => 'required|string|max:100',
            'pillar_key'    => "required|string|max:50|{$uniqueKey}|regex:/^[a-z0-9_]+$/",
            'sort_order'    => 'required|integer|min:0',
        ];
    }

    protected $messages = [
        'pillar_key.regex' => 'Key must be lowercase letters, numbers, and underscores only.',
    ];

    public function openAdd(): void
    {
        $this->resetForm();
        $this->isEditing = false;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $pillar = Pillar::findOrFail($id);
        $this->editId        = $pillar->id;
        $this->pillar_number = $pillar->pillar_number;
        $this->pillar_name   = $pillar->pillar_name;
        $this->pillar_key    = $pillar->pillar_key;
        $this->is_active     = $pillar->is_active;
        $this->sort_order    = (string)$pillar->sort_order;
        $this->isEditing     = true;
        $this->showModal     = true;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'pillar_number' => trim($this->pillar_number),
            'pillar_name'   => trim($this->pillar_name),
            'pillar_key'    => trim($this->pillar_key),
            'is_active'     => $this->is_active,
            'sort_order'    => (int)$this->sort_order,
        ];

        if ($this->isEditing && $this->editId) {
            $pillar = Pillar::findOrFail($this->editId);
            $oldValues = $pillar->getOriginal();
            $pillar->update($data);
            \App\Services\AuditLog::maintenance(Pillar::class, $pillar->id, 'update_pillar', 'Pillar updated: ' . $pillar->pillar_number, $oldValues, $pillar->fresh()->toArray());
            session()->flash('success', 'Pillar updated successfully.');
        } else {
            $pillar = Pillar::create($data);
            \App\Services\AuditLog::maintenance(Pillar::class, $pillar->id, 'create_pillar', 'Pillar created: ' . $pillar->pillar_number, [], $pillar->toArray());
            session()->flash('success', 'Pillar added successfully.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    // public function confirmDelete(int $id): void
    // {
    //     $this->deleteId   = $id;
    //     $this->showDelete = true;
    // }

    // public function deletePillar(): void
    // {
    //     $pillar = Pillar::findOrFail($this->deleteId);
    //     $oldValues = $pillar->toArray();
    //     $pillarNumber = $pillar->pillar_number;
    //     $pillar->update(['is_active' => false]);
    //     \App\Services\AuditLog::maintenance(Pillar::class, $this->deleteId, 'deactivate_pillar', "Pillar deactivated: {$pillarNumber}", $oldValues);
    //     $this->showDelete = false;
    //     $this->deleteId   = null;
    //     session()->flash('success', 'Pillar deleted successfully.');
    // }

    public function closeModal(): void
    {
        $this->showModal  = false;
        $this->showDelete = false;
        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $pillar = Pillar::findOrFail($id);
        $oldValues = $pillar->getOriginal();
        $pillar->update(['is_active' => !$pillar->is_active]);
        \App\Services\AuditLog::maintenance(Pillar::class, $pillar->id, 'toggle_pillar', 'Pillar status changed: ' . $pillar->pillar_number, $oldValues, $pillar->fresh()->toArray());
    }

    private function resetForm(): void
    {
        $this->editId        = null;
        $this->pillar_number = '';
        $this->pillar_name   = '';
        $this->pillar_key    = '';
        $this->is_active     = true;
        $this->sort_order    = '0';
        $this->resetErrorBag();
    }

    public function render()
    {
        abort_unless(Auth::user()->can('manage-maintenance'), 403);

        $pillars = Pillar::when($this->search, fn($q) =>
                $q->where('pillar_name', 'like', "%{$this->search}%")
                  ->orWhere('pillar_number', 'like', "%{$this->search}%")
                  ->orWhere('pillar_key', 'like', "%{$this->search}%"))
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->get();

        $deletePillar = $this->deleteId ? Pillar::find($this->deleteId) : null;

        return view('livewire.maintenance.pillar-list', compact('pillars', 'deletePillar'))
            ->layout('layouts.app', ['title' => 'Manage Pillars']);
    }
}
