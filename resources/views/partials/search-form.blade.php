<form class="search-form" action="{{ route('cars.index') }}" method="get" data-search-form>
    <div class="field"><label data-i18n="search.city" for="city">مدينة الاستلام</label><select id="city" name="city" required ><option value="" data-i18n="search.city.any">اختر المدينة</option><option value="amman" @selected(request('city')==='amman') data-i18n="search.city.amman">عمّان</option><option value="aqaba" @selected(request('city')==='aqaba') data-i18n="search.city.aqaba">العقبة</option><option value="irbid" @selected(request('city')==='irbid') data-i18n="search.city.irbid">إربد</option><option value="zarqa" @selected(request('city')==='zarqa') data-i18n="search.city.zarqa">الزرقاء</option></select>
    </div>
    <div class="field"><label data-i18n="search.pickup" for="pickup">تاريخ الاستلام</label><input type="datetime-local" id="pickup" name="pickup" value="{{ isset($start) ? \App\Services\RentalPeriod::local($start) : '' }}" required>
    </div>
    <div class="field"><label data-i18n="search.return" for="return">تاريخ الإرجاع</label><input type="datetime-local" id="return" name="return" value="{{ isset($end) ? \App\Services\RentalPeriod::local($end) : '' }}" required>
    </div>
    <div class="field"><label data-i18n="search.type" for="type">نوع السيارة</label><select id="type" name="type" ><option value="" data-i18n="search.type.any">كل الفئات</option><option value="economy" @selected(request('type')==='economy') data-i18n="search.type.economy">اقتصادية</option><option value="family" @selected(request('type')==='family') data-i18n="search.type.family">عائلية</option><option value="suv" @selected(request('type')==='suv') data-i18n="search.type.suv">متعددة الاستخدامات</option><option value="luxury" @selected(request('type')==='luxury') data-i18n="search.type.luxury">فاخرة</option></select>
    </div><button class="button primary" type="submit"><span data-i18n="search.submit">ابحث عن سيارة</span></button>
</form>
