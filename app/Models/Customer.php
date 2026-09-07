<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'tbl_customers';

    protected $fillable = [
        'acct_group','company','pillar_id','bp_code','title','name','address','postal_code','tax_id',
        'payment_terms','payment_method','acct_at_customer','region','province','city_municipality',
        'sales_agent_code','sales_agent_name','contact_person','mobile_number','tel_number','email_address',
        'is_active','notes',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public static array $sortableFields = ['bp_code', 'name', 'pillar_id', 'city_municipality', 'payment_terms', 'sales_agent_name', 'is_active'];

    public function pillar() { return $this->belongsTo(Pillar::class, 'pillar_id'); }
    public function bookings() { return $this->hasMany(Booking::class); }

    public function pillarRelation()
    {
        return $this->belongsTo(Pillar::class, 'pillar_id');
    }

    public function getPillarAttribute(): ?string
    {
        return $this->pillarRelation?->pillar_number;
    }

    public function getPillarNameAttribute(): ?string
    {
        return $this->pillarRelation?->pillar_name;
    }

    public function getPillarLabelAttribute(): string
    {
        return $this->pillarRelation
            ? ($this->pillarRelation->pillar_name . ' (' . $this->pillarRelation->pillar_number . ')')
            : 'No Pillar';
    }

    public function shipToParties()
    {
        return $this->hasMany(Customer::class, 'acct_at_customer', 'bp_code')->where('acct_group', 'Ship-to Party');
    }
}
