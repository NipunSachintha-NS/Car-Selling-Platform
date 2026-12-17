<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    /** Paid, but the car had already been sold to someone else: staff must refund it. */
    public const STATUS_REFUND_DUE = 'refund_due';

    /** Paid, then reversed by the payer's bank. */
    public const STATUS_CHARGED_BACK = 'charged_back';

    /** An unpaid order holds its car for this long, so two buyers are not charged for one car. */
    public const HOLD_MINUTES = 15;

    protected $guarded = ['id'];

    protected $hidden = ['gateway_payload'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    /** Doubles as the key to the buyer's status page, so it must not be guessable. */
    public static function newOrderId(): string
    {
        return 'AM-'.Str::upper(Str::random(16));
    }

    /**
     * The signed-in buyer.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Vehicle, $this>
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
