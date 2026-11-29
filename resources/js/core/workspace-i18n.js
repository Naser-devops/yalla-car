// Translate text nodes without replacing controls, event handlers, or entered values.
const records = new WeakMap();
let catalog = {};
const lang = () => document.documentElement.lang === 'ar' ? 'ar' : 'en';
const exact = value => catalog[value]?.[lang()] ?? value;
const patterns = [
    [/^(.*) JOD · Deposit separately: (.*) JOD$/, ['$1 JOD · Deposit separately: $2 JOD','$1 د.أ · الوديعة منفصلة: $2 د.أ']],
    [/^Payment (.*): (\w+) · (.*) (\w+)$/, ['$1: Payment · $2 · $3 $4','$1: دفعة · $2 · $3 $4']],
    [/^Refund: (.*) JOD · (\w+)$/, ['Refund: $1 JOD · $2','استرداد: $1 د.أ · $2']],
    [/^(.*) JOD \/ day · (.*) seats · (.*) JOD deposit$/, ['$1 JOD / day · $2 seats · $3 JOD deposit','$1 د.أ / يوم · $2 مقاعد · وديعة $3 د.أ']],
    [/^(.*) JOD \/ day · (.*) seats$/, ['$1 JOD / day · $2 seats','$1 د.أ / يوم · $2 مقاعد']],
    [/^(.*) JOD \/ day$/, ['$1 JOD / day','$1 د.أ / يوم']],
    [/^Rules-based match: (.*)$/, ['Rules-based match: $1','نسبة المطابقة وفق القواعد: $1']],
    [/^Agreement commission: (.*)% of rental amount\.$/, ['Agreement commission: $1% of rental amount.','عمولة الاتفاقية: $1% من مبلغ الإيجار.']],
    [/^I accept version (.*) \/ أوافق على الاتفاقية$/, ['I accept agreement version $1','أوافق على إصدار الاتفاقية $1']],
    [/^Status \/ الحالة: (.*)$/, ['Status: $1','الحالة: $1']],
    [/^Current: (.*) · (.*)$/, ['Current: $1 · $2','الحالة الحالية: $1 · $2']],
    [/^Company: (.*) · Customer: (.*)$/, ['Company: $1 · Customer: $2','الشركة: $1 · العميل: $2']],
    [/^Offer issued: (.*)$/, ['Offer issued: $1','تم إصدار العرض: $1']],
    [/^Insurance excess \/ التحمل: (.*) JOD$/, ['Insurance excess: $1 JOD','التحمل التأميني: $1 د.أ']],
    [/^Deposit collected separately at pickup \/ الوديعة منفصلة عند الاستلام: (.*) JOD$/, ['Deposit collected separately at pickup: $1 JOD','تُحصّل الوديعة منفصلة عند الاستلام: $1 د.أ']],
    [/^Mandatory fee \/ الرسوم: (.*) JOD$/, ['Mandatory fee: $1 JOD','الرسوم الإلزامية: $1 د.أ']],
    [/^جواز الإيجار \/ Rental passport · (.*)$/, ['Rental passport · $1','جواز الإيجار · $1']],
    [/^رقم الشركة \/ Company ID$/, ['Company ID','رقم الشركة']],
    [/^رقم السيارة \/ Car ID$/, ['Car ID','رقم السيارة']],
    [/^The (.+) field is required\.$/, ['The $1 field is required.','حقل $1 مطلوب.']],
    [/^The (.+) field must be a valid email address\.$/, ['The $1 field must be a valid email address.','يجب إدخال بريد إلكتروني صالح في حقل $1.']],
    [/^The (.+) field must be at least (.+) characters\.$/, ['The $1 field must be at least $2 characters.','يجب ألا يقل حقل $1 عن $2 أحرف.']],
    [/^The (.+) field must not be greater than (.+) characters\.$/, ['The $1 field must not be greater than $2 characters.','يجب ألا يتجاوز حقل $1 عدد $2 أحرف.']],
    [/^The (.+) field confirmation does not match\.$/, ['The $1 field confirmation does not match.','تأكيد حقل $1 غير مطابق.']],
    [/^The (.+) has already been taken\.$/, ['The $1 has already been taken.','قيمة $1 مستخدمة مسبقًا.']],
    [/^The selected (.+) is invalid\.$/, ['The selected $1 is invalid.','قيمة $1 المحددة غير صالحة.']],
    [/^The (.+) field must be a number\.$/, ['The $1 field must be a number.','يجب أن يكون حقل $1 رقمًا.']],
];
export function localize(source) {
    if (typeof source !== 'string') return source;
    const value = source.trim();
    if (catalog[value]) return source.replace(value, exact(value));
    for (const [pattern, translations] of patterns) {
        const match = value.match(pattern);
        if (match) return translations[lang()==='ar'?1:0].replace(/\$(\d+)/g, (_, n) => exact(match[Number(n)]));
    }
    // Composed record summaries use explicit separators; never rewrite arbitrary substrings.
    if (value.includes('\n')) return value.split('\n').map(localize).join('\n');
    if (value.includes(' · ')) return value.split(' · ').map(localize).join(' · ');
    if (/^[\d.,\s]+ JOD$/.test(value)) return lang()==='ar'?value.replace('JOD','د.أ'):value;
    if (/^[\d.,\s]+ km$/.test(value)) return lang()==='ar'?value.replace('km','كم'):value;
    return source;
}
window.YallaLocalize = localize;
function renderWorkspace() {
    observer.disconnect();
    // An option without an explicit value submits its text. Freeze the original value first.
    document.querySelectorAll('option:not([value])').forEach(option=>option.setAttribute('value',option.textContent.trim()));
    document.querySelectorAll('[data-text-ar][data-text-en]').forEach(node=>{node.textContent=node.dataset[lang()==='ar'?'textAr':'textEn'];});
    const walker=document.createTreeWalker(document.documentElement,NodeFilter.SHOW_TEXT);
    while(walker.nextNode()) {
        const node=walker.currentNode;
        if(node.parentElement?.closest('script,style,textarea,[data-i18n],[data-no-translate],[data-text-ar],[data-language-toggle]'))continue;
        const previous=records.get(node);
        const source=previous?.result===node.data?previous.source:node.data;
        const result=localize(source);
        records.set(node,{source,result});
        if(node.data!==result)node.data=result;
    }
    document.querySelectorAll('[placeholder],[aria-label],[title]').forEach(node=>{
        if(node.matches('[data-language-toggle],[data-no-translate]'))return;
        for(const attribute of ['placeholder','aria-label','title']){
            if(!node.hasAttribute(attribute))continue;
            const key='l10n'+attribute;
            if(!node[key])node[key]=node.getAttribute(attribute);
            node.setAttribute(attribute,localize(node[key]));
        }
    });
    if (!document.querySelector('title')?.dataset.i18n) {
        const heading=document.querySelector('h1');
        if(heading)document.title=heading.textContent.trim()+' | Yalla Car';
    }
    observer.observe(document.documentElement,{childList:true,subtree:true,characterData:true});
}
const observer=new MutationObserver(renderWorkspace);
export async function loadWorkspaceTranslations() {
    const response=await fetch(`${document.documentElement.dataset.langBase}/workspace.json`);
    if(!response.ok)throw new Error('Workspace translations unavailable');
    catalog=await response.json();
    renderWorkspace();
}
document.addEventListener('yalla:language',renderWorkspace);
