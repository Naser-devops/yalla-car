const fs=require('fs');
for(const file of ['resources/views/company/cars/create.blade.php','resources/views/public/car-details.blade.php','resources/views/public/search.blade.php']){
 let s=fs.readFileSync(file,'utf8');
 s=s.replaceAll('{{ $feature->name_ar }} / {{ $feature->name_en }}',`<span data-text-ar="{{ ['air-conditioning'=>'تكييف الهواء','bluetooth'=>'بلوتوث','child-seat'=>'مقعد طفل'][$feature->slug] ?? $feature->name_ar }}" data-text-en="{{ $feature->name_en }}">{{ $feature->name_ar }}</span>`);
 fs.writeFileSync(file,s);
}
let s=fs.readFileSync('resources/js/rental.js','utf8');
s=s.replace("confirm(`TEST ONLY: ${(quote.amount_minor/(10**quote.precision)).toFixed(quote.precision)} ${quote.currency}. Ledger: ${booking.total_price} JOD. Deposit separately at pickup. Continue?`)","confirm(`${label('TEST ONLY','تجريبي فقط')}: ${(quote.amount_minor/(10**quote.precision)).toFixed(quote.precision)} ${quote.currency}. ${label('Ledger','المبلغ المسجل')}: ${booking.total_price} ${label('JOD','د.أ')}. ${label('Deposit separately at pickup. Continue?','الوديعة منفصلة عند الاستلام. هل تريد المتابعة؟')}`)");
fs.writeFileSync('resources/js/rental.js',s);
