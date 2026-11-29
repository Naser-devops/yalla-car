<section class="panel">
    <div class="section-head">
        <h2 data-i18n="{{ $headingKey }}">{{ $heading }}</h2><button class="button primary" type="button" data-dialog-open="admin-editor"><span data-i18n="admin.previewEdit">معاينة نموذج الإدارة</span></button>
        </div>
        <div class="form-grid">
            <div class="field"><label for="adminSearch" data-i18n="admin.searchAny">بحث</label><input id="adminSearch" type="text" >
            </div>
            <div class="field"><label for="adminStatus" data-i18n="col.status">الحالة</label><select id="adminStatus"><option value="" data-i18n="booking.status.any">الكل</option><option value="active" data-i18n="booking.status.active">نشطة</option><option value="pending" data-i18n="booking.status.pending">قيد المراجعة</option></select>
            </div>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr><th scope="col" data-i18n="{{ $columnKey }}">{{ $column }}</th><th scope="col" data-i18n="col.status">الحالة</th><th scope="col" data-i18n="col.actions">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
        @include('components.empty-state', ['headingKey' => 'admin.records.empty', 'heading' => 'لا توجد سجلات للعرض', 'detailKey' => 'admin.records.empty.desc', 'detail' => 'البيانات غير متاحة في المعاينة.'])@include('components.pagination')
    </section>
