<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\Payment;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class WalletAccount
 * 
 * @property int $id
 * @property int $wallet_id
 * @property string $account_name
 * @property string $account_number
 * @property string|null $instructions
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Wallet $wallet
 * @property Collection|Payment[] $payments
 *
 * @package App\Models\Base
 */
class WalletAccount extends Model
{
    protected $table = 'wallet_accounts';

    protected $casts = [
        'wallet_id' => 'int',
        'sort_order' => 'int',
        'is_active' => 'bool'
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
