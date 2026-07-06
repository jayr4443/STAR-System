<?php

namespace App\Http\Controllers\AI;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Carbon\Carbon;

class AiBookingReportController extends Controller
{
    private function download($rows, array $headings, string $filename)
    {
        $export = new class($rows, $headings) implements FromCollection, WithHeadings, ShouldAutoSize {
            public function __construct(private $rows, private array $headings) {}
            public function collection() { return $this->rows; }
            public function headings(): array { return $this->headings; }
        };

        return Excel::download($export, $filename);
    }

    public function bookingsExcel(Request $request)
    {
        $from   = $request->query('from') ?: now()->startOfMonth()->toDateString();
        $to     = $request->query('to') ?: now()->endOfMonth()->toDateString();
        $status = $request->query('status');
        $pillar = $request->query('pillar');

        $rows = DB::table('v_booking_list_with_counts')
            ->when($from, fn($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('created_at', '<=', $to))
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($pillar, fn($q) => $q->where('pillar', $pillar))
            ->orderByDesc('created_at')
            ->get(['so_number','do_number','status','pillar','sold_to','sold_to_name','items_count','created_at'])
            ->map(fn($b) => [
                $b->so_number,
                $b->do_number,
                ucfirst(str_replace('_', ' ', $b->status)),
                $b->pillar,
                $b->sold_to,
                $b->sold_to_name,
                $b->items_count,
                optional(Carbon::parse($b->created_at))->format('Y-m-d H:i:s'),
            ]);

        return $this->download(
            $rows,
            ['SO Number', 'DO Number', 'Status', 'Pillar', 'Sold To', 'Sold To Name', 'Items', 'Created At'],
            'ai-booking-report-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function salesAnalyticsExcel(Request $request)
    {
        $year = (int) ($request->query('year') ?: now()->year);

        $rows = DB::table('tbl_bookings as b')
            ->leftJoin('tbl_booking_items as bi', 'bi.booking_id', '=', 'b.id')
            ->leftJoin('tbl_customers as c', 'c.id', '=', 'b.customer_id')
            ->where('b.status', 'completed')
            ->whereYear('b.updated_at', $year)
            ->groupBy('b.id', 'b.so_number', 'b.do_number', 'c.bp_code', 'c.name', 'b.updated_at')
            ->orderByDesc('b.updated_at')
            ->get([
                'b.so_number',
                'b.do_number',
                DB::raw('c.bp_code as sold_to'),
                DB::raw('c.name as sold_to_name'),
                DB::raw('COUNT(bi.id) as items_count'),
                DB::raw('COALESCE(SUM(bi.total_amount), 0) as total_amount'),
                'b.updated_at',
            ])
            ->map(fn($r) => [
                $r->so_number,
                $r->do_number,
                $r->sold_to,
                $r->sold_to_name,
                $r->items_count,
                (float) $r->total_amount,
                optional(Carbon::parse($r->updated_at))->format('Y-m-d H:i:s'),
            ]);

        return $this->download(
            $rows,
            ['SO Number', 'DO Number', 'Sold To Code', 'Sold To Name', 'Items', 'Total Amount', 'Completed At'],
            'sales-analytics-' . $year . '-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function picklistsExcel(Request $request)
    {
        $from   = $request->query('from');
        $to     = $request->query('to');
        $status = $request->query('status');

        $rows = DB::table('v_picklist_list')
            ->when($from, fn($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('created_at', '<=', $to))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->get(['picklist_number','do_number','so_number','sold_to','sold_to_name','item_count','status','created_at'])
            ->map(fn($p) => [
                $p->picklist_number,
                $p->do_number,
                $p->so_number,
                $p->sold_to,
                $p->sold_to_name,
                $p->item_count ?? 0,
                ucfirst(str_replace('_', ' ', $p->status)),
                optional(Carbon::parse($p->created_at))->format('Y-m-d H:i:s'),
            ]);

        return $this->download(
            $rows,
            ['Picklist Number','DO Number','SO Number','Sold To Code','Sold To Name','Items','Status','Created At'],
            'picklists-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function documentsExcel(Request $request)
    {
        $type   = $request->query('type');
        $status = $request->query('status');

        $rows = DB::table('tbl_delivery_documents')
            ->when($type, fn($q) => $q->where('type', $type))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->get(['document_number','type','so_number','do_number','sold_to','ship_to','total_amount','status','created_at'])
            ->map(fn($d) => [
                $d->document_number,
                $d->type,
                $d->so_number,
                $d->do_number,
                $d->sold_to,
                $d->ship_to,
                (float) $d->total_amount,
                ucfirst(str_replace('_', ' ', $d->status)),
                optional(Carbon::parse($d->created_at))->format('Y-m-d H:i:s'),
            ]);

        return $this->download(
            $rows,
            ['Document Number','Type','SO Number','DO Number','Sold To','Ship To','Total Amount','Status','Created At'],
            'documents-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function maintenanceProductsExcel(Request $request)
    {
        $rows = DB::table('tbl_products')
            ->orderBy('material_code')
            ->get(['material_code','material_description','brand','unit_of_measure','is_active','created_at'])
            ->map(fn($p) => [
                $p->material_code,
                $p->material_description,
                $p->brand,
                $p->unit_of_measure,
                $p->is_active ? 'Active' : 'Inactive',
                optional(Carbon::parse($p->created_at))->format('Y-m-d H:i:s'),
            ]);

        return $this->download(
            $rows,
            ['Material Code','Description','Brand','UOM','Status','Created At'],
            'maintenance-products-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function maintenancePricesExcel(Request $request)
    {
        $expiring = $request->boolean('expiring');

        $rows = DB::table('tbl_prices as pr')
            ->leftJoin('tbl_products as p', 'p.id', '=', 'pr.product_id')
            ->leftJoin('tbl_pillars as pl', 'pl.id', '=', 'pr.pillar_id')
            ->when($expiring, fn($q) => $q->whereDate('pr.valid_to', '>=', today())->whereDate('pr.valid_to', '<=', today()->addDays(30)))
            ->orderBy('pr.valid_to')
            ->get([
                DB::raw('p.material_code as material_code'),
                DB::raw('p.material_description as material_description'),
                DB::raw('pl.pillar_key as pillar'),
                'pr.price',
                'pr.valid_from',
                'pr.valid_to',
                'pr.is_active',
            ])
            ->map(fn($r) => [
                $r->material_code,
                $r->material_description,
                $r->pillar,
                (float) $r->price,
                $r->valid_from,
                $r->valid_to,
                $r->is_active ? 'Active' : 'Inactive',
            ]);

        return $this->download(
            $rows,
            ['Material Code','Description','Pillar','Price','Valid From','Valid To','Status'],
            ($expiring ? 'expiring-' : '') . 'maintenance-prices-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function maintenanceCustomersExcel(Request $request)
    {
        $pillar = $request->query('pillar');

        $rows = DB::table('tbl_customers as c')
            ->leftJoin('tbl_pillars as p', 'p.id', '=', 'c.pillar_id')
            ->when($pillar, fn($q) => $q->where('p.pillar_key', $pillar)->orWhere('p.pillar_number', $pillar))
            ->orderBy('c.name')
            ->get([
                'c.bp_code',
                'c.name',
                DB::raw('p.pillar_key as pillar'),
                'c.address',
                'c.is_active',
                'c.created_at',
            ])
            ->map(fn($c) => [
                $c->bp_code,
                $c->name,
                $c->pillar,
                $c->address,
                $c->is_active ? 'Active' : 'Inactive',
                optional(Carbon::parse($c->created_at))->format('Y-m-d H:i:s'),
            ]);

        return $this->download(
            $rows,
            ['BP Code','Customer Name','Pillar','Address','Status','Created At'],
            'maintenance-customers-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function maintenancePillarsExcel(Request $request)
    {
        $rows = DB::table('tbl_pillars as p')
            ->leftJoin('tbl_customers as c', 'c.pillar_id', '=', 'p.id')
            ->leftJoin('tbl_bookings as b', 'b.pillar_id', '=', 'p.id')
            ->groupBy('p.id', 'p.pillar_number', 'p.pillar_key', 'p.name', 'p.is_active', 'p.created_at')
            ->orderBy('p.pillar_number')
            ->get([
                'p.pillar_number',
                'p.pillar_key',
                'p.name',
                'p.is_active',
                DB::raw('COUNT(DISTINCT c.id) as customer_count'),
                DB::raw('COUNT(DISTINCT b.id) as booking_count'),
                'p.created_at',
            ])
            ->map(fn($p) => [
                $p->pillar_number,
                $p->pillar_key,
                $p->name,
                $p->is_active ? 'Active' : 'Inactive',
                $p->customer_count,
                $p->booking_count,
                optional(Carbon::parse($p->created_at))->format('Y-m-d H:i:s'),
            ]);

        return $this->download(
            $rows,
            ['Pillar Number','Pillar Key','Name','Status','Customers','Bookings','Created At'],
            'maintenance-pillars-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function maintenanceDiscountsExcel(Request $request)
    {
        $expiring = $request->boolean('expiring');

        $rows = DB::table('tbl_discounts as d')
            ->leftJoin('tbl_products as p', 'p.id', '=', 'd.product_id')
            ->leftJoin('tbl_pillars as pl', 'pl.id', '=', 'd.pillar_id')
            ->when($expiring, fn($q) => $q->whereDate('d.valid_to', '>=', today())->whereDate('d.valid_to', '<=', today()->addDays(30)))
            ->orderBy('d.valid_to')
            ->get([
                DB::raw('p.material_code as material_code'),
                DB::raw('p.material_description as material_description'),
                DB::raw('pl.pillar_key as pillar'),
                'd.discount_zds1',
                'd.discount_zds2',
                'd.discount_zds3',
                'd.valid_from',
                'd.valid_to',
                'd.is_active',
            ])
            ->map(fn($d) => [
                $d->material_code,
                $d->material_description,
                $d->pillar,
                (float) $d->discount_zds1,
                (float) $d->discount_zds2,
                (float) $d->discount_zds3,
                $d->valid_from,
                $d->valid_to,
                $d->is_active ? 'Active' : 'Inactive',
            ]);

        return $this->download(
            $rows,
            ['Material Code','Description','Pillar','ZDS1','ZDS2','ZDS3','Valid From','Valid To','Status'],
            ($expiring ? 'expiring-' : '') . 'maintenance-discounts-' . now()->format('Ymd-His') . '.xlsx'
        );
    }
}
