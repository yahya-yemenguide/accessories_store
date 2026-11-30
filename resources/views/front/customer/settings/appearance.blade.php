<h3 class="dks-label">المظهر</h3>
<div class="dks-themes" role="group" aria-label="المظهر">
@foreach(['light'=>['sun','نهاري'],'dark'=>['moon-stars','ليلي'],'system'=>['display','تلقائي']] as $key=>$theme)
<button type="button" class="dks-theme" data-theme-choice="{{ $key }}" aria-pressed="false"><span class="dks-mini dks-mini-{{ $key }}"><span class="dks-mini-top"></span><span class="dks-mini-lines"><i></i><i></i><i></i></span><i class="bi bi-{{ $theme[0] }} dks-mini-symbol"></i></span><span>{{ $theme[1] }}</span><i class="bi bi-check-circle-fill dks-selected"></i></button>
@endforeach
</div>
<label class="dks-row"><span>التأثيرات الحركية</span><input class="dks-switch" type="checkbox" data-pref="motion"></label>
