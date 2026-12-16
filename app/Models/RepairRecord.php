<?php

namespace App\Models;

use App\Concerns\BumpsSidebarBadges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RepairRecord extends Model
{
    use BumpsSidebarBadges;
    use SoftDeletes;

    public const STEPS = ['received' => 'Received', 'in_repair' => 'In repair', 'completed' => 'Completed'];

    protected $fillable = [
        'repair_no', 'customer_id', 'branch_id', 'user_id', 'created_by', 'status', 'payment_status',
        'date_received', 'estimated_completion', 'started_at', 'started_by', 'completed_by', 'date_completed', 'released_at', 'total_amount',
        'labor_cost', 'parts_deducted', 'warranty_until', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_received' => 'datetime',
            'started_at' => 'datetime',
            'estimated_completion' => 'date',
            'date_completed' => 'datetime',
            'released_at' => 'datetime',
            'warranty_until' => 'date',
            'total_amount' => 'decimal:2',
            'labor_cost' => 'decimal:2',
            'parts_deducted' => 'boolean',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function starter()
    {
        return $this->belongsTo(User::class, 'started_by')->withTrashed();
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by')->withTrashed();
    }

    /** Items that still have no price for their model (an employee saved it; the owner sets the price). */
    public function getUnpricedCountAttribute(): int
    {
        return $this->items->where('service_fee', '<=', 0)->filter(fn ($i) => ! $i->service?->isDiagnosis())->count();
    }

    public function items()
    {
        return $this->hasMany(RepairItem::class);
    }

    public function parts()
    {
        return $this->hasMany(RepairPart::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class)->latestOfMany();
    }

    public function references()
    {
        return $this->hasMany(PaymentReference::class);
    }

    public function cancellations()
    {
        return $this->hasMany(RepairCancellation::class);
    }

    /** Owner sees everything or the branch picked in the top bar; employees only their branch. */
    public function scopeForBranch($query, ?int $branchId)
    {
        return $branchId ? $query->where('branch_id', $branchId) : $query;
    }

    /** received | repair | unpaid | paid : one key used for labels and filters */
    public function getStageAttribute(): string
    {
        if ($this->status === 'completed') {
            return $this->payment_status === 'paid' ? 'paid' : 'unpaid';
        }

        return $this->status === 'in_repair' ? 'repair' : 'received';
    }

    public function getStatusLabelAttribute(): string
    {
        return ['received' => 'Received', 'repair' => 'In repair', 'unpaid' => 'Completed · Unpaid', 'paid' => 'Completed'][$this->stage];
    }

    /** 0..3 for the 4-step progress bar */
    public function getStepAttribute(): int
    {
        return ['received' => 0, 'repair' => 1, 'unpaid' => 2, 'paid' => 3][$this->stage];
    }

    public function getGadgetSummaryAttribute(): string
    {
        return $this->items->map(fn ($i) => $i->gadget?->name)->filter()->join(', ');
    }

    public function getServiceSummaryAttribute(): string
    {
        return $this->items->map(fn ($i) => $i->service?->service_name)->filter()->join(', ');
    }

    /** none | pending | active | expired */
    public function getWarrantyStateAttribute(): string
    {
        $days = (int) $this->items->max('warranty_days');
        if ($days === 0) {
            return 'none';
        }
        if ($this->payment_status !== 'paid' || ! $this->warranty_until) {
            return 'pending';
        }

        return $this->warranty_until->endOfDay()->isPast() ? 'expired' : 'active';
    }

    public function getWarrantyTextAttribute(): string
    {
        return match ($this->warranty_state) {
            'none' => 'No warranty',
            'pending' => 'Starts when paid',
            'active' => 'Until '.$this->warranty_until->format('M j, Y'),
            'expired' => 'Expired '.$this->warranty_until->format('M j, Y'),
        };
    }

    /** Total cost of the spare parts used in this repair. */
    public function getPartsCostAttribute(): float
    {
        return (float) $this->parts->sum(fn ($p) => ((float) $p->unit_cost) * $p->quantity);
    }

    /** Profit for this repair: revenue minus parts cost and labor cost. */
    public function getProfitAttribute(): float
    {
        return (float) $this->total_amount - $this->parts_cost - (float) $this->labor_cost;
    }

    /** True when the repair is past its promised (estimated) completion date and not yet completed. */
    public function getIsLateAttribute(): bool
    {
        return ! in_array($this->status, ['completed'], true)
            && $this->estimated_completion
            && $this->estimated_completion->isPast()
            && ! $this->estimated_completion->isToday();
    }

    /** total = service fees + parts */
    public function recalculate(): void
    {
        $this->total_amount = $this->items()->sum('service_fee') + $this->parts()->sum('subtotal');
        $this->save();
    }
}
