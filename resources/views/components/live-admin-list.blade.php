<section class="panel" data-admin-module="{{ $module }}">
    <div class="section-head"><h2>{{ $heading }}</h2>@if(in_array($module,['users','companies','cars']))<button type="button" class="button primary" data-create>إضافة / Create</button>@endif</div>
    <div class="form-grid">
        <div class="field"><label for="search">بحث / Search</label><input id="search" name="search" maxlength="100"></div>
        <div class="field"><label for="filter-status">الحالة / Status</label><select id="filter-status" name="filter_status"><option value="">الكل / All</option></select></div>
        <div class="field"><label for="direction">الترتيب / Order</label><select id="direction" name="direction"><option value="desc">الأحدث / Newest</option><option value="asc">الأقدم / Oldest</option></select></div>
    </div>
    <button type="button" class="button outline" data-search>بحث / Search</button>
    <p role="status" aria-live="polite"></p>
    <div class="table-scroll"><table><thead><tr><th>ID</th><th>الاسم / Record</th><th>الحالة / Status</th><th>التفاصيل / Details</th><th>الإجراءات / Actions</th></tr></thead><tbody></tbody></table></div>
    <div class="form-actions"><button type="button" class="button outline" data-prev>السابق / Previous</button><button type="button" class="button outline" data-next>التالي / Next</button></div>
    <dialog class="dialog"><div class="dialog-head"><h2>إدارة السجل / Edit record</h2><button type="button" class="button outline" data-close>إغلاق / Close</button></div><form method="post" class="dialog-body form-grid"></form></dialog>
</section>
