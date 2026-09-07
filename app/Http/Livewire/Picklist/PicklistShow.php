<?php

namespace App\Http\Livewire\Picklist;

use App\Models\Picklist;
use App\Services\AuditLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PicklistShow extends Component
{
    public Picklist $picklist;

    // Active tab: 'details' | 'audit'
    public string $activeTab = 'details';

    // Audit trail
    public Collection $auditLogs;

    public function mount($id)
    {
        if (!Auth::check()) {
            abort(403, 'Unauthorized');
        }

        $this->picklist = Picklist::with([
            'booking.items.product',
            'items.product',
            // 'items.bookingItem.product',
            'creator',
        ])->findOrFail($id);

        $this->auditLogs = collect();

        AuditLog::picklist(
            picklistId:  $this->picklist->id,
            bookingId:   $this->picklist->booking_id,
            action:      'view_picklist',
            description: "Picklist {$this->picklist->picklist_number} viewed."
        );
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab;
        if ($tab === 'audit') {
            $this->loadAuditLogs();
        }
    }

    public function loadAuditLogs(): void
    {
        $this->auditLogs = AuditLog::forPicklist($this->picklist->id)
            ->map(function ($log) {
                $style = AuditLog::badgeStyle($log->action);
                return (object)[
                    'id'          => $log->id,
                    'action'      => $log->action,
                    'label'       => AuditLog::label($log->action),
                    'description' => $log->description,
                    'remarks'     => $log->remarks,
                    'performed_by_name' => $log->performed_by
                        ? (DB::table('tbl_users')->where('id', $log->performed_by)->value('name') ?? 'Unknown')
                        : 'System',
                    'created_at'  => \Carbon\Carbon::parse($log->created_at)->format('M d, Y h:i:s A'),
                    'badge_bg'    => $style['bg'],
                    'badge_color' => $style['color'],
                    'ip_address'  => $log->ip_address,
                ];
            });
    }

    public function printPicklist()
    {
        if (in_array($this->picklist->status, ['draft', 'pending'])) {
            $this->picklist->update([
                'status'     => 'printed',
                'printed_at' => now()
            ]);

            AuditLog::picklist(
                picklistId:  $this->picklist->id,
                bookingId:   $this->picklist->booking_id,
                action:      'print_picklist',
                description: "Picklist {$this->picklist->picklist_number} printed.",
                oldValues:   ['status' => 'draft'],
                newValues:   ['status' => 'printed']
            );
        }

        return redirect()->route('picklists.print', $this->picklist->id);
    }

    public function render()
    {
        return view('livewire.picklist.picklist-show')
            ->layout('layouts.app', ['title' => 'Picklist Details']);
    }
}
