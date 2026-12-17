<?php
namespace App\Services\Admin\Store;

use App\Models\User;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Shared\Catalog\CatalogData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class StoreManager
{
    public function __construct(private AccountManager $accounts,private CatalogData $catalog) {}
    private function fail(string $field,string $message): never {throw ValidationException::withMessages([$field=>$message]);}
    private function audit(User $actor,Request $r,string $action,string $entity,int $id,string $label,array $old=[],array $new=[]): void
    {
        DB::table('audit_logs')->insert(['actor_id'=>$actor->id,'action_code'=>'admin.store.'.$action,'entity_type'=>$entity,'entity_id'=>$id,
            'description'=>$label,'result'=>'success','old_values'=>$old?json_encode($old,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,
            'new_values'=>$new?json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,
            'ip_address'=>$r->ip(),'user_agent'=>mb_substr((string)$r->userAgent(),0,500),'created_at'=>now()]);
    }

    public function state(User $user): array
    {
        $p=$this->accounts->access->permissions($user);
        $allowed=fn($code)=>in_array($code,$p,true);
        $tabs=['categories'=>$allowed('categories.view'),'products'=>$allowed('products.view'),'inventory'=>$allowed('inventory.view')];
        abort_unless(in_array(true,$tabs,true),403,'لا توجد صلاحية لعرض المتجر.');
        $products=($tabs['products']||$tabs['inventory'])?$this->catalog->products():[];
        if(!$tabs['products'])foreach($products as &$product){unset($product['cost'],$product['price'],$product['description'],$product['material'],$product['specs']);foreach($product['variants'] as &$variant)unset($variant['price']);unset($variant);}unset($product);
        return ['tabs'=>$tabs,'can'=>['categories'=>$tabs['categories']&&$allowed('categories.manage'),
            'products'=>$tabs['products']&&$allowed('products.manage'),'inventory'=>$tabs['inventory']&&$allowed('inventory.adjust')],
            'categories'=>$this->catalog->categories(),'products'=>$products];
    }

    private function category(int $id): object
    {
        $row=DB::table('categories')->where('id',$id)->whereNull('deleted_at')->where('status_id','!=',$this->catalog->status('categories','archived'))->lockForUpdate()->first();
        abort_unless($row,404,'القسم غير موجود.');return $row;
    }
    private function product(int $id): object
    {
        $row=DB::table('products')->where('id',$id)->whereNull('deleted_at')->where('status_id','!=',$this->catalog->status('products','archived'))->lockForUpdate()->first();
        abort_unless($row,404,'المنتج غير موجود.');return $row;
    }
    private function text(?string $text): string {return trim((string)$text);}

    public function saveCategory(Request $r,User $actor,array $d,CatalogUploads $uploads,?int $id): int
    {
        $old=$id?$this->category($id):null;
        $name=$this->text($d['name']);if(!$name)$this->fail('name','أدخل اسم القسم.');
        $duplicate=DB::table('categories')->whereNull('deleted_at')->where('status_id','!=',$this->catalog->status('categories','archived'))->whereRaw('LOWER(TRIM(name)) = ?',[mb_strtolower($name)]);
        if($id)$duplicate->where('id','!=',$id);
        if($duplicate->exists())$this->fail('name','اسم القسم مستخدم مسبقًا.');
        $cover=$old?->cover_image;
        if($r->hasFile('cover'))$cover=$uploads->save($r->file('cover'));
        elseif($r->boolean('remove_cover'))$cover=null;
        if(!$cover)$this->fail('cover','اختر صورة القسم.');
        $data=['name'=>$name,'description'=>$this->text($d['description']??$old?->description),'cover_image'=>$cover,'updated_at'=>now()];
        if($old)DB::table('categories')->where('id',$id)->update($data);
        else $id=DB::table('categories')->insertGetId($data+['slug'=>'category-'.Str::uuid(),'parent_id'=>null,'sort_order'=>0,'is_visible'=>true,'status_id'=>$this->catalog->status('categories','active'),'created_by'=>$actor->id,'created_at'=>now()]);
        $this->audit($actor,$r,$old?'category.updated':'category.created','categories',$id,$old?'تعديل قسم':'إنشاء قسم', $old?['name'=>$old->name]:[],['name'=>$name]);
        return $id;
    }

    private function attribute(string $table,string $value): int
    {
        $value=$this->text($value);
        if($value===''){$id=DB::table($table)->where('code','none')->where('is_active',true)->value('id');abort_unless($id,503,'الخيارات المرجعية غير مكتملة.');return (int)$id;}
        $existing=DB::table($table)->whereRaw('LOWER(TRIM(name)) = ?',[mb_strtolower($value)])->orderByDesc('is_active')->lockForUpdate()->first();
        if($existing){if(!$existing->is_active)$this->fail('variants','هذا الخيار موقوف. استخدم خيارًا نشطًا.');return (int)$existing->id;}
        // Deterministic code, compatible with existing generated reference rows.
        $code='custom-'.substr(hash('sha256',mb_strtolower($value)),0,40);
        $data=['name'=>$value,'code'=>$code,'sort_order'=>0,'is_active'=>true,'is_system'=>false,'created_at'=>now(),'updated_at'=>now()];
        if($table==='sizes')$data['size_type']='custom';
        return DB::table($table)->insertGetId($data);
    }

    private function imagePath(Request $r,CatalogUploads $uploads,?array $ref,$existing,?int $variant=null,bool $optional=false): ?string
    {
        if(!$ref)return $optional?null:$this->fail('main','الصورة الرئيسية مطلوبة.');
        if(!empty($ref['upload'])){
            $k=$ref['upload'];
            if(!preg_match('/^[a-zA-Z0-9_-]{1,60}$/D',$k)||!$r->hasFile('uploads.'.$k))$this->fail('uploads','ملف الصورة غير موجود.');
            return $uploads->save($r->file('uploads.'.$k));
        }
        if(!empty($ref['id'])){
            $row=$existing->get((int)$ref['id']);
            if(!$row||($variant===null?$row->variant_id!==null:(int)$row->variant_id!==$variant))$this->fail('images','الصورة لا تنتمي إلى هذا الخيار.');
            return $row->image_path;
        }
        if($optional)return null;
        $this->fail('main','الصورة الرئيسية مطلوبة.');
    }

    private function adjust(Request $r,User $actor,object $variant,int $next,string $type,string $reason): void
    {
        $old=(int)$variant->stock_quantity;
        if($next===$old)return;
        abort_unless(in_array('inventory.adjust',$this->accounts->access->permissions($actor),true),403,'لا تملك صلاحية تعديل المخزون.');
        if($next<0||$next>100000000)$this->fail('qty','الكمية خارج الحدود المسموحة.');
        $reserved=$this->catalog->reserved((int)$variant->id);
        if($next<$reserved)$this->fail('qty','لا يمكن تقليل الكمية إلى أقل من المخزون المحجوز.');
        DB::table('product_variants')->where('id',$variant->id)->update(['stock_quantity'=>$next,'updated_at'=>now()]);
        DB::table('inventory_movements')->insert(['variant_id'=>$variant->id,'movement_type'=>$type,'quantity_delta'=>$next-$old,
            'quantity_before'=>$old,'quantity_after'=>$next,'unit_cost'=>$variant->cost_price,'reason'=>$reason,'performed_by'=>$actor->id,'created_at'=>now()]);
    }

    public function saveProduct(Request $r,User $actor,array $d,CatalogUploads $uploads,?int $id): int
    {
        $old=$id?$this->product($id):null;
        $cat=$this->category((int)$d['cat']);$name=$this->text($d['name']);$desc=$this->text($d['description']);
        if(!$name||!$desc)$this->fail('name','اسم المنتج ووصفه مطلوبان.');
        $data=['category_id'=>$cat->id,'name'=>$name,'description'=>$desc,'material'=>$this->text($d['material']??'')?:null,
            'specifications'=>$this->text($d['specs']??'')?:null,'cost_price'=>$d['cost'],'selling_price'=>$d['price'],
            'is_featured'=>(bool)$d['featured'],'is_visible'=>(bool)$d['active'],
            'status_id'=>$this->catalog->status('products',$d['active']?'active':'inactive'),'updated_at'=>now()];
        if($old){$data['published_at']=$old->published_at??($d['active']?now():null);DB::table('products')->where('id',$id)->update($data);}
        else $id=DB::table('products')->insertGetId($data+['slug'=>'product-'.Str::uuid(),'sku'=>'DK-'.strtoupper(Str::random(16)),
            'published_at'=>$d['active']?now():null,'low_stock_threshold'=>0,'created_by'=>$actor->id,'created_at'=>now()]);
        $existingImages=DB::table('product_images')->where('product_id',$id)->get()->keyBy('id');
        $pictures=[['path'=>$this->imagePath($r,$uploads,$d['main'],$existingImages),'variant'=>null,'primary'=>true]];
        foreach($d['extra'] as $ref)$pictures[]=['path'=>$this->imagePath($r,$uploads,$ref,$existingImages),'variant'=>null,'primary'=>false];
        $seen=[];$keep=[];
        foreach($d['variants'] as $v){
            $color=$this->attribute('colors',$v['color']??'');$size=$this->attribute('sizes',$v['size']??'');$key=$color.':'.$size;
            if(isset($seen[$key]))$this->fail('variants','لا يمكن تكرار اللون والمقاس.');$seen[$key]=true;
            $row=DB::table('product_variants')->where('product_id',$id)->where('color_id',$color)->where('size_id',$size)->lockForUpdate()->first();
            if(!empty($v['id'])&&(!$row || (int)$row->id!==(int)$v['id']))$this->fail('variants','لتغيير لون أو قياس موجود: أضف خيارًا جديدًا، ثم احذف القديم بعد تسوية مخزونه.');
            if(!$row){
                $vid=DB::table('product_variants')->insertGetId(['product_id'=>$id,'color_id'=>$color,'size_id'=>$size,'sku'=>'DKV-'.strtoupper(Str::random(18)),
                    'stock_quantity'=>0,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
                $row=DB::table('product_variants')->where('id',$vid)->lockForUpdate()->first();
            }else DB::table('product_variants')->where('id',$row->id)->update(['is_active'=>true,'deleted_at'=>null,'updated_at'=>now()]);
            if((int)$row->stock_quantity!==(int)$v['qty']){
                if((int)$row->stock_quantity!==(int)($v['expected']??0))$this->fail('variants','تغير المخزون. أعد فتح المنتج ثم حاول مرة أخرى.');
                $this->adjust($r,$actor,$row,(int)$v['qty'],'adjustment',$old?'تعديل مخزون خيار المنتج':'الرصيد الافتتاحي للمنتج');
            }
            $keep[]=(int)$row->id;
            $path=$this->imagePath($r,$uploads,$v['image']??null,$existingImages,(int)$row->id,true);
            if($path)$pictures[]=['path'=>$path,'variant'=>(int)$row->id,'primary'=>false];
        }
        $removed=DB::table('product_variants')->where('product_id',$id)->whereNull('deleted_at')->whereNotIn('id',$keep)->lockForUpdate()->get();
        foreach($removed as $v){
            if((int)$v->stock_quantity>0||$this->catalog->reserved((int)$v->id)>0)$this->fail('variants','لا يمكن حذف خيار يحتوي على مخزون أو حجز. سوِّ المخزون أولًا.');
            DB::table('product_variants')->where('id',$v->id)->update(['is_active'=>false,'deleted_at'=>now(),'updated_at'=>now()]);
        }
        // Keep underlying files for historical invoices; replace only this product's media associations.
        DB::table('product_images')->where('product_id',$id)->delete();
        foreach($pictures as $i=>$im)DB::table('product_images')->insert(['product_id'=>$id,'variant_id'=>$im['variant'],'image_path'=>$im['path'],'alt_text'=>$name,
            'is_primary'=>$im['primary'],'sort_order'=>$i,'created_at'=>now(),'updated_at'=>now()]);
        $this->audit($actor,$r,$old?'product.updated':'product.created','products',$id,$old?'تعديل منتج':'إنشاء منتج',$old?['name'=>$old->name]:[],['name'=>$name,'category_id'=>$cat->id]);
        return $id;
    }

    public function movement(Request $r,User $actor,int $id,array $d): void
    {
        $this->product($id);
        $v=DB::table('product_variants')->where('product_id',$id)->where('id',$d['variant_id'])->whereNull('deleted_at')->where('is_active',true)->lockForUpdate()->first();
        abort_unless($v,404,'الخيار غير موجود.');
        $old=(int)$v->stock_quantity;
        if($old!==(int)$d['expected'])$this->fail('qty','تغير المخزون؛ أعد فتح تعديل المخزون.');
        $n=(int)$d['qty'];$reason=$this->text($d['reason']);
        if(!$reason)$this->fail('reason','سبب الحركة مطلوب.');
        if($d['op']!=='set'&&$n<1)$this->fail('qty','أدخل كمية أكبر من صفر.');
        $next=match($d['op']){'add'=>$old+$n,'subtract'=>$old-$n,'set'=>$n};
        $this->adjust($r,$actor,$v,$next,'adjustment',$reason);
        DB::table('products')->where('id',$id)->update(['low_stock_threshold'=>$d['limit'],'updated_at'=>now()]);
        $this->audit($actor,$r,'inventory.adjusted','product_variants',(int)$v->id,'تعديل المخزون',['quantity'=>$old],['quantity'=>$next,'limit'=>(int)$d['limit']]);
    }

    public function changeState(Request $r,User $actor,string $kind,int $id,bool $archive,?bool $visible=null): void
    {
        $row=$kind==='categories'?$this->category($id):$this->product($id);
        if($archive){
            if($kind==='categories'&&(DB::table('products')->where('category_id',$id)->whereNull('deleted_at')->exists()||DB::table('categories')->where('parent_id',$id)->whereNull('deleted_at')->exists()))$this->fail('category','انقل المنتجات والأقسام الفرعية أولًا.');
            if($kind==='products'){
                $vs=DB::table('product_variants')->where('product_id',$id)->whereNull('deleted_at')->lockForUpdate()->get();
                foreach($vs as $v)if($v->stock_quantity>0||$this->catalog->reserved((int)$v->id)>0)$this->fail('product','صفّر المخزون وحرّر الحجوزات قبل الأرشفة.');
            }
            DB::table($kind)->where('id',$id)->update(['is_visible'=>false,'status_id'=>$this->catalog->status($kind,'archived'),'deleted_at'=>now(),'updated_at'=>now()]);
        }else{
            $values=['is_visible'=>$visible,'status_id'=>$this->catalog->status($kind,$visible?'active':'inactive'),'updated_at'=>now()];
            if($kind==='products'&&$visible&&!$row->published_at)$values['published_at']=now();
            DB::table($kind)->where('id',$id)->update($values);
        }
        $this->audit($actor,$r,$kind.'.'.($archive?'archived':'visibility'),$kind,$id,$archive?'أرشفة عنصر':'تغيير ظهور العنصر',['visible'=>(bool)$row->is_visible],['visible'=>$archive?false:$visible]);
    }
}
