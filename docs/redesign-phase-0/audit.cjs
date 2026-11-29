// Read-only UI baseline. Login uses documented local demo accounts; no business mutations.
const {chromium}=require('playwright');
const {AxeBuilder}=require('@axe-core/playwright');
const fs=require('node:fs');
const path=require('node:path');
const out=__dirname;
const base='http://127.0.0.1:8000';
(async()=>{
 const browser=await chromium.launch({headless:true});
 const resume=process.argv.includes('--roles');
 const records=resume?JSON.parse(fs.readFileSync(path.join(out,'evidence/browser-audit.json'),'utf8')):[];
 for(const role of (resume?['customer','company','admin']:['public','customer','company','admin'])){
  const context=await browser.newContext({viewport:{width:1440,height:1000}});
  const page=await context.newPage();
  if(role!=='public'){
   await page.goto(base+'/login');
   await page.locator('[name=email]:visible').fill(role+'@yalla.test');
   await page.locator('[name=password]:visible').fill('YallaDemo!2026');
   await page.locator('button[type=submit]:visible').click();
   await page.waitForTimeout(1200);
   if(new URL(page.url()).pathname==='/login'){records.push({role,blocked:'Documented demo login did not succeed'});await context.close();continue;}
  }
  let urls=role==='public'?['/','/cars','/cars/details?car=1','/about','/contact','/faq','/for-companies','/terms','/privacy','/smart-finder','/login','/register','/company/register','/admin/login','/forgot-password','/reset-password/phase-zero-invalid-token','/phase-zero-not-found']:
    role==='customer'?['/customer/bookings','/customer/profile','/booking?car=1','/payments/success','/payments/cancel','/email/verify']:
    role==='company'?['/company/dashboard','/company/cars','/company/cars/create','/company/bookings','/company/earnings','/company/pending-approval']:
    ['/admin/dashboard','/admin/companies/approvals','/admin/companies','/admin/cars','/admin/users','/admin/bookings','/admin/payments'];
  if(role==='customer'){
   const data=await (await page.request.get(base+'/api/v1/bookings',{headers:{Accept:'application/json'}})).json();
   for(const booking of (data.data||[]).slice(0,2))urls.push('/bookings/'+booking.id+'/passport');
  }
  if(role==='company'){
   const data=await (await page.request.get(base+'/api/v1/company/cars',{headers:{Accept:'application/json'}})).json();
   if(data.data?.[0])urls.push('/company/cars/'+data.data[0].id+'/edit');
  }
  for(const url of urls){
   const errors=[],failed=[];
   const error=e=>errors.push(e.message);
   const response=r=>{if(r.status()>=400)failed.push({url:r.url().replace(base,''),status:r.status()});};
   page.on('pageerror',error);page.on('response',response);
   const res=await page.goto(base+url,{waitUntil:'networkidle'});
   const slug=(role+'-'+(url==='/'?'home':url)).replace(/[^a-z0-9]+/gi,'-');
   const record={role,url,finalUrl:page.url().replace(base,''),status:res.status(),title:await page.title(),errors,failed,views:[]};
   for(const width of [360,390,768,1024,1440,1920]){
    await page.setViewportSize({width,height:1000});
    const layout=await page.evaluate(()=>({overflow:document.documentElement.scrollWidth>innerWidth,brokenImages:[...document.images].filter(i=>!i.complete||i.naturalWidth===0).map(i=>i.getAttribute('src')),lang:document.documentElement.lang,dir:document.documentElement.dir}));
    record.views.push({width,...layout});
    if([390,1440].includes(width))await page.screenshot({path:path.join(out,'screenshots',slug+'-ar-'+width+'.png'),fullPage:true});
   }
   await page.setViewportSize({width:1440,height:1000});
   const axe=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();
   record.axe=axe.violations.map(v=>({id:v.id,impact:v.impact,description:v.description,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}));
   record.headings=await page.locator('h1,h2').allTextContents();
   await page.evaluate(()=>{window.YallaPreferences?.setLanguage('en');localStorage.setItem('yallacar.language','en');});
   await page.reload({waitUntil:'networkidle'});
   record.english={lang:await page.locator('html').getAttribute('lang'),dir:await page.locator('html').getAttribute('dir')};
   await page.setViewportSize({width:390,height:1000});
   record.english.overflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth);
   await page.screenshot({path:path.join(out,'screenshots',slug+'-en-390.png'),fullPage:true});
   await page.evaluate(()=>localStorage.setItem('yallacar.language','ar'));
   page.off('pageerror',error);page.off('response',response);
   records.push(record);fs.writeFileSync(path.join(out,'evidence/browser-audit.json'),JSON.stringify(records,null,2));
   console.log(role,url,res.status(),'axe',record.axe.length,'overflow',record.views.filter(v=>v.overflow).map(v=>v.width).join(','));
  }
  await context.close();
 }
 await browser.close();
})().catch(e=>{console.error(e);process.exitCode=1;});
