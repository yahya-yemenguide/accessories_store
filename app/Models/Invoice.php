<?php

namespace App\Models;

use App\Models\Base\Invoice as BaseInvoice;

class Invoice extends BaseInvoice
{
	protected $fillable = [
		'order_id',
		'invoice_number',
		'invoice_type',
		'related_invoice_id',
		'return_request_id',
		'currency_code',
		'subtotal',
		'discount_total',
		'delivery_fee',
		'grand_total',
		'snapshot_data',
		'pdf_path',
		'issued_by',
		'issued_at'
	];
}
