const fs=require('fs'),path=require('path');
const root=path.resolve(__dirname,'..');
const files=dir=>fs.readdirSync(dir,{withFileTypes:true}).flatMap(e=>e.isDirectory()?files(path.join(dir,e.name)):[path.join(dir,e.name)]);
const pairs={};
const add=(source,en,ar)=>{pairs[source]={en,ar};pairs[en]??={en,ar};pairs[ar]??={en,ar};};
const rows=`name|Name|الاسم
email|Email|البريد الإلكتروني
phone|Phone|الهاتف
password|Password|كلمة المرور
status|Status|الحالة
owner_id|Owner ID|رقم المالك
company_id|Company ID|رقم الشركة
registration_number|Registration number|رقم التسجيل
founded_year|Year founded|سنة التأسيس
declared_fleet_size|Fleet size|عدد سيارات الأسطول
city|City|المدينة
address|Address|العنوان
description|Description|الوصف
rejection_reason|Rejection reason|سبب الرفض
brand|Brand|الماركة
model|Model|الطراز
year|Year|السنة
category|Category|الفئة
transmission|Transmission|ناقل الحركة
fuel_type|Fuel type|نوع الوقود
seats|Seats|المقاعد
daily_price|Daily price|السعر اليومي
deposit_amount|Deposit amount|قيمة الوديعة
insurance_description|Insurance description|تفاصيل التأمين
insurance_excess|Insurance excess|التحمل التأميني
mandatory_fee|Mandatory fee|الرسوم الإلزامية
fuel_policy|Fuel policy|سياسة الوقود
pickup_city|Pickup city|مدينة الاستلام
pickup_location|Pickup location|موقع الاستلام
verification_status|Verification status|حالة التوثيق
bank_name|Bank name|اسم البنك
account_holder_name|Account holder name|اسم صاحب الحساب
iban|IBAN|رقم الحساب المصرفي الدولي
pending|Pending|قيد الانتظار
active|Active|نشط
inactive|Inactive|غير نشط
suspended|Suspended|موقوف
approved|Approved|موافق عليه
rejected|Rejected|مرفوض
archived|Archived|مؤرشف
verified|Verified|موثق
maintenance|Maintenance|صيانة
awaiting_payment|Awaiting payment|بانتظار الدفع
confirmed|Confirmed|مؤكد
completed|Completed|مكتمل
cancelled|Cancelled|ملغى
expired|Expired|منتهي الصلاحية
no_show|No show|عدم الحضور
paid|Paid|مدفوع
failed|Failed|فشل
partially_refunded|Partially refunded|مسترد جزئيًا
refunded|Refunded|مسترد
refund_pending|Refund pending|الاسترداد قيد الانتظار
processing|Processing|قيد المعالجة
succeeded|Succeeded|ناجح
requested|Requested|مطلوب
disputed|Disputed|معترض عليه
draft|Draft|مسودة
published|Published|منشور
economy|Economy|اقتصادية
family|Family|عائلية
suv|SUV|متعددة الاستخدامات
luxury|Luxury|فاخرة
automatic|Automatic|أوتوماتيك
manual|Manual|يدوي
petrol|Petrol|بنزين
diesel|Diesel|ديزل
hybrid|Hybrid|هجين
electric|Electric|كهربائية
manual_block|Manual block|حجب يدوي
external_booking|External booking|حجز خارجي
pickup|Pickup|الاستلام
return|Return|الإرجاع
front|Front|الأمام
rear|Rear|الخلف
left|Left|اليسار
right|Right|اليمين
interior|Interior|المقصورة
damage|Damage|الأضرار
company_registration|Company registration|السجل التجاري للشركة
business_license|Business license|رخصة المهن
transport_license|Transport license|ترخيص النقل
tax_certificate|Tax certificate|الشهادة الضريبية
signatory_id|Signatory ID|هوية المفوض بالتوقيع
authorization_letter|Authorization letter|كتاب التفويض
bank_proof|Bank proof|إثبات الحساب البنكي
vehicle_registration|Vehicle registration|ترخيص المركبة
insurance_policy|Insurance policy|وثيقة التأمين
Odometer|Odometer|عداد المسافة
Fuel|Fuel|الوقود
Fuel %|Fuel %|نسبة الوقود %
Review notes|Review notes|ملاحظات المراجعة
Record review|Record review|تسجيل المراجعة
Condition|Condition|حالة المركبة
Evidence|Evidence|صور الإثبات
Upload evidence|Upload evidence|رفع صور الإثبات
Rating|Rating|التقييم
Comment|Comment|التعليق
Image|Image|الصورة
Position|Position|الترتيب
Alt text|Alt text|النص البديل
Upload|Upload|رفع
Start (Amman)|Start (Amman)|البداية (توقيت عمّان)
End (Amman)|End (Amman)|النهاية (توقيت عمّان)
Reason|Reason|السبب
Add block|Add block|إضافة حجب
Reference|Reference|الرقم المرجعي
Customer|Customer|العميل
Pickup (UTC)|Pickup (UTC)|الاستلام (التوقيت العالمي)
ID|ID|الرقم
Company ID|Company ID|رقم الشركة
Payment ID|Payment ID|رقم الدفعة
Amount JOD|Amount JOD|المبلغ بالدينار الأردني
Commission %|Commission %|نسبة العمولة %
Daily budget JOD|Daily budget JOD|الميزانية اليومية بالدينار
Passengers|Passengers|الركاب
Pickup date|Pickup date|تاريخ الاستلام
Return date|Return date|تاريخ الإرجاع
Trip purpose|Trip purpose|غرض الرحلة
Business|Business|الأعمال
Not submitted|Not submitted|لم يُقدَّم
Current:|Current:|الحالة الحالية:
Company:|Company:|الشركة:
Customer:|Customer:|العميل:
Agreement commission:|Agreement commission:|عمولة الاتفاقية:
% of rental amount. Academic test transactions; no payouts.|% of rental amount. Academic test transactions; no payouts.|% من مبلغ الإيجار. معاملات تجريبية أكاديمية؛ لا تُنفذ تحويلات مالية.
I accept version|I accept version|أوافق على الإصدار
/ أوافق على الاتفاقية||
Available for your dates|Available for your dates|متاحة في تواريخك
Verified company and vehicle|Verified company and vehicle|الشركة والمركبة موثقتان
Within your daily budget|Within your daily budget|ضمن ميزانيتك اليومية
Enough seats for your group|Enough seats for your group|مقاعد كافية لمجموعتك
Category matches your trip purpose|Category matches your trip purpose|الفئة تناسب غرض رحلتك
Rules-based recommendations from eligible inventory. No external AI.|Rules-based recommendations from eligible inventory. No external AI.|اقتراحات وفق قواعد محددة من السيارات المؤهلة، دون ذكاء اصطناعي خارجي.
Hashes detect file changes; they do not prove real-world authenticity. Human review determines disputes.|Hashes detect file changes; they do not prove real-world authenticity. Human review determines disputes.|تكشف البصمات الرقمية تغيّر الملفات، لكنها لا تثبت صحتها في الواقع. تُحسم الاعتراضات بالمراجعة البشرية.
Changing these details resets verification. No payouts are executed.|Changing these details resets verification. No payouts are executed.|تغيير هذه البيانات يلغي التوثيق السابق ويتطلب مراجعة جديدة. لا تُنفذ تحويلات مالية.
Existing accepted agreements and bookings are preserved. Owner acceptance is required.|Existing accepted agreements and bookings are preserved. Owner acceptance is required.|تبقى الاتفاقيات المقبولة والحجوزات السابقة محفوظة. يلزم قبول المالك للعرض الجديد.
Company approval is required before Stripe test payment. Deposit is separate at pickup. Times below are Asia/Amman (UTC+03:00).|Company approval is required before Stripe test payment. Deposit is separate at pickup. Times below are Asia/Amman (UTC+03:00).|تلزم موافقة الشركة قبل الدفع عبر Stripe. تُحصّل الوديعة منفصلة عند الاستلام. الأوقات أدناه بتوقيت عمّان (UTC+03:00).
Cancellation: full eligible refund at least 48h before pickup, or within 4h of confirmation and more than 24h before pickup; otherwise 10% at 24–48h, 25% below 24h. Academic demo policy.|Cancellation: full eligible refund at least 48h before pickup, or within 4h of confirmation and more than 24h before pickup; otherwise 10% at 24–48h, 25% below 24h. Academic demo policy.|الإلغاء: استرداد كامل للمبلغ المؤهل قبل الاستلام بـ48 ساعة على الأقل، أو خلال 4 ساعات من التأكيد مع بقاء أكثر من 24 ساعة للاستلام. خلاف ذلك يُخصم 10% عند بقاء 24–48 ساعة، و25% عند بقاء أقل من 24 ساعة. سياسة للعرض الأكاديمي.
Checkout was cancelled. You can return to your booking and retry before its deadline.|Checkout was cancelled. You can return to your booking and retry before its deadline.|أُلغيت عملية الدفع. يمكنك العودة إلى الحجز والمحاولة قبل انتهاء المهلة.
Payment is being verified on the server. This page does not confirm your booking.|Payment is being verified on the server. This page does not confirm your booking.|يجري التحقق من الدفع على الخادم. ظهور هذه الصفحة لا يؤكد الحجز.
Profile saved.|Profile saved.|تم حفظ الملف الشخصي.
Invalid credentials or inactive account.|Invalid credentials or inactive account.|بيانات الدخول غير صحيحة أو الحساب غير نشط.
If this account exists, a password reset link has been sent.|If this account exists, a password reset link has been sent.|إذا كان الحساب موجودًا، فقد أُرسل رابط إعادة تعيين كلمة المرور.
Vehicle is not eligible or available for this period.|Vehicle is not eligible or available for this period.|المركبة غير مؤهلة أو غير متاحة لهذه الفترة.
Required current verified documents are missing.|Required current verified documents are missing.|الوثائق المطلوبة السارية والموثقة غير مكتملة.
Choose a future rental period of at most 365 days.|Choose a future rental period of at most 365 days.|اختر فترة إيجار مستقبلية لا تتجاوز 365 يومًا.
This booking transition is not allowed.|This booking transition is not allowed.|لا يُسمح بتغيير الحجز إلى هذه الحالة.
Booking deadline has passed.|Booking deadline has passed.|انتهت مهلة الحجز.
A rejection reason is required.|A rejection reason is required.|يجب إدخال سبب الرفض.
You cannot deactivate your own account.|You cannot deactivate your own account.|لا يمكنك تعطيل حسابك الخاص.
Administrator accounts are not managed here.|Administrator accounts are not managed here.|لا تُدار حسابات المسؤولين من هذه الصفحة.
Unexpected server response.|Unexpected server response.|استجابة غير متوقعة من الخادم.
Request failed.|Request failed.|تعذر إتمام الطلب.
Forbidden|Forbidden|غير مصرح لك بهذا الإجراء
Unauthenticated.|Unauthenticated.|يرجى تسجيل الدخول.
CSRF token mismatch.|CSRF token mismatch.|انتهت جلسة الصفحة. أعد تحميلها ثم حاول مجددًا.
Too Many Attempts.|Too Many Attempts.|محاولات كثيرة. انتظر قليلًا ثم حاول مجددًا.
JOD|JOD|د.أ
km|km|كم
amman|Amman|عمّان
aqaba|Aqaba|العقبة
irbid|Irbid|إربد
zarqa|Zarqa|الزرقاء`;
for(const row of rows.split('\n')){const [source,en,ar]=row.split('|');add(source,en,ar);if(source.includes('_'))add(source.replaceAll('_',' '),en,ar);}
// Migrate the explicitly bilingual UI labels into one reusable catalog.
for(const file of files(path.join(root,'resources/views'))){const source=fs.readFileSync(file,'utf8');for(const match of source.matchAll(/(?:>|['"])([^<>\n'"{}]+\s\/\s[^<>\n'"{}]+)(?=<|['"]|\{\{)/g)){const raw=match[1].trim();if(raw.includes('@')||raw.includes('=>'))continue;const parts=raw.split(' / ');if(parts.length!==2)continue;const arabic=parts.find(p=>/[\u0600-\u06ff]/.test(p)),english=parts.find(p=>!/[\u0600-\u06ff]/.test(p));if(arabic&&english)add(raw,english,arabic);}}
const en=JSON.parse(fs.readFileSync(path.join(root,'public/assets/lang/en.json'))),ar=JSON.parse(fs.readFileSync(path.join(root,'public/assets/lang/ar.json')));
for(const key of Object.keys(en))if(ar[key]){add(en[key],en[key],ar[key]);add(ar[key],en[key],ar[key]);}
// Runtime labels created with label(en, ar) must also retranslate without a reload.
for(const file of files(path.join(root,'resources/js'))){for(const m of fs.readFileSync(file,'utf8').matchAll(/label\('([^']*)',\s*'([^']*)'\)/g))add(m[1],m[1],m[2]);}
for(const [en,ar] of Object.entries(require('./localization-extra.json')))add(en,en,ar);
add('تم حفظ الرسالة في سجل البريد المحلي للعرض الأكاديمي، ولم تُرسل خارجيًا. Message saved to the local academic mail log; no external email was sent.','Message saved to the local academic mail log; no external email was sent.','تم حفظ الرسالة في سجل البريد المحلي للعرض الأكاديمي، ولم تُرسل خارجيًا.');
fs.writeFileSync(path.join(root,'public/assets/lang/workspace.json'),JSON.stringify(pairs,null,2)+'\n');
console.log(Object.keys(pairs).length+' localized source phrases');
