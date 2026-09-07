<?php

namespace App\Http\Livewire\Replacement;

use App\Http\Livewire\Booking\CreateSalesDocument;
class CreateReplacement extends CreateSalesDocument
{
    public string $workflowMode = 'replacement';
    public string $order_type = 'ZSER';

    public function mount(): void
    {
        parent::mount();
        $this->workflowMode = 'replacement';
        $this->order_type = 'ZSER';
    }
}
