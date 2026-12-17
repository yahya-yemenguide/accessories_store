<?php
namespace App\Http\Controllers\Admin\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Store\StorePayloadRequest;
use App\Services\Admin\Accounts\AccountManager;
use App\Services\Admin\Store\{StoreManager,CatalogUploads};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StoreController extends Controller
{
    public function __construct(private StoreManager $store,private AccountManager $accounts) {}
    private function json(array $data){return response()->json($data)->header('Cache-Control','private, no-store');}
    private function session(Request $r): void { abort_unless(hash_equals($this->accounts->status->fingerprint($r->user()),(string)$r->session()->get('dar.login.fingerprint')),403,'انتهت صلاحية جلسة الحساب.'); }
    public function index(Request $r){$this->session($r);return $this->json($this->store->state($r->user()));}
    public function category(Request $r,?int $id=null)
    {
        $this->accounts->require($r->user(),'categories.view','categories.manage');$d=StorePayloadRequest::category($r);$up=new CatalogUploads();
        try{$id=$this->accounts->write($r,'categories.view','categories.manage',fn($u)=>$this->store->saveCategory($r,$u,$d,$up,$id));}
        catch(\Throwable $e){$up->discard();throw $e;}
        return $this->json(['id'=>$id,'message'=>'تم حفظ القسم.']);
    }
    public function product(Request $r,?int $id=null)
    {
        $this->accounts->require($r->user(),'products.view','products.manage');$d=StorePayloadRequest::product($r);$up=new CatalogUploads();
        try{$id=$this->accounts->write($r,'products.view','products.manage',fn($u)=>$this->store->saveProduct($r,$u,$d,$up,$id));}
        catch(\Throwable $e){$up->discard();throw $e;}
        return $this->json(['id'=>$id,'message'=>'تم حفظ المنتج.']);
    }
    public function movement(Request $r,int $id)
    {
        $this->accounts->require($r->user(),'inventory.view','inventory.adjust');$d=StorePayloadRequest::movement($r);
        $this->accounts->write($r,'inventory.view','inventory.adjust',fn($u)=>$this->store->movement($r,$u,$id,$d));
        return $this->json(['message'=>'تم تسجيل حركة المخزون.']);
    }
    public function visibility(Request $r,string $kind,int $id)
    {
        $d=$r->validate(['visible'=>'required|boolean']);
        $this->accounts->write($r,$kind.'.view',$kind.'.manage',fn($u)=>$this->store->changeState($r,$u,$kind,$id,false,(bool)$d['visible']));
        return $this->json(['message'=>'تم تحديث الظهور.']);
    }
    public function archive(Request $r,string $kind,int $id)
    {
        $this->accounts->write($r,$kind.'.view',$kind.'.manage',fn($u)=>$this->store->changeState($r,$u,$kind,$id,true));
        return $this->json(['message'=>'تمت الأرشفة مع الاحتفاظ بالسجلات.']);
    }
    public function history(Request $r,int $id)
    {
        $this->session($r);$this->accounts->require($r->user(),'inventory.view');
        $rows=DB::table('inventory_movements as m')->join('product_variants as v','v.id','=','m.variant_id')->join('colors as c','c.id','=','v.color_id')->join('sizes as s','s.id','=','v.size_id')
            ->leftJoin('users as u','u.id','=','m.performed_by')->where('v.product_id',$id)->orderByDesc('m.id')
            ->select('m.quantity_delta','m.quantity_before','m.quantity_after','m.reason','m.created_at','c.name as color','s.name as size','u.name as actor')->paginate(25);
        return $this->json($rows->toArray());
    }
}
