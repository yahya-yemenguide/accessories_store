@php
$marketingPermissions = app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user());
$marketingTabs=[];
if(in_array('offers.view',$marketingPermissions,true))$marketingTabs[]=['tags-fill','العروض والخصومات'];
if(in_array('advertisements.view',$marketingPermissions,true))$marketingTabs[]=['megaphone-fill','الإعلانات'];
@endphp
<style>#dkMarketing>.dsp .dsp-content{display:none!important}</style>
<div id="dkMarketing" dir="rtl" data-api="{{ url('admin/marketing-management') }}" data-products="{{ asset('assets/images/front/products') }}" data-categories="{{ asset('assets/images/front/categories') }}" data-mark="{{ \App\Services\Shared\System\StoreIdentity::current()['mark'] }}">
@include('admin.components.section-portal', ['portalTitle'=>'التسويق','portalIcon'=>'megaphone-fill','portalItems'=>$marketingTabs])
<script>{!! file_get_contents(resource_path('js/admin/marketing/live.js')) !!}</script>
@if(in_array('offers.view',$marketingPermissions,true))
@include('admin.offers.index')
@endif
@if(in_array('advertisements.view',$marketingPermissions,true))
@include('admin.advertisements.index')
@endif
<script>
(()=>{const root=document.getElementById('dkMarketing');const panels=[...root.querySelectorAll('[data-mk-panel]')];const show=i=>panels.forEach((p,j)=>p.hidden=i!==j);root.querySelectorAll('.dsp-node').forEach((button,i)=>button.addEventListener('click',()=>show(i)));show(0)})();
</script>
</div>
