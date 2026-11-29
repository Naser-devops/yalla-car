<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            @include('partials.brand')
            <p data-i18n="footer.desc">بحث وحجز أكثر وضوحاً وثقة في الأردن.</p>
        </div>
        <div>
            <h3 data-i18n="footer.explore">استكشف</h3><a class="footer-link" href="{{ route('cars.index') }}"><span data-i18n="nav.cars">السيارات</span></a><a class="footer-link" href="{{ route('for-companies') }}"><span data-i18n="nav.companies">للشركات</span></a><a class="footer-link" href="{{ route('about') }}"><span data-i18n="nav.about">من نحن</span></a>
            </div>
            <div>
                <h3 data-i18n="footer.help">المساعدة والشروط</h3><a class="footer-link" href="{{ route('faq') }}"><span data-i18n="nav.faq">الأسئلة الشائعة</span></a><a class="footer-link" href="{{ route('contact') }}"><span data-i18n="nav.contact">تواصل معنا</span></a><a class="footer-link" href="{{ route('terms') }}"><span data-i18n="nav.terms">الشروط</span></a><a class="footer-link" href="{{ route('privacy') }}"><span data-i18n="nav.privacy">الخصوصية</span></a>
                </div>
            </div>
            <div class="container footer-bottom"><small>© {{ date('Y') }} YALLA CAR</small><small>بحث وحجز السيارات في الأردن</small>
            </div>
        </footer>
