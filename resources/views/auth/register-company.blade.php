@extends('layouts.auth')
@section('title', 'سجّل شركتك | Yalla Car')
@section('titleKey', 'page.companyRegister')
@section('content')
    <div class="auth-card">
        <div class="auth-form-side">
            <div class="page-heading">
                <h1 data-i18n="page.companyRegister">سجّل شركتك</h1>
            </div>
            <form class="preview-form" data-api-form action="/company/register" method="post"> @csrf
                <h2 data-i18n="reg.basic">معلومات الشركة</h2>
                <div class="form-grid">
                    <div class="field"><label data-i18n="reg.name" for="companyName">اسم الشركة</label><input type="text" name="company_name" id="companyName" >
                    </div>
                    <div class="field"><label data-i18n="reg.cr" for="crNumber">السجل التجاري</label><input type="text" name="registration_number" id="crNumber" >
                    </div>
                    <div class="field"><label data-i18n="reg.year" for="yearFounded">سنة التأسيس</label><input type="number" name="founded_year" id="yearFounded" >
                    </div>
                    <div class="field"><label data-i18n="reg.fleet" for="carsCount">عدد السيارات</label><input type="number" name="declared_fleet_size" id="carsCount" min="1">
                    </div>
                </div>
                <h2 data-i18n="reg.contact">معلومات التواصل</h2>
                <div class="form-grid">
                    <div class="field"><label data-i18n="driver.email" for="companyEmail">البريد الإلكتروني</label><input type="email" name="email" id="companyEmail" >
                    </div>
                    <div class="field"><label data-i18n="driver.phone" for="companyPhone">رقم الهاتف</label><input type="tel" name="phone" id="companyPhone" >
                    </div>
                    <div class="field"><label data-i18n="reg.city" for="companyCity">المدينة</label><select name="city" id="companyCity" ><option value="" data-i18n="search.city.any">اختر المدينة</option><option value="amman" data-i18n="search.city.amman">عمّان</option><option value="aqaba" data-i18n="search.city.aqaba">العقبة</option><option value="irbid" data-i18n="search.city.irbid">إربد</option><option value="zarqa" data-i18n="search.city.zarqa">الزرقاء</option></select>
                    </div>
                    <div class="field"><label data-i18n="reg.address" for="address">العنوان</label><input type="text" name="address" id="address" >
                    </div>
                </div>
                <div class="field"><label for="ownerName">اسم المسؤول / Owner name</label><input name="name" id="ownerName" required></div><h2 data-i18n="reg.security">بيانات الحساب</h2>
                <div class="form-grid">
                    <div class="field"><label data-i18n="auth.password" for="companyPassword">كلمة المرور</label>
                        <div class="password-field"><input type="password" name="password" id="companyPassword"  autocomplete="new-password"><button type="button" class="text-button" data-password="companyPassword"><span data-i18n="ui.show">إظهار</span></button>
                        </div>
                    </div>
                    <div class="field"><label data-i18n="auth.confirmPassword" for="confirmPassword">تأكيد كلمة المرور</label>
                        <div class="password-field"><input type="password" name="password_confirmation" id="confirmPassword"  autocomplete="new-password"><button type="button" class="text-button" data-password="confirmPassword"><span data-i18n="ui.show">إظهار</span></button>
                        </div>
                    </div>
                </div><p>يمكن رفع الوثائق بعد التسجيل / Upload documents after registration.</p>
                <label class="check" for="companyTerms"><input type="checkbox" id="companyTerms" name="terms" value="1" required><span data-i18n="terms.agree">أوافق على شروط التأجير والاستخدام</span></label><a class="text-button" href="{{ route('terms') }}"><span data-i18n="nav.terms">الشروط</span></a>
                <div class="form-actions"><button class="button primary" type="submit"><span data-i18n="reg.send">إرسال طلب التسجيل</span></button>
                </div>
                <p role="status" aria-live="polite"></p>
            </form><a href="{{ route('company.pending') }}" data-text-ar="متابعة حالة الطلب" data-text-en="Track application status">متابعة حالة الطلب</a>
        </div>
        <aside class="auth-visual">
            <h2 data-i18n="auth.visual">استأجر بثقة</h2>
            <p data-i18n="auth.visualdesc">بحث واضح. حجز أبسط. شروط شفافة.</p>
        </aside>
    </div>
@endsection
