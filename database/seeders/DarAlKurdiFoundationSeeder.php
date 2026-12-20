<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Initial reference data only. Re-running never replaces admin customizations. */
class DarAlKurdiFoundationSeeder extends Seeder
{
    private function ensure(string $table, array $key, array $values): int
    {
        $existing = DB::table($table)->where($key)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }
        return (int) DB::table($table)->insertGetId($key + $values + [
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function run(): void
    {
        DB::transaction(function () {
            // Stable codes and behavior keys are machine identifiers, not editable labels.
            $groups = [
                'accounts' => ['الحسابات', ['pending'=>'بانتظار التحقق', 'active'=>'نشط', 'suspended'=>'موقوف', 'archived'=>'مؤرشف']],
                'roles' => ['الأدوار', ['active'=>'نشط', 'inactive'=>'معطّل']],
                'categories' => ['الأقسام', ['active'=>'نشط', 'inactive'=>'مخفي', 'archived'=>'مؤرشف']],
                'products' => ['المنتجات', ['draft'=>'مسودة', 'active'=>'نشط', 'inactive'=>'مخفي', 'archived'=>'مؤرشف']],
                'carts' => ['السلات', ['active'=>'نشطة', 'converted'=>'تحولت إلى طلب', 'abandoned'=>'متروكة', 'expired'=>'منتهية']],
                'orders' => ['الطلبات', ['review'=>'بانتظار التأكيد', 'confirmed'=>'تم التأكيد', 'preparing'=>'قيد التجهيز', 'ready'=>'جاهز للاستلام أو الشحن', 'shipping'=>'قيد التوصيل', 'delivered'=>'تم التسليم', 'cancelled'=>'ملغي', 'delivery_failed'=>'تعذر التوصيل']],
                'order_payment' => ['الدفع الإجمالي للطلب', ['unpaid'=>'غير مدفوع', 'pending_review'=>'قيد المراجعة', 'paid'=>'مدفوع', 'rejected'=>'مرفوض', 'refund_pending'=>'بانتظار الاسترداد', 'partially_refunded'=>'مسترد جزئيًا', 'refunded'=>'مسترد بالكامل', 'partial'=>'مدفوع جزئيًا', 'retained'=>'رسوم توصيل محتجزة']],
                'payments' => ['محاولات الدفع', ['pending_review'=>'قيد المراجعة', 'paid'=>'معتمد', 'rejected'=>'مرفوض', 'cancelled'=>'ملغي']],
                'refunds' => ['الاسترداد المالي', ['pending'=>'بانتظار المعالجة', 'completed'=>'تم الاسترداد', 'rejected'=>'مرفوض', 'cancelled'=>'ملغي']],
                'returns' => ['الاسترجاع والاستبدال', ['review'=>'قيد المراجعة', 'accepted'=>'مقبول', 'received'=>'تم الاستلام', 'completed'=>'مكتمل', 'rejected'=>'مرفوض']],
                'inventory_reservations' => ['حجز المخزون', ['reserved'=>'محجوز', 'consumed'=>'تم الخصم', 'released'=>'تم التحرير', 'expired'=>'منتهي']],
                'offers' => ['إدارة العروض', ['active'=>'مفعّل', 'paused'=>'موقوف', 'archived'=>'مؤرشف', 'ended'=>'منتهٍ مبكرًا']],
                'offer_redemptions' => ['استخدام العروض', ['reserved'=>'محجوز', 'redeemed'=>'مستخدم', 'released'=>'محرر']],
                'advertisements' => ['الإعلانات', ['draft'=>'مسودة', 'active'=>'مفعّل', 'paused'=>'موقوف', 'archived'=>'مؤرشف']],
                'pages' => ['الصفحات', ['draft'=>'مسودة', 'published'=>'منشورة', 'archived'=>'مؤرشفة']],
                'conversations' => ['المحادثات', ['open'=>'مفتوحة', 'pending'=>'بانتظار الرد', 'closed'=>'مغلقة']],
                'support_tickets' => ['الدعم', ['new'=>'جديد', 'review'=>'قيد المراجعة', 'replied'=>'تم الرد', 'closed'=>'مغلق']],
                'reviews' => ['التقييمات', ['pending'=>'قيد المراجعة', 'published'=>'منشور', 'hidden'=>'مخفي', 'rejected'=>'مرفوض']],
                'backups' => ['النسخ الاحتياطية', ['pending'=>'قيد التنفيذ', 'completed'=>'مكتملة', 'failed'=>'فاشلة']],
            ];
            $finals = [
                'orders'=>['delivered','cancelled'], 'payments'=>['paid','rejected','cancelled'],
                'refunds'=>['completed','rejected','cancelled'], 'returns'=>['completed','rejected'],
                'inventory_reservations'=>['consumed','released','expired'], 'carts'=>['converted','abandoned','expired'],
                'offer_redemptions'=>['redeemed','released'], 'backups'=>['completed','failed'],
            ];
            $ids = []; $groupIds = [];
            foreach ($groups as $group => [$label, $states]) {
                $gid = $this->ensure('status_groups', ['code'=>$group], ['name'=>$label, 'is_system'=>true, 'is_active'=>true]);
                $groupIds[$group] = $gid;
                $i = 0;
                foreach ($states as $code => $name) {
                    $color = match ($code) {
                        'active','paid','published','delivered','completed','accepted','confirmed','redeemed','consumed' => '#25885C',
                        'cancelled','rejected','failed','suspended' => '#B43E4F',
                        'shipping','replied','received' => '#279C9C',
                        'archived','inactive','hidden','expired','released','closed','abandoned' => '#737373',
                        'ready' => '#8057B4',
                        default => '#B68B44',
                    };
                    $icon = match ($code) {
                        'active','paid','published','delivered','completed','confirmed' => 'check-circle',
                        'cancelled','rejected','failed','suspended' => 'x-circle',
                        'shipping' => 'truck', 'ready','preparing' => 'box-seam',
                        'archived','hidden' => 'archive', default => 'clock',
                    };
                    $ids[$group][$code] = $this->ensure('statuses', ['group_id'=>$gid,'code'=>$code], [
                        'name'=>$name,'behavior_key'=>$code,'color'=>$color,'icon'=>$icon,
                        'sort_order'=>$i,'is_initial'=>$i===0,'is_final'=>in_array($code,$finals[$group]??[],true),
                        'is_system'=>true,'is_visible_to_customer'=>in_array($group,['orders','order_payment','returns','payments','refunds'],true),'is_active'=>true,
                    ]);
                    $i++;
                }
            }
            // Permissions are definitions only; no account is granted access in this seeder.
            $modules = [
                'dashboard'=>['view'], 'categories'=>['view','manage'], 'products'=>['view','manage'],
                'inventory'=>['view','adjust'], 'orders'=>['view','transition','cancel','schedule'],
                'payments'=>['view','approve','reject','cash'], 'refunds'=>['view','process'],
                'returns'=>['view','transition'], 'invoices'=>['view','issue'],
                'customers'=>['view','manage','addresses','orders','status'], 'employees'=>['view','manage','create','edit','status'], 'roles'=>['view','manage'],
                'offers'=>['view','manage'], 'advertisements'=>['view','manage'], 'content'=>['view','manage'],
                'pages'=>['view','manage'], 'navigation'=>['view','manage'], 'statuses'=>['view','manage'],
                'settings'=>['view','manage'], 'financial_settings'=>['view','manage'], 'delivery'=>['view','manage'],
                'chat'=>['view','reply','manage'], 'reviews'=>['view','moderate'],
                'notifications'=>['view','manage'], 'reports'=>['view','export'], 'audit'=>['view'],
                'backups'=>['view','create','restore'],
            ];
            $permissions = [];
            foreach ($modules as $module=>$actions) {
                foreach ($actions as $action) {
                    $code = "$module.$action";
                    $permissions[$code] = $this->ensure('permissions',['code'=>$code],['name'=>$code,'module'=>$module,'is_active'=>true]);
                }
            }
            // Legacy contact permissions stay archived; never grant them again.
            DB::table('permissions')->whereIn('code',['support.view','support.reply','support.manage'])->where('is_active',true)->update(['is_active'=>false,'updated_at'=>now()]);
            $roles = ['owner'=>'مدير المتجر'];
            foreach ($roles as $code=>$name) {
                $new = !DB::table('roles')->where('code',$code)->exists();
                $rid = $this->ensure('roles',['code'=>$code],['name'=>$name,'status_id'=>$ids['roles']['active'],'is_system'=>$code==='owner']);
                // Do not re-grant permissions deliberately revoked by the administrator on rerun.
                if ($new && $code==='owner') {
                    foreach ($permissions as $pid) {
                        $this->ensure('role_permissions',['role_id'=>$rid,'permission_id'=>$pid],[]);
                    }
                }
            }
            // Draft workflow edges. They are intentionally disabled until service guards are implemented.
            $edges = [
                'orders'=>[
                    ['review','confirmed','confirm','orders.transition'],
                    ['confirmed','preparing','prepare','orders.transition'],
                    ['preparing','ready','ready','orders.transition'],
                    ['ready','shipping','dispatch','orders.transition'],
                    ['ready','delivered','pickup','orders.transition'],
                    ['shipping','delivered','deliver','orders.transition'],
                    ['review','cancelled','cancel','orders.cancel'],
                    ['confirmed','cancelled','cancel','orders.cancel'],
                    ['preparing','cancelled','cancel','orders.cancel'],
                    ['ready','cancelled','cancel','orders.cancel'],
                ],
                'payments'=>[['pending_review','paid','approve','payments.approve'],['pending_review','rejected','reject','payments.reject']],
                'returns'=>[['review','accepted','accept','returns.transition'],['review','rejected','reject','returns.transition'],['accepted','received','receive','returns.transition'],['received','completed','complete','returns.transition']],
                'refunds'=>[['pending','completed','complete','refunds.process'],['pending','rejected','reject','refunds.process']],
            ];
            foreach ($edges as $group=>$rows) {
                foreach ($rows as $i=>[$from,$to,$action,$permission]) {
                    $this->ensure('status_transitions',[
                        'group_id'=>$groupIds[$group],'from_status_id'=>$ids[$group][$from],
                        'to_status_id'=>$ids[$group][$to],'action_key'=>$action,
                    ], ['permission_id'=>$permissions[$permission],'button_label'=>$groups[$group][1][$to],
                        'condition_rules'=>json_encode(['guard'=>'service_required','group'=>$group,'action'=>$action]),
                        'requires_note'=>in_array($action,['cancel','reject'],true),'requires_confirmation'=>true,
                        'is_active'=>false,'sort_order'=>$i]);
                }
            }
            $this->ensure('colors',['code'=>'none'],['name'=>'بدون لون محدد','sort_order'=>0,'is_active'=>true,'is_system'=>true]);
            $this->ensure('sizes',['code'=>'none'],['name'=>'بدون مقاس محدد','size_type'=>'none','sort_order'=>0,'is_active'=>true,'is_system'=>true]);
            // Safe initial settings. No unverified contact/payment data or public content is seeded.
            $settings = [
                ['identity.store_name','دار الكردي','string','اسم المتجر',true],
                ['identity.store_subtitle','للإكسسوارات','string','وصف الهوية',true],
                ['currency.default','YER','string','العملة الأساسية',true],
                ['currency.supported',['YER','SAR','USD'],'array','العملات المدعومة',true],
                ['currency.auto_update',false,'boolean','التحديث التلقائي للصرف',false],
                ['delivery.enabled',false,'boolean','تفعيل التوصيل',true],
                ['pickup.enabled',false,'boolean','تفعيل الاستلام',true],
                ['delivery.custom_schedule',false,'boolean','الموعد المخصص',true],
                ['payment.cash_enabled',false,'boolean','الدفع النقدي',true],
                ['payment.transfer_enabled',false,'boolean','الدفع بالتحويل',true],
                ['orders.reservation_minutes',30,'integer','مدة الحجز المقترحة بالدقائق',false],
                ['chat.auto_reply_enabled',false,'boolean','الرد التلقائي',false],
                ['backup.auto_enabled',false,'boolean','النسخ المجدول',false],
                ['backup.schedule','02:00','string','موعد النسخ المقترح',false],
            ];
            foreach ($settings as [$key,$value,$type,$label,$public]) {
                $this->ensure('store_settings',['setting_key'=>$key],['setting_group'=>explode('.',$key)[0],
                    'setting_value'=>json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),'value_type'=>$type,'label'=>$label,'is_public'=>$public]);
            }
            foreach (['header'=>'الهيدر','mobile'=>'قائمة الهاتف','footer'=>'الفوتر','customer'=>'حساب العميلة'] as $code=>$label) {
                $this->ensure('navigation_menus',['code'=>$code],['name'=>$label,'location'=>$code,'audience'=>$code==='customer'?'customer':'public','is_active'=>false]);
            }
            // Templates are editable drafts; delivery is not enabled before auth and mail setup.
            $templates = [
                ['order.status_changed','customer','تحديث حالة الطلب','طلبك رقم {order_number} أصبح {order_status}.',['order_number','order_status']],
                ['order.created','admin','طلب جديد','تم إنشاء الطلب {order_number}.',['order_number']],
                ['payment.submitted','admin','تحويل جديد','تم إرسال إثبات دفع للطلب {order_number}.',['order_number']],
                ['payment.status_changed','customer','تحديث الدفع','حالة الدفع للطلب {order_number}: {payment_status}.',['order_number','payment_status']],
                ['inventory.low','admin','تنبيه المخزون','الكمية المتاحة من {product_name}: {available_quantity}.',['product_name','available_quantity']],
                ['return.status_changed','customer','تحديث الاسترجاع','حالة الطلب {return_number}: {return_status}.',['return_number','return_status']],
                ['message.received','customer','رسالة جديدة','لديك رسالة جديدة من المتجر.',[]],
                ['message.received','admin','رسالة جديدة','لديك رسالة جديدة في المحادثات.',[]],
                ['review.created','admin','تقييم جديد','يوجد تقييم جديد للمراجعة.',[]],
                ['offer.published','customer','عرض جديد','عرض جديد: {offer_name}.',['offer_name']],
                ['product.published','customer','منتج جديد','وصل منتج جديد: {product_name}.',['product_name']],
            ];
            foreach ($templates as [$event,$recipient,$title,$body,$variables]) {
                $this->ensure('notification_templates',['event_code'=>$event,'channel'=>'database','recipient_type'=>$recipient],[
                    'name'=>$title,'title_template'=>$title,'body_template'=>$body,
                    'available_variables'=>json_encode($variables, JSON_THROW_ON_ERROR),'is_active'=>false,
                ]);
            }
            // Old accounts remain unprivileged. An explicit account setup flow comes in the auth phase.
            DB::table('users')->whereNull('status_id')->update(['status_id'=>$ids['accounts']['pending']]);
        });
    }
}
