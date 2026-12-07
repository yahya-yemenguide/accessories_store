<section class="dkq" id="dkQuestions" dir="rtl" aria-labelledby="dkQuestionsTitle">
    <details class="dkq-fold">
        <summary class="dkq-summary">
            <span class="dkq-medal" aria-hidden="true"><i class="bi bi-chat-heart"></i></span>
            <span class="dkq-heading"><span id="dkQuestionsTitle" role="heading" aria-level="2">اسألي عن القطعة</span><span class="dkq-summary-label"><span data-dkq-count>1</span> سؤال <span class="dkq-dot">✦</span> <span class="dkq-open-label">عرض الأسئلة</span><span class="dkq-close-label">إخفاء الأسئلة</span></span></span>
            <span class="dkq-arrow" aria-hidden="true"><i class="bi bi-chevron-down"></i></span>
        </summary>
        <div class="dkq-body">
            <div class="dkq-scroll" tabindex="0" aria-label="أسئلة القطعة وإجاباتها">
                <div data-questions aria-live="polite"></div>
                <article class="dkq-thread">
                    <div class="dkq-question"><span class="dkq-avatar" aria-hidden="true"><i class="bi bi-person"></i></span><div><span class="dkq-meta">سؤال عن القطعة</span><p>{{ $id === 6 ? 'كيف أختار مقاسي؟' : 'أين أجد تفاصيل التوصيل؟' }}</p></div></div>
                    <div class="dkq-answer"><span class="dkq-brand"><img src="{{ asset('assets/images/front/dar-alkurdi-mark.png') }}" alt="" loading="lazy"></span><div><strong>دار الكردي <i class="bi bi-patch-check-fill" aria-label="رد المتجر"></i></strong><p>{{ $id === 6 ? 'اختاري رقم مقاسكِ قبل إضافة الخاتم للحقيبة. يمكنكِ إضافة مقاسين مختلفين كلٌّ على حدة.' : 'ستجدين رابط معلومات التوصيل ضمن تفاصيل القطعة أعلاه.' }}</p></div></div>
                </article>
            </div>
            <form data-question-form class="dkq-compose">
                <label for="dkQuestion" class="dkq-sr">سؤالكِ عن {{ $name }}</label>
                <div class="dkq-input-shell"><textarea id="dkQuestion" rows="1" maxlength="400" placeholder="اكتبي سؤالكِ..." required></textarea><button type="submit" aria-label="إرسال السؤال"><i class="bi bi-send-fill"></i><span>إرسال</span></button></div>
                <small role="status" data-question-status></small>
            </form>
        </div>
    </details>
    <dialog class="dkq-sheet" aria-labelledby="dkqSheetTitle">
        <header class="dkq-sheet-head"><div><small><span data-dkq-sheet-count>1</span> سؤال</small><h3 id="dkqSheetTitle">اسألي عن القطعة</h3></div><button type="button" data-dkq-close aria-label="إغلاق الأسئلة" autofocus>×</button></header>
        <div class="dkq-sheet-content"></div>
    </dialog>
</section>
