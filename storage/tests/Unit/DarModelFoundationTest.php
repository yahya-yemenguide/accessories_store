<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Notification;
use App\Models\Order;
use App\Models\VerificationCode;
use Illuminate\Contracts\Auth\Authenticatable;
use Tests\TestCase;

class DarModelFoundationTest extends TestCase
{
    public function test_models_have_expected_tables_and_protect_mass_assignment(): void
    {
        $models = [
            \App\Models\Advertisement::class => 'advertisements',
            \App\Models\AuditLog::class => 'audit_logs',
            \App\Models\AuthIdentity::class => 'auth_identities',
            \App\Models\Backup::class => 'backups',
            \App\Models\BusinessHour::class => 'business_hours',
            \App\Models\Cart::class => 'carts',
            \App\Models\CartItem::class => 'cart_items',
            \App\Models\Category::class => 'categories',
            \App\Models\ChatTemplate::class => 'chat_templates',
            \App\Models\Color::class => 'colors',
            \App\Models\ContentPage::class => 'content_pages',
            \App\Models\ContentPageBlock::class => 'content_page_blocks',
            \App\Models\ContentSection::class => 'content_sections',
            \App\Models\Conversation::class => 'conversations',
            \App\Models\ConversationParticipant::class => 'conversation_participants',
            \App\Models\CustomerAddress::class => 'customer_addresses',
            \App\Models\DeliveryArea::class => 'delivery_areas',
            \App\Models\DeliveryRegion::class => 'delivery_regions',
            \App\Models\ExchangeRate::class => 'exchange_rates',
            \App\Models\Favorite::class => 'favorites',
            \App\Models\InventoryMovement::class => 'inventory_movements',
            \App\Models\InventoryReservation::class => 'inventory_reservations',
            \App\Models\Invoice::class => 'invoices',
            \App\Models\Message::class => 'messages',
            \App\Models\MessageUserState::class => 'message_user_states',
            \App\Models\NavigationItem::class => 'navigation_items',
            \App\Models\NavigationMenu::class => 'navigation_menus',
            \App\Models\Notification::class => 'notifications',
            \App\Models\NotificationTemplate::class => 'notification_templates',
            \App\Models\Offer::class => 'offers',
            \App\Models\OfferCategory::class => 'offer_categories',
            \App\Models\OfferProduct::class => 'offer_products',
            \App\Models\OfferRedemption::class => 'offer_redemptions',
            \App\Models\Order::class => 'orders',
            \App\Models\OrderDiscount::class => 'order_discounts',
            \App\Models\OrderItem::class => 'order_items',
            \App\Models\OrderStatusHistory::class => 'order_status_history',
            \App\Models\Payment::class => 'payments',
            \App\Models\PaymentStatusHistory::class => 'payment_status_history',
            \App\Models\Permission::class => 'permissions',
            \App\Models\Product::class => 'products',
            \App\Models\ProductImage::class => 'product_images',
            \App\Models\ProductVariant::class => 'product_variants',
            \App\Models\Refund::class => 'refunds',
            \App\Models\ReturnRequest::class => 'return_requests',
            \App\Models\ReturnStatusHistory::class => 'return_status_history',
            \App\Models\Review::class => 'reviews',
            \App\Models\ReviewLike::class => 'review_likes',
            \App\Models\Role::class => 'roles',
            \App\Models\RolePermission::class => 'role_permissions',
            \App\Models\Size::class => 'sizes',
            \App\Models\Status::class => 'statuses',
            \App\Models\StatusGroup::class => 'status_groups',
            \App\Models\StatusTransition::class => 'status_transitions',
            \App\Models\StoreSetting::class => 'store_settings',
            \App\Models\SupportTicket::class => 'support_tickets',
            \App\Models\SupportTicketReply::class => 'support_ticket_replies',
            \App\Models\User::class => 'users',
            \App\Models\UserPreference::class => 'user_preferences',
            \App\Models\VerificationCode::class => 'verification_codes',
            \App\Models\Wallet::class => 'wallets',
            \App\Models\WalletAccount::class => 'wallet_accounts',
        ];
        foreach ($models as $class => $table) {
            $model = new $class;
            $this->assertSame($table, $model->getTable(), $class);
            $this->assertFalse($model->isFillable('id'), $class);
            if ($class !== User::class) {
                $this->assertSame([], $model->getFillable(), $class);
                $this->assertTrue($model->totallyGuarded(), $class);
            }
        }
    }

