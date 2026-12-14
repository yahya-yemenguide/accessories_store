<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models\Base;

use App\Models\WalletAccount;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Wallet
 * 
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $logo
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Collection|WalletAccount[] $wallet_accounts
 *
 * @package App\Models\Base
 */
class Wallet extends Model
{
    protected $table = 'wallets';

    protected $casts = [
        'sort_order' => 'int',
        'is_active' => 'bool'
    ];

    public function wallet_accounts()
    {
        return $this->hasMany(WalletAccount::class);
    }
}
