<?php

namespace App\Http\Controllers\Front\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Front\Customer\CustomerPreferences;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProfileController extends Controller
{
    private function avatarPath(?string $path): bool
    {
        return is_string($path) && preg_match('~\Acustomer-avatars/[a-f0-9-]{36}\.(jpg|png|webp)\z~D', $path) === 1;
    }

    private function addressRows(int $userId): array
    {
        return DB::table('customer_addresses as a')
            ->join('delivery_regions as r', 'r.id', '=', 'a.region_id')
            ->leftJoin('delivery_areas as d', 'd.id', '=', 'a.area_id')
            ->where('a.user_id', $userId)
            ->orderByDesc('a.is_default')->orderBy('a.id')
            ->get(['a.*','r.name as governorate','d.name as areaName'])
            ->map(function ($a) {
                return [
                    'id'=>(int)$a->id, 'label'=>$a->label, 'country'=>$a->country,
                    'region_id'=>(int)$a->region_id, 'area_id'=>$a->area_id ? (int)$a->area_id : null,
                    'governorate'=>$a->governorate, 'areaName'=>$a->areaName,
                    'city'=>$a->city, 'district'=>$a->district, 'street'=>$a->street,
                    'landmark'=>$a->landmark, 'building'=>$a->building, 'floor'=>$a->floor,
                    'apartment'=>$a->apartment, 'notes'=>$a->notes, 'default'=>(bool)$a->is_default,
                ];
            })->all();
    }

    private function profile(User $u): array
    {
        return [
            'name'=>$u->name, 'email'=>$u->email, 'phone'=>$u->phone, 'phoneAlt'=>$u->phone_alt,
            'photo'=>$this->avatarPath($u->avatar) ? route('front.customer.avatar', ['v'=>sha1($u->avatar)]) : null,
            'addresses'=>$this->addressRows($u->id),
        ];
    }

