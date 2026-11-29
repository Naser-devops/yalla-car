<dialog id="booking-detail" class="dialog" aria-labelledby="booking-detail-title">
    <div class="dialog-head">
        <h2 data-i18n="booking.detail" id="booking-detail-title">تفاصيل الحجز</h2><button type="button" class="button outline" data-dialog-close><span data-i18n="ui.close">إغلاق</span></button>
        </div>
        <div class="dialog-body">
            <dl class="spec-grid">
                <div>
                    <dt><span data-i18n="col.customer">العميل</span>
                    </dt>
                    <dd>—</dd>
                </div>
                <div>
                    <dt><span data-i18n="col.vehicle">السيارة</span>
                    </dt>
                    <dd>—</dd>
                </div>
                <div>
                    <dt><span data-i18n="col.period">الفترة</span>
                    </dt>
                    <dd>—</dd>
                </div>
                <div>
                    <dt><span data-i18n="col.status">الحالة</span>
                    </dt>
                    <dd>—</dd>
                </div>
                <div>
                    <dt><span data-i18n="price.total">إجمالي الإيجار</span>
                    </dt>
                    <dd>—</dd>
                </div>
            </dl>
            @include('components.preview-note')
        </div>
    </dialog>
