<?php

namespace App\Http\Controllers\Front\Engagement;

use App\Http\Controllers\Controller;
use App\Services\Front\Engagement\ProductReviews;
use Illuminate\Http\Request;

final class ProductReviewController extends Controller
{
    public function __construct(private ProductReviews $reviews) {}

    public function state(Request $request,int $id)
    {
        $data=$request->validate(['filter'=>'nullable|in:all,positive,negative,1,2,3,4,5','page'=>'nullable|integer|min:1|max:10000','parent'=>'nullable|integer|min:1']);
        return response()->json($this->reviews->state($id,$request->user(),$data['filter']??'all',(int)($data['page']??1),isset($data['parent'])?(int)$data['parent']:null))->header('Cache-Control','private, no-store');
    }

    public function action(Request $request,int $id)
    {
        $data=$request->validate(['action'=>'required|in:create,reply,edit,delete,like,unlike','id'=>'required_unless:action,create|nullable|integer|min:1','rating'=>'nullable|integer|min:1|max:5','text'=>'nullable|string|max:1000','image'=>'nullable|string|max:2800000','keepImage'=>'nullable|boolean']);
        return response()->json($this->reviews->change($request->user(),$id,$data))->header('Cache-Control','private, no-store');
    }
}