    public function state(Request $r)
    {
        $u = $r->user();
        return response()->json([
            'profile'=>$this->profile($u),
            'regions'=>DB::table('delivery_regions')->orderBy('sort_order')->orderBy('name')->get(['id','name','is_active']),
            'areas'=>DB::table('delivery_areas')->orderBy('sort_order')->orderBy('name')->get(['id','region_id','name','is_active']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $r)
    {
        $r->validate(['name'=>'required|string|max:60','phone'=>'nullable|string|max:24','phoneAlt'=>'nullable|string|max:24']);
        $phone = ['nullable','string','regex:/\A\+[1-9][0-9]{6,14}\z/D'];
        foreach (['phone','phoneAlt'] as $key) {
            $v = trim((string)$r->input($key));
            // Accept a legacy local Yemeni number, but save one canonical international form.
            if (preg_match('/\A[0-9]{9}\z/D', $v)) $v = '+967'.$v;
            $r->merge([$key=>$v === '' ? null : $v]);
            if (str_starts_with($v, '+967') && !preg_match('/\A\+967[0-9]{9}\z/D', $v)) {
                throw ValidationException::withMessages([$key=>'رقم الهاتف اليمني يجب أن يتكون من 9 أرقام.']);
            }
        }
        $r->merge(['name'=>trim((string)$r->input('name'))]);
        $d=$r->validate(['name'=>'required|string|max:60','phone'=>$phone,'phoneAlt'=>$phone]);
        if (!empty($d['phone']) && $d['phone'] === ($d['phoneAlt'] ?? null)) {
            throw ValidationException::withMessages(['phoneAlt'=>'رقم الهاتف البديل يجب أن يختلف عن الرقم الأساسي.']);
        }
        $id=$r->user()->id;
        $u=DB::transaction(function()use($id,$d){
            $u=User::query()->lockForUpdate()->findOrFail($id);
            $u->name=$d['name'];
            $u->phone=$d['phone']??null;
            $u->phone_alt=$d['phoneAlt']??null;
            $u->save();
            return $u;
        });
        return ['profile'=>$this->profile($u),'message'=>'تم حفظ البيانات الشخصية.'];
    }

    public function avatar(Request $r)
    {
        $path=$r->user()->avatar;
        abort_unless($this->avatarPath($path) && Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->response($path,null,['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'],'inline');
    }

    public function saveAvatar(Request $r)
    {
        $d=$r->validate(['photo'=>'nullable|string|max:1400000','remove'=>'nullable|boolean']);
        $remove=(bool)($d['remove']??false);
        $new=null;
        if (!$remove) {
            $data=$d['photo']??'';
            if (!preg_match('~\Adata:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=]+)\z~D',$data,$m)) {
                throw ValidationException::withMessages(['photo'=>'صيغة الصورة غير صالحة.']);
            }
            $bytes=base64_decode($m[2],true);
            $info=$bytes!==false ? @getimagesizefromstring($bytes) : false;
            if (!$info || strlen($bytes)>1024*1024 || $info['mime']!=='image/'.$m[1] || $info[0]>4096 || $info[1]>4096) {
                throw ValidationException::withMessages(['photo'=>'اختاري صورة صحيحة لا تتجاوز 1 ميغابايت.']);
            }
            $new='customer-avatars/'.Str::uuid().'.'.($m[1]==='jpeg'?'jpg':$m[1]);
            abort_unless(Storage::disk('local')->put($new,$bytes),503,'تعذر حفظ الصورة.');
        }
        try {
            [$u,$old]=DB::transaction(function()use($r,$new){
                $u=User::query()->lockForUpdate()->findOrFail($r->user()->id);
                $old=$u->avatar;$u->avatar=$new;$u->save();return [$u,$old];
            });
        } catch (\Throwable $e) {
            if($new) Storage::disk('local')->delete($new);
            throw $e;
        }
        if($this->avatarPath($old)&&$old!==$new) Storage::disk('local')->delete($old);
        return ['profile'=>$this->profile($u),'message'=>$remove?'تم حذف الصورة.':'تم حفظ الصورة.'];
    }

    private function ensureDefault(int $uid, ?int $preferred=null): void
    {
        $q=DB::table('customer_addresses')->where('user_id',$uid);
        $id=$preferred??(clone $q)->where('is_default',true)->orderBy('id')->value('id')??(clone $q)->orderBy('id')->value('id');
        if(!$id)return;
        (clone $q)->where('id','!=',$id)->where('is_default',true)->update(['is_default'=>false,'updated_at'=>now()]);
        (clone $q)->where('id',$id)->where('is_default',false)->update(['is_default'=>true,'updated_at'=>now()]);
    }

    public function saveAddress(Request $r, ?int $id=null)
    {
        $d=$r->validate([
            'label'=>'nullable|string|max:40','region_id'=>'required|integer|exists:delivery_regions,id',
            'area_id'=>'nullable|integer','city'=>'required|string|max:80','district'=>'required|string|max:80',
            'street'=>'nullable|string|max:100','landmark'=>'nullable|string|max:100',
            'building'=>'nullable|string|max:60','floor'=>'nullable|string|max:20','apartment'=>'nullable|string|max:20',
            'notes'=>'nullable|string|max:250','default'=>'required|boolean',
        ]);
        if(!trim($d['street']??'')&&!trim($d['landmark']??''))throw ValidationException::withMessages(['street'=>'أدخلي الشارع أو أقرب معلم.']);
        $uid=$r->user()->id;
        DB::transaction(function()use($uid,$id,$d){
            DB::table('users')->where('id',$uid)->lockForUpdate()->first();
            $q=DB::table('customer_addresses')->where('user_id',$uid);
            $old=$id?(clone $q)->where('id',$id)->first():null;
            if($id)abort_unless($old,404);
            if(!$id && (clone $q)->count()>=30)throw ValidationException::withMessages(['label'=>'الحد الأقصى 30 عنوانًا.']);
            if(!empty($d['area_id'])&&!DB::table('delivery_areas')->where('id',$d['area_id'])->where('region_id',$d['region_id'])->exists()) {
                throw ValidationException::withMessages(['area_id'=>'المنطقة لا تتبع المحافظة المحددة.']);
            }
            $values=[
                'label'=>trim($d['label']??'')?:'عنوان التوصيل','country'=>'اليمن','region_id'=>$d['region_id'],
                'area_id'=>$d['area_id']??null,'city'=>trim($d['city']),'district'=>trim($d['district']),
                'is_default'=>(bool)$d['default'],'updated_at'=>now(),
            ];
            foreach(['street','landmark','building','floor','apartment','notes'] as $key)$values[$key]=trim($d[$key]??'')?:null;
            if($id)(clone $q)->where('id',$id)->update($values);
            else $id=DB::table('customer_addresses')->insertGetId($values+['user_id'=>$uid,'created_at'=>now()]);
            $this->ensureDefault($uid,$d['default']?$id:null);
        });
        return ['addresses'=>$this->addressRows($uid),'message'=>'تم حفظ العنوان.'];
    }

    public function addressAction(Request $r,int $id)
    {
        $d=$r->validate(['action'=>'required|in:default,delete']);
        $uid=$r->user()->id;
        DB::transaction(function()use($uid,$id,$d){
            DB::table('users')->where('id',$uid)->lockForUpdate()->first();
            $q=DB::table('customer_addresses')->where('user_id',$uid)->where('id',$id);
            abort_unless((clone $q)->exists(),404);
            if($d['action']==='delete'){$q->delete();$this->ensureDefault($uid);}
            else $this->ensureDefault($uid,$id);
        });
        return ['addresses'=>$this->addressRows($uid),'message'=>$d['action']==='delete'?'تم حذف العنوان.':'تم تعيين العنوان الافتراضي.'];
    }

    public function preferences(Request $r,CustomerPreferences $prefs)
    {
        return response()->json(['preferences'=>$prefs->get($r->user()->id)])->header('Cache-Control','private, no-store');
    }

    public function savePreferences(Request $r,CustomerPreferences $prefs)
    {
        $d=$r->validate(['theme'=>'sometimes|in:light,dark,system','language'=>'sometimes|in:ar',
            'currency'=>'sometimes|in:YER-SAN,YER-ADE,SAR,USD','digits'=>'sometimes|in:arab,latn',
            'offers'=>'sometimes|boolean','newProducts'=>'sometimes|boolean']);
        foreach(['offers','newProducts'] as $key)if(array_key_exists($key,$d))$d[$key]=(bool)$d[$key];
        return ['preferences'=>$prefs->save($r->user()->id,$d),'message'=>'تم حفظ التفضيلات.'];
    }
}
