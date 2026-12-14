<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Invoice
 * 
 * @property int $id
 * @property int $order_id
 * @property string $invoice_number
 * @property string $invoice_type
 * @property int|null $related_invoice_id
 * @property int|null $return_request_id
 * @property string $currency_code
 * @property float $subtotal
 * @property float $discount_total
 * @property float $delivery_fee
 * @property float $grand_total
 * @property string $snapshot_data
 * @property string|null $pdf_path
 * @property int|null $issued_by
 * @property Carbon $issued_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Order $order
 * @property ReturnRequest|null $return_request
 * @property \App\Models\Invoice|null $related_invoice
 * @property Collection|\App\Models\Invoice[] $invoices_where_related_invoice
 *
 * @package App\Models\Base
 */
class Invoice extends Model
{
    protected $table = 'invoices';

    protected $casts = [
        'order_id' => 'int',
        'related_invoice_id' => 'int',
        'return_request_id' => 'int',
        'subtotal' => 'float',
        'discount_total' => 'float',
        'delivery_fee' => 'float',
        'grand_total' => 'float',
        'issued_by' => 'int',
        'issued_at' => 'datetime'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function issued_by()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function return_request()
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function related_invoice()
    {
        return $this->belongsTo(\App\Models\Invoice::class, 'related_invoice_id');
    }

    public function invoices_where_related_invoice()
    {
        return $this->hasMany(\App\Models\Invoice::class, 'related_invoice_id');
    }
}
