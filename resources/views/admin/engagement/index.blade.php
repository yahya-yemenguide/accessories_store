@php($engPerm=app(\App\Services\Admin\Auth\AdminAccess::class)->permissions(auth()->user()))
<div id="dkEngagement" dir="rtl" data-review="{{ in_array('reviews.view',$engPerm,true)?1:0 }}" data-chat="{{ in_array('chat.view',$engPerm,true)?1:0 }}" data-support="{{ in_array('support.view',$engPerm,true)?1:0 }}">
@include('admin.components.section-portal', ['portalTitle'=>'تفاعل العميلات','portalIcon'=>'chat-dots','portalItems'=>[['heart-fill','آراء العميلات'],['star','التقييمات والتعليقات'],['chat-dots','المحادثات']]])
@if(in_array('reviews.view',$engPerm,true)) @include('admin.opinions.index') @endif
@if(in_array('reviews.view',$engPerm,true)) @include('admin.reviews.index') @endif
@if(in_array('chat.view',$engPerm,true)||in_array('support.view',$engPerm,true)) @include('admin.chat.index') @endif
</div>
<script>(()=>{const r=document.getElementById('dkEngagement'),nodes=[...r.querySelectorAll('.dsp-node')];const allowed=[r.dataset.review==='1',r.dataset.review==='1',r.dataset.chat==='1'||r.dataset.support==='1'];const first=allowed.indexOf(true);nodes.forEach((n,i)=>{n.hidden=!allowed[i];n.disabled=!allowed[i];if(!allowed[i])n.style.display='none';n.classList.toggle('is-active',i===first);n.setAttribute('aria-pressed',String(i===first));});if(first>=0){nodes[first]?.click();const chat=r.querySelector('#rvChat');if(chat)chat.hidden=first!==2;}})();</script>
