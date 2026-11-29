import {api, element, label} from './api.js';
const root = document.querySelector('[data-admin-module]');
const fieldSets = {
 users: ['name','email','phone','password','status'],
 companies: ['name','owner_id','registration_number','founded_year','declared_fleet_size','email','phone','city','address','description','status','rejection_reason'],
 cars: ['company_id','brand','model','year','registration_number','category','transmission','fuel_type','seats','daily_price','deposit_amount','insurance_description','insurance_excess','mandatory_fee','fuel_policy','pickup_city','pickup_location','description','status','verification_status']
};
const options = {category:['economy','family','suv','luxury'],transmission:['automatic','manual'],fuel_type:['petrol','diesel','hybrid','electric'],verification_status:['pending','verified','rejected']};
const statuses = {users:['active','inactive','suspended'],companies:['pending','approved','rejected','suspended','archived'],cars:['inactive','active','maintenance'],bookings:['pending','awaiting_payment','confirmed','active','completed','cancelled','rejected','expired','no_show'],payments:['pending','paid','failed','partially_refunded','refunded','refund_pending']};
if (root) {
 const kind=root.dataset.adminModule, endpoint='/api/v1/admin/'+kind, form=root.querySelector('form'), tbody=root.querySelector('tbody'), output=root.querySelector('[role=status]'), dialog=root.querySelector('dialog'); let page=1, lastPage=1, editing=null;
 const status=root.querySelector('[name=filter_status]'); statuses[kind].forEach(s=>status.append(element('option',s,{value:s})));
 function edit(record=null) {
  editing=record?.id; form.replaceChildren();
  for(const key of fieldSets[kind]||[]) {
   if(editing&&['owner_id','company_id'].includes(key)) continue;
   const wrap=element('div','',{className:'field'}), title=element('label',key.replaceAll('_',' '),{htmlFor:'edit-'+key}); const choices=key==='status'?statuses[kind]:options[key];
   const input=element(choices?'select':'input','',{id:'edit-'+key,name:key}); if(choices)choices.forEach(v=>input.append(element('option',v,{value:v})));
   else input.type=key==='password'?'password':key==='email'?'email':'text'; input.value=record?.[key]??(choices?choices[0]:'');
   wrap.append(title,input);form.append(wrap);
  }
  form.append(element('p','',{role:'status'}),element('button',label('Save','حفظ'),{type:'submit',className:'button primary'}));dialog.showModal();
 }
 root.querySelector('[data-create]')?.addEventListener('click',()=>edit());
 root.querySelector('[data-close]')?.addEventListener('click',()=>dialog.close());
 form?.addEventListener('submit',async e=>{e.preventDefault();const button=form.querySelector('button');button.disabled=true;const data=Object.fromEntries(new FormData(form));if(editing&&!data.password)delete data.password;
  try{await api(endpoint+(editing?'/'+editing:''),{method:editing?'PATCH':'POST',body:data});dialog.close();await load();}catch(error){form.querySelector('[role=status]').textContent=error.message;}finally{button.disabled=false;}
 });
 async function load(){ output.textContent=label('Loading…','جارٍ التحميل…');
  try{const query=new URLSearchParams({page,search:root.querySelector('[name=search]').value,status:status.value,direction:root.querySelector('[name=direction]').value});const result=await api(endpoint+'?'+query);lastPage=result.meta.last_page;tbody.replaceChildren();
   for(const row of result.data){const tr=element('tr','');for(const value of [row.id,row.name||[row.brand,row.model].filter(Boolean).join(' ')||row.booking_reference||row.payment_reference,row.status,row.email||row.total_price||row.daily_price||row.amount||''])tr.append(element('td',String(value??'')));
    const actions=element('td','');if(fieldSets[kind]){const editButton=element('button',label('Edit','تعديل'),{type:'button',className:'button outline'});editButton.onclick=()=>edit(row);const archive=element('button',label('Archive','أرشفة'),{type:'button',className:'button outline'});archive.onclick=async()=>{if(!confirm(label('Archive this record?','أرشفة هذا السجل؟')))return;try{await api(endpoint+'/'+row.id,{method:'DELETE'});await load();}catch(error){output.textContent=error.message;}};actions.append(editButton,archive);}else actions.append(element('span',label('Historical record','سجل تاريخي')));tr.append(actions);tbody.append(tr);}
   output.textContent=result.data.length?`${page} / ${lastPage} · ${result.meta.total}`:label('No matching records.','لا توجد سجلات مطابقة.');
  }catch(error){output.textContent=error.message;}
 }
 root.querySelector('[data-search]').onclick=()=>{page=1;load();};root.querySelector('[data-prev]').onclick=()=>{if(page>1){page--;load();}};root.querySelector('[data-next]').onclick=()=>{if(page<lastPage){page++;load();}};load();
}
const dashboard=document.querySelector('[data-admin-dashboard]');
if(dashboard)api('/api/v1/admin/dashboard').then(data=>{
 for(const [key,count]of Object.entries(data.counts))dashboard.querySelector(`[data-count="${key}"]`).textContent=count;
 dashboard.querySelector('[data-count=paid]').textContent=data.paid_jod+' JOD';
 for(const row of data.recent_bookings){const tr=element('tr','');[row.booking_reference,row.driver_name,row.start_at,row.total_price+' JOD',row.status].forEach(value=>tr.append(element('td',value)));dashboard.querySelector('tbody').append(tr);}
 const list=dashboard.querySelector('[data-activities]');data.activities.forEach(row=>list.append(element('li',row.created_at+' · '+row.description)));
 dashboard.querySelector('[role=status]').textContent=label('Database records loaded.','تم تحميل البيانات.');
}).catch(error=>dashboard.querySelector('[role=status]').textContent=error.message);
