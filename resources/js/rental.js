import {api,element,label} from './api.js';
const form = document.querySelector('[data-booking-form]');
if (form) {
    const start = form.elements.start_at;
    const end = form.elements.end_at;
    const button = form.querySelector('button[type="submit"]');
    const status = form.querySelector('[role="status"]');
    const summary = document.querySelector('[data-price-summary]');
    const quoteStatus = summary?.querySelector('[data-quote-status]');
    let requestVersion = 0;
    let quotedPeriod = `${start.defaultValue}|${end.defaultValue}`;
    let submitting = false;
    let navigating = false;
    async function refreshQuote() {
        const version = ++requestVersion;
        button.disabled = true;
        quotedPeriod = '';
        if (!start.value || !end.value || end.value <= start.value) {
            if (quoteStatus) quoteStatus.textContent = label('Choose valid pickup and return dates.','اختر تاريخ استلام وإرجاع صالحين.');
            return;
        }
        if (quoteStatus) quoteStatus.textContent = label('Checking availability and price…','جارٍ التحقق من التوفر والسعر…');
        try {
            const query = new URLSearchParams({pickup:start.value, return:end.value});
            const quote = await api(`${form.dataset.quoteUrl}?${query}`);
            if (version !== requestVersion) return;
            for (const [key,value] of Object.entries(quote)) {
                const target = summary?.querySelector(`[data-price="${key}"]`);
                if (target) target.textContent = key === 'days' ? value : `${value} JOD`;
            }
            form.elements.accepted_total.value = quote.total;
            quotedPeriod = `${start.value}|${end.value}`;
            if (quoteStatus) quoteStatus.textContent = label('Price and availability checked.','تم التحقق من السعر والتوفر.');
            button.disabled = submitting;
        } catch (error) {
            if (version !== requestVersion) return;
            if (quoteStatus) quoteStatus.textContent = error.message;
        }
    }
    if (quotedPeriod !== `${start.value}|${end.value}`) refreshQuote();
    window.addEventListener('pageshow', event => { if (event.persisted) { navigating = false; submitting = false; start.readOnly = end.readOnly = false; refreshQuote(); } });
    start.addEventListener('input', refreshQuote);
    end.addEventListener('input', refreshQuote);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submitting || quotedPeriod !== `${start.value}|${end.value}`) return;
        const data = Object.fromEntries(new FormData(form));
        submitting = true;
        button.disabled = true;
        start.readOnly = end.readOnly = true;
        try {
            const result = await api(form.action, {method:'POST', body:data});
            status.textContent = label('Booking request sent. Redirecting…','تم إرسال طلب الحجز. جارٍ الانتقال…');
            const target = new URL(result.redirect, window.location.origin);
            if (target.origin !== window.location.origin || target.pathname !== '/customer/bookings') throw new Error('Invalid booking redirect.');
            navigating = true;
            window.location.assign(target.href);
            return;
        } catch (error) { status.textContent = error.message; await refreshQuote(); }
        finally { if (!navigating) { submitting = false; start.readOnly = end.readOnly = false; button.disabled = !quotedPeriod; } }
    });
}
const bookingStatusLabels = {
    pending: ['Pending review','قيد المراجعة'],
    awaiting_payment: ['Awaiting payment','بانتظار الدفع'],
    confirmed: ['Confirmed','مؤكد'],
    active: ['Rental in progress','التأجير جارٍ'],
    completed: ['Completed','مكتمل'],
    cancelled: ['Cancelled','ملغى'],
    rejected: ['Rejected','مرفوض'],
    expired: ['Expired','منتهي الصلاحية'],
    no_show: ['No-show','لم يحضر'],
};
const paymentStatusLabels = {
    pending: ['Pending','قيد الانتظار'],
    paid: ['Paid','مدفوع'],
    failed: ['Failed','فشل'],
    partially_refunded: ['Partially refunded','مسترد جزئياً'],
    refunded: ['Refunded','مسترد بالكامل'],
    refund_pending: ['Refund pending','الاسترداد قيد المعالجة'],
};
const refundStatusLabels = {
    pending: ['Pending','قيد الانتظار'],
    processing: ['Processing','قيد المعالجة'],
    completed: ['Completed','مكتمل'],
    failed: ['Failed','فشل'],
};
const actionLabels = {
    awaiting_payment: ['Approve booking','اعتماد الحجز'],
    rejected: ['Reject booking','رفض الحجز'],
    cancelled: ['Cancel booking','إلغاء الحجز'],
    active: ['Start rental','بدء التأجير'],
    completed: ['Complete rental','إنهاء التأجير'],
    no_show: ['Mark no-show','تسجيل عدم الحضور'],
};
const localizedStatus = (labels,status) => labels[status] ? label(...labels[status]) : status;
const currencyText = currency => currency==='JOD' ? label('JOD','د.أ') : currency;
const formatCharge = (minor,currency) => {
    const precision=currency==='JOD'?3:2;
    return `${(minor/(10**precision)).toFixed(precision)} ${currencyText(currency)}`;
};
const root=document.querySelector('[data-bookings]');
if(root){
    const output=root.querySelector('[role=status]');
    const list=root.querySelector('[data-list]');
    let currentPage=Number(new URLSearchParams(location.search).get('page'))||1;
    let requestVersion=0;
    output.removeAttribute('data-text-ar');
    output.removeAttribute('data-text-en');
    async function load(page=currentPage){
        currentPage=page;
        const version=++requestVersion;
        output.textContent=label('Loading bookings…','جارٍ تحميل الحجوزات…');
        try{
            const result=await api('/api/v1/bookings?page='+page);
            if(version!==requestVersion)return;
            list.replaceChildren();
            for(const booking of result.data){
                const card=element('article','',{className:'panel booking-card'});
                const heading=element('div','',{className:'booking-card__heading'});
                const reference=element('h2',booking.booking_reference,{dir:'ltr'});
                const statusBadge=element('span',localizedStatus(bookingStatusLabels,booking.status),{className:'booking-status'});
                statusBadge.dataset.status=booking.status;
                heading.append(reference,statusBadge);
                const details=element('div','',{className:'booking-card__details'});
                const locale=document.documentElement.lang==='ar'?'ar-JO':'en-US';
                const dates=`${new Date(booking.start_at).toLocaleString(locale,{timeZone:'Asia/Amman'})} — ${new Date(booking.end_at).toLocaleString(locale,{timeZone:'Asia/Amman'})}`;
                const bookingCurrency=booking.currency||'JOD';
                details.append(
                    element('p',`${booking.car.brand} ${booking.car.model}`),
                    element('p',dates,{dir:'auto'}),
                    element('p',`${booking.total_price} ${currencyText(bookingCurrency)} · ${label('Deposit separately','الوديعة منفصلة')}: ${booking.deposit_amount} ${currencyText(bookingCurrency)}`),
                );
                if(booking.rejection_reason)details.append(element('p',`${label('Reason','السبب')}: ${booking.rejection_reason}`));
                const actions=element('div','',{className:'booking-card__actions'});
                const nextStatuses=root.dataset.role==='customer'
                    ?(['pending','awaiting_payment','confirmed'].includes(booking.status)?['cancelled']:[])
                    :({pending:['awaiting_payment','rejected'],awaiting_payment:['cancelled'],confirmed:['active','cancelled','no_show'],active:['completed']}[booking.status]||[]);
                for(const status of nextStatuses){
                    const button=element('button',localizedStatus(actionLabels,status),{type:'button',className:'button outline'+(status==='cancelled'||status==='rejected'?' booking-action--caution':'')});
                    button.onclick=async()=>{
                        let reason=null;
                        if(status==='cancelled'&&root.dataset.role==='customer'){
                            if(!window.confirm(label('Cancel this booking? Cancellation fees may apply under the booking policy.','هل تريد إلغاء الحجز؟ قد تُطبق رسوم وفق سياسة الحجز.')))return;
                        }else if(status==='rejected'||status==='cancelled'){
                            reason=window.prompt(status==='rejected'?label('Reason for rejection','سبب الرفض'):label('Reason for cancellation','سبب الإلغاء'));
                            if(!reason?.trim())return;
                        }
                        try{await api(`/api/v1/bookings/${booking.id}/status`,{method:'PATCH',body:{status,reason}});await load();}
                        catch(error){output.textContent=error.message;}
                    };
                    actions.append(button);
                }
                if(root.dataset.role==='customer'&&booking.status==='awaiting_payment'){
                    const pay=element('button',label('Pay securely with Stripe','الدفع الآمن عبر Stripe'),{type:'button',className:'button primary'});
                    pay.onclick=async()=>{
                        pay.disabled=true;
                        try{
                            const quote=await api(`/api/v1/bookings/${booking.id}/payment-quote`);
                            if(!window.confirm(`${formatCharge(quote.amount_minor,quote.currency)}. ${label('Rental total','إجمالي الإيجار')}: ${booking.total_price} ${currencyText(bookingCurrency)}. ${label('Deposit is paid separately at pickup. Continue?','تُدفع الوديعة منفصلة عند الاستلام. هل تريد المتابعة؟')}`)){pay.disabled=false;return;}
                            const data=await api(`/api/v1/bookings/${booking.id}/checkout`,{method:'POST',body:quote});
                            location.assign(data.url);
                        }catch(error){output.textContent=error.message;pay.disabled=false;}
                    };
                    actions.append(pay);
                }
                const payments=element('div','',{className:'booking-card__payments'});
                for(const payment of booking.payments||[]){
                    const chargeCurrency=payment.charge_currency||payment.currency;
                    const charged=payment.charge_amount_minor==null?`${payment.amount} ${currencyText(payment.currency)}`:formatCharge(payment.charge_amount_minor,chargeCurrency);
                    const rentalTotal=chargeCurrency!==payment.currency?` · ${label('Rental total','إجمالي الإيجار')}: ${payment.amount} ${currencyText(payment.currency)}`:'';
                    payments.append(element('p',`${label('Payment','الدفع')}: ${localizedStatus(paymentStatusLabels,payment.status)} · ${charged}${rentalTotal}`));
                    for(const refund of payment.refunds||[]){
                        const refunded=refund.charge_amount_minor==null?`${refund.amount} ${currencyText(payment.currency)}`:formatCharge(refund.charge_amount_minor,chargeCurrency);
                        const rentalRefund=chargeCurrency!==payment.currency?` (${refund.amount} ${currencyText(payment.currency)})`:'';
                        payments.append(element('p',`${label('Refund','الاسترداد')}: ${refunded}${rentalRefund} · ${localizedStatus(refundStatusLabels,refund.status)}`));
                    }
                }
                card.append(heading,details);
                if(payments.childElementCount)card.append(payments);
                actions.append(element('a',label('Rental passport & review','جواز الإيجار والتقييم'),{href:'/bookings/'+booking.id+'/passport',className:'button outline'}));
                card.append(actions);
                list.append(card);
            }
            if(!result.data.length){
                const empty=element('section','',{className:'panel bookings-empty'});
                empty.append(element('h2',label('No bookings yet','لا توجد حجوزات بعد')),element('p',root.dataset.role==='customer'?label('Find a car and send your first rental request.','اختر سيارة وأرسل طلب الحجز الأول.'):label('New booking requests will appear here.','ستظهر طلبات الحجز الجديدة هنا.')));
                if(root.dataset.role==='customer')empty.append(element('a',label('Explore cars','استكشف السيارات'),{href:'/cars',className:'button primary'}));
                list.append(empty);
            }
            const navigation=element('div','',{className:'form-actions'});
            for(const [text,next] of [[label('Previous','السابق'),page-1],[label('Next','التالي'),page+1]]){
                const button=element('button',text,{type:'button',className:'button outline',disabled:next<1||next>result.meta.last_page});
                button.onclick=()=>{
                    const url=new URL(location.href);
                    if(next===1)url.searchParams.delete('page');else url.searchParams.set('page',String(next));
                    history.replaceState(null,'',url);
                    load(next);
                };
                navigation.append(button);
            }
            if(result.meta.last_page>1)list.append(navigation);
            output.removeAttribute('data-text-ar');
            output.removeAttribute('data-text-en');
            output.textContent=result.data.length?page+' / '+result.meta.last_page:'';
        }catch(error){
            if(version===requestVersion)output.textContent=error.message;
        }
    }
    document.addEventListener('yalla:language',()=>load(currentPage));
    load(currentPage);
}
const fleet=document.querySelector('[data-fleet]');if(fleet)api('/api/v1/company/cars').then(({data})=>{for(const car of data){const row=element('article','',{className:'panel'});row.append(element('h2',`${car.id} · ${car.brand} ${car.model}`),element('p',`${car.daily_price} JOD · ${car.status} · ${car.verification_status}`));for(const status of ['active','inactive','maintenance']){const button=element('button',status,{type:'button',className:'button outline'});button.onclick=async()=>{try{await api('/api/v1/company/cars/'+car.id,{method:'PATCH',body:{status}});location.reload();}catch(e){fleet.querySelector('[role=status]').textContent=e.message;}};row.append(button);}row.append(element('a','Edit / تعديل',{href:'/company/cars/'+car.id+'/edit',className:'button primary'}));fleet.querySelector('[data-list]').append(row);}}).catch(e=>fleet.querySelector('[role=status]').textContent=e.message);
const comparison = document.querySelector('[data-comparison]');
if (comparison) {
    const inputs = [...document.querySelectorAll('[data-compare]')];
    const params = new URLSearchParams(location.search);
    const storageKey = `yalla.compare.${params.get('city') || ''}.${params.get('pickup') || ''}.${params.get('return') || ''}`;
    const selection = new Map();
    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
        if (Array.isArray(saved)) for (const [id, item] of saved.slice(0,3)) selection.set(String(id), item);
    } catch { /* comparison still works without browser storage */ }
    function renderComparison() {
        comparison.replaceChildren();
        for (const [id,data] of selection) {
            const item = element('article','',{className:'panel'});
            item.append(element('h3',data.name),element('p',`${data.price} JOD / day · ${data.seats} seats`));
            for (const [en,ar,value] of [['Company','الشركة',data.company],['Transmission','ناقل الحركة',data.transmission],['Insurance','التأمين',data.insurance],['Insurance excess','التحمل التأميني',`${data.excess} JOD`],['Mandatory fees','الرسوم الإلزامية',`${data.fees} JOD`],['Deposit','الوديعة',`${data.deposit} JOD`],['Fuel policy','سياسة الوقود',data.fuel]]) {
                item.append(element('p',`${label(en,ar)}: ${value ?? '—'}`));
            }
            const remove = element('button',label('Remove','إزالة'),{type:'button',className:'button outline'});
            remove.onclick = () => { selection.delete(id); sync(); };
            item.append(remove); comparison.append(item);
        }
        if (!selection.size) comparison.append(element('p',label('Select up to three cars.','اختر حتى ثلاث سيارات.')));
    }
    function sync() {
        for (const input of inputs) input.checked = selection.has(input.value);
        try { sessionStorage.setItem(storageKey,JSON.stringify([...selection])); } catch {}
        renderComparison();
    }
    for (const input of inputs) {
        if (selection.has(input.value)) selection.set(input.value,{...input.dataset});
        input.onchange = () => {
            if (input.checked && selection.size < 3) selection.set(input.value,{...input.dataset});
            else if (!input.checked) selection.delete(input.value);
            sync();
        };
    }
    document.addEventListener('yalla:language',renderComparison);
    sync();
}
