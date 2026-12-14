<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    // Do not mass assign role, account type, status or administrative fields.
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = [
        'password', 'remember_token', 'suspension_reason', 'employee_notes',
        'must_change_password',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'hire_date' => 'date',
            'role_id' => 'integer',
            'status_id' => 'integer',
        ];
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id', 'id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    public function advertisementsByCreatedBy()
    {
        return $this->hasMany(Advertisement::class, 'created_by', 'id');
    }

    public function auditLogsByActor()
    {
        return $this->hasMany(AuditLog::class, 'actor_id', 'id');
    }

    public function authIdentities()
    {
        return $this->hasMany(AuthIdentity::class, 'user_id', 'id');
    }

    public function backupsByCreatedBy()
    {
        return $this->hasMany(Backup::class, 'created_by', 'id');
    }

    public function carts()
    {
        return $this->hasMany(Cart::class, 'user_id', 'id');
    }

    public function categoriesByCreatedBy()
    {
        return $this->hasMany(Category::class, 'created_by', 'id');
    }

    public function chatTemplatesByCreatedBy()
    {
        return $this->hasMany(ChatTemplate::class, 'created_by', 'id');
    }

    public function contentPagesByUpdatedBy()
    {
        return $this->hasMany(ContentPage::class, 'updated_by', 'id');
    }

    public function contentPagesByCreatedBy()
    {
        return $this->hasMany(ContentPage::class, 'created_by', 'id');
    }

    public function contentSectionsByUpdatedBy()
    {
        return $this->hasMany(ContentSection::class, 'updated_by', 'id');
    }

    public function conversationsByCustomer()
    {
        return $this->hasMany(Conversation::class, 'customer_id', 'id');
    }

    public function conversationsByAssignedTo()
    {
        return $this->hasMany(Conversation::class, 'assigned_to', 'id');
    }

    public function conversationParticipants()
    {
        return $this->hasMany(ConversationParticipant::class, 'user_id', 'id');
    }

    public function customerAddresses()
    {
        return $this->hasMany(CustomerAddress::class, 'user_id', 'id');
    }

    public function exchangeRatesByCreatedBy()
    {
        return $this->hasMany(ExchangeRate::class, 'created_by', 'id');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class, 'user_id', 'id');
    }

    public function inventoryMovementsByPerformedBy()
    {
        return $this->hasMany(InventoryMovement::class, 'performed_by', 'id');
    }

    public function invoicesByIssuedBy()
    {
        return $this->hasMany(Invoice::class, 'issued_by', 'id');
    }

    public function messagesBySender()
    {
        return $this->hasMany(Message::class, 'sender_id', 'id');
    }

    public function messageUserStates()
    {
        return $this->hasMany(MessageUserState::class, 'user_id', 'id');
    }

    public function notificationTemplatesByUpdatedBy()
    {
        return $this->hasMany(NotificationTemplate::class, 'updated_by', 'id');
    }

    public function offersByCreatedBy()
    {
        return $this->hasMany(Offer::class, 'created_by', 'id');
    }

    public function offerRedemptions()
    {
        return $this->hasMany(OfferRedemption::class, 'user_id', 'id');
    }

    public function ordersByAppointmentConfirmedBy()
    {
        return $this->hasMany(Order::class, 'appointment_confirmed_by', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    public function orderStatusHistoryByChangedBy()
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by', 'id');
    }

    public function paymentsByReviewedBy()
    {
        return $this->hasMany(Payment::class, 'reviewed_by', 'id');
    }

    public function paymentStatusHistoryByChangedBy()
    {
        return $this->hasMany(PaymentStatusHistory::class, 'changed_by', 'id');
    }

    public function productsByCreatedBy()
    {
        return $this->hasMany(Product::class, 'created_by', 'id');
    }

    public function refundsByProcessedBy()
    {
        return $this->hasMany(Refund::class, 'processed_by', 'id');
    }

    public function returnRequestsByRequestedBy()
    {
        return $this->hasMany(ReturnRequest::class, 'requested_by', 'id');
    }

    public function returnRequestsByProcessedBy()
    {
        return $this->hasMany(ReturnRequest::class, 'processed_by', 'id');
    }

    public function returnStatusHistoryByChangedBy()
    {
        return $this->hasMany(ReturnStatusHistory::class, 'changed_by', 'id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'user_id', 'id');
    }

    public function reviewsByModeratedBy()
    {
        return $this->hasMany(Review::class, 'moderated_by', 'id');
    }

    public function reviewLikes()
    {
        return $this->hasMany(ReviewLike::class, 'user_id', 'id');
    }

    public function rolePermissionsByGrantedBy()
    {
        return $this->hasMany(RolePermission::class, 'granted_by', 'id');
    }

    public function storeSettingsByUpdatedBy()
    {
        return $this->hasMany(StoreSetting::class, 'updated_by', 'id');
    }

    public function supportTicketsByAssignedTo()
    {
        return $this->hasMany(SupportTicket::class, 'assigned_to', 'id');
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class, 'user_id', 'id');
    }

    public function supportTicketRepliesBySender()
    {
        return $this->hasMany(SupportTicketReply::class, 'sender_id', 'id');
    }

    public function preference()
    {
        return $this->hasOne(UserPreference::class, 'user_id', 'id');
    }

    public function verificationCodes()
    {
        return $this->hasMany(VerificationCode::class, 'user_id', 'id');
    }
}