    public function test_decimal_and_json_casts_match_database_schema(): void
    {
        $models = [
            \App\Models\AuditLog::class => ['old_values' => 'array', 'new_values' => 'array'],
            \App\Models\ContentPageBlock::class => ['block_data' => 'array'],
            \App\Models\ContentSection::class => ['content_data' => 'array'],
            \App\Models\DeliveryArea::class => ['delivery_fee' => 'decimal:2'],
            \App\Models\DeliveryRegion::class => ['delivery_fee' => 'decimal:2'],
            \App\Models\ExchangeRate::class => ['rate' => 'decimal:8'],
            \App\Models\InventoryMovement::class => ['unit_cost' => 'decimal:2'],
            \App\Models\Invoice::class => ['subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'grand_total' => 'decimal:2', 'snapshot_data' => 'array'],
            \App\Models\Notification::class => ['data' => 'array'],
            \App\Models\NotificationTemplate::class => ['available_variables' => 'array'],
            \App\Models\Offer::class => ['discount_value' => 'decimal:2', 'minimum_order' => 'decimal:2', 'maximum_discount' => 'decimal:2', 'reward_value' => 'decimal:2', 'bundle_price' => 'decimal:2'],
            \App\Models\Order::class => ['exchange_rate_snapshot' => 'decimal:8', 'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'delivery_fee' => 'decimal:2', 'delivery_discount' => 'decimal:2', 'grand_total' => 'decimal:2', 'address_snapshot' => 'array'],
            \App\Models\OrderDiscount::class => ['discount_value' => 'decimal:2', 'discount_amount' => 'decimal:2', 'rule_snapshot' => 'array'],
            \App\Models\OrderItem::class => ['unit_cost' => 'decimal:2', 'unit_price' => 'decimal:2', 'discount_amount' => 'decimal:2', 'line_total' => 'decimal:2'],
            \App\Models\Payment::class => ['amount' => 'decimal:2', 'exchange_rate_snapshot' => 'decimal:8'],
            \App\Models\Product::class => ['cost_price' => 'decimal:2', 'selling_price' => 'decimal:2'],
            \App\Models\ProductVariant::class => ['cost_price' => 'decimal:2', 'selling_price' => 'decimal:2'],
            \App\Models\Refund::class => ['amount' => 'decimal:2'],
            \App\Models\ReturnRequest::class => ['replacement_unit_price' => 'decimal:2', 'replacement_unit_cost' => 'decimal:2', 'original_value' => 'decimal:2', 'price_difference' => 'decimal:2'],
            \App\Models\StatusTransition::class => ['condition_rules' => 'array'],
            \App\Models\StoreSetting::class => ['setting_value' => 'array'],
            \App\Models\UserPreference::class => ['notification_preferences' => 'array', 'interface_preferences' => 'array'],
        ];
        foreach ($models as $class => $expected) {
            $casts = (new $class)->getCasts();
            foreach ($expected as $key => $type) {
                $this->assertSame($type, $casts[$key] ?? null, $class.'::'.$key);
            }
        }
    }

    public function test_authentication_and_sensitive_attributes(): void
    {
        $user = new User;
        $this->assertInstanceOf(Authenticatable::class, $user);
        $this->assertSame('hashed', $user->getCasts()['password']);
        $this->assertFalse($user->isFillable('role_id'));
        $this->assertFalse($user->isFillable('status_id'));
        $this->assertFalse($user->isFillable('account_type'));
        $this->assertContains('password', $user->getHidden());
        $this->assertContains('code_hash', (new VerificationCode)->getHidden());
        $this->assertFalse((new Order)->isFillable('grand_total'));
        $notification = new Notification;
        $this->assertSame('string', $notification->getKeyType());
        $this->assertFalse($notification->getIncrementing());
        $this->assertSame('array', $notification->getCasts()['data']);
    }
}
