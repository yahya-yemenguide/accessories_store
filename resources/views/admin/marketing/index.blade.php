<div id="dkMarketing" dir="rtl" data-products="{{ asset('assets/images/front/products') }}" data-categories="{{ asset('assets/images/front/categories') }}" data-mark="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}">
@include('admin.components.section-portal', ['portalTitle'=>'التسويق والمحتوى','portalIcon'=>'megaphone-fill','portalItems'=>[['tags-fill','العروض والخصومات'],['megaphone-fill','الإعلانات'],['file-earmark-richtext-fill','إدارة المحتوى']]])
@include('admin.offers.index')
@include('admin.advertisements.index')
@include('admin.content.index')
</div>
