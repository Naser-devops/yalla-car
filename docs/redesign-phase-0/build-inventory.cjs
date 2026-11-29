const fs=require('node:fs'),path=require('node:path');
const root=__dirname;
const inventory=JSON.parse(fs.readFileSync(path.join(root,'evidence/frontend-inventory.json'),'utf8'));
const audit=JSON.parse(fs.readFileSync(path.join(root,'evidence/browser-audit.json'),'utf8'));
for(const name of fs.readdirSync(path.join(root,'evidence')).filter(n=>/^verified-(customer|company|admin)\.json$/.test(n))) audit.push(...JSON.parse(fs.readFileSync(path.join(root,'evidence',name),'utf8')).map(r=>({...r,verified:true})));
const plans=[
['/','public/home','2','Automotive editorial hero, real search, consistent featured-card grid, factual benefits/process, company invitation.'],
['/about','public/about','2','Clear marketplace story with restrained editorial hierarchy; retain existing factual content.'],
['/contact','public/contact','2','Focused contact form, visible validation and delivery status; retain actual support information.'],
['/faq','public/faq','2','Readable native disclosure list with useful grouping and keyboard access.'],
['/for-companies','public/for-companies','2','Partnership narrative and genuine onboarding requirements; one clear registration CTA.'],
['/terms','public/terms','2','Readable legal document with section navigation; preserve policy meaning and content.'],
['/privacy','public/privacy','2','Consistent long-form reading layout and clear information hierarchy.'],
['/login','auth/login','2','Calm sign-in layout, accessible customer/company tabs, visible password/error states.'],
['/register','auth/register','2','Short customer form, stable labels, grouped validation; preserve payload.'],
['/company/register','auth/register-company','2','Grouped company/contact/account information with clear progress and document expectations.'],
['/admin/login','auth/admin-login','2','Reserved administrative sign-in using shared form primitives and existing authentication.'],
['/forgot-password','auth/forgot','2','Single-task recovery form; maintain non-enumerating server feedback.'],
['/reset-password/{token}','auth/reset','2','Secure reset form, confirmation visibility and precise server error presentation.'],
['/email/verify','auth/verify-email','2','Clear check-inbox action, resend status, sign-out and verified redirect behavior.'],
['/company/pending-approval','auth/pending-approval','2 / 5','Approval status and real next steps; show rejection/review state only when supported.'],
['404','errors/404','2','Concise missing-page explanation, working home/search links and shared navigation.'],
['/cars','public/search','3','Date-context bar, result count, equal cards, desktop filters, mobile drawer, preserved sorting/pagination.'],
['Comparison within /cars','rental.js + public/search','3','Compact selected-items tray and aligned comparison attributes; preserve three-item limit and date-scoped storage.'],
['/smart-finder','public/finder','3','Guided single form with clearly labelled trip purpose/budget/seats/dates and actual recommendation reasons.'],
['/cars/details?car={id}','public/car-details','3','Prominent real gallery, key facts, company/policies/reviews, clear server price and sticky booking summary.'],
['/booking?car={id}','customer/booking','3','Step context, driver/date form, separate deposit and accepted total, clear request-not-confirmation semantics.'],
['/payments/success','customer/payment-result','3','Verification-pending message with link to actual booking/payment state; never imply webhook success from URL.'],
['/payments/cancel','customer/payment-result','3','Clear interrupted-checkout status and valid next step through existing booking page.'],
['/customer/bookings','customer/my-bookings + rental.js','4','Readable booking records with status, next action, price/currency, payments/refunds and passport access.'],
['/customer/profile','customer/profile','4','Personal information form using shared field/error patterns; retain email-change behavior.'],
['/bookings/{booking}/passport','customer/passport','4 / 5 / 6','Pickup/return evidence, role-specific confirmation/dispute, image comparison and eligible review form.'],
['/company/dashboard','company/dashboard','5','Split long workspace into clear overview/profile/document/agreement/bank sections within existing route.'],
['/company/cars','company/cars/index + rental.js','5','Compact fleet rows with image/identity, verification/status and existing edit/actions.'],
['/company/cars/create','company/cars/create','5','Logical identity/specification/pricing/policy/location form groups; preserve all fields and features.'],
['/company/cars/{car}/edit','company/cars/create + workflows.js','5','Reuse create form; distinguish saved data, documents/images and availability block management.'],
['/company/bookings','company/bookings/index + rental.js','5','Prioritize requests requiring decisions, reasons, rental status and passport access without new transition rules.'],
['/company/earnings','company/earnings + workflows.js','5','Actual completed-rental financial measures with basis text; no payout or projected revenue claims.'],
['/admin/dashboard','admin/dashboard + admin.js','6','Prioritized real counts, gross-captured label, recent bookings and readable activity stream.'],
['/admin/companies/approvals','admin/companies/approvals','6','Review queue, document review, bank review and agreement offers with explicit decision context.'],
['/admin/companies','admin/companies/index','6','Reusable searchable/status-filtered table, accessible edit dialog and archive confirmation.'],
['/admin/cars','admin/cars/index','6','Vehicle identity/status/verification table with safe entity-specific edit fields.'],
['/admin/users','admin/users/index','6','Clear user directory, status and edits; retain protected Admin behavior and password omission on unchanged edits.'],
['/admin/bookings','admin/bookings/index','6','Readable historical booking records; do not add generic state editing or invented details APIs.'],
['/admin/payments','admin/payments + workflows.js','6','Actual payment records, refund form and financial basis; separate charged currency, rental amount and commission.'],
];
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const slug=r=>r.verified?'verified-'+r.role+'-'+r.url.replace(/[^a-z0-9]+/gi,'-'):(r.role+'-'+(r.url==='/'?'home':r.url)).replace(/[^a-z0-9]+/gi,'-');
let html=`<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>YALLA CAR Phase 0 inventory</title><style>body{font:16px/1.6 system-ui;color:#182321;background:#f5f3ed;margin:0}main{max-width:1280px;margin:auto;padding:32px}h1{font-size:36px}h2{margin-top:50px}a{color:#183f36}table{width:100%;border-collapse:collapse;background:white;font-size:14px}th,td{padding:12px;border-bottom:1px solid #d3d8d2;text-align:left;vertical-align:top}code{overflow-wrap:anywhere}small{color:#59635f}.scroll{overflow:auto}.note{border-left:3px solid #a1472d;padding:12px 18px;background:white}summary{cursor:pointer;padding:12px;background:white;border-bottom:1px solid #d3d8d2}details div{padding:15px}ul{padding-left:20px}@media(max-width:600px){main{padding:16px}h1{font-size:28px}}</style><main><p>YALLA CAR / PHASE 0 / 28 NOVEMBER 2026</p><h1>Inventory, evidence &amp; page plan</h1><p><a href="REPORT.md">Audit report</a> · <a href="DESIGN-DIRECTION.html">Proposed visual direction</a> · <a href="INTEGRATION.md">Integration contract</a></p><p class="note">Baseline role attempts below used the original documented demo accounts. Redirects to /email/verify are blocked coverage, not screenshots of dashboards. Dedicated QA accounts have since been registered through the UI; their verified-role audit will be appended when access is ready.</p><h2>Browser baseline</h2><p>Six-width Arabic measurements plus English 390 px. Click screenshots for full resolution.</p><div class="scroll"><table><thead><tr><th>Role / requested route</th><th>Observed destination</th><th>HTTP</th><th>Screenshots</th><th>Findings</th></tr></thead><tbody>`;
for(const r of audit){if(!r.views)continue;html+=`<tr><td>${esc(r.role)}${r.verified?' — verified session':''}<br><code>${esc(r.url)}</code></td><td><code>${esc(r.finalUrl)}</code>${r.finalUrl==='/email/verify'&&r.url!=='/email/verify'?'<br><strong>Verification gate only</strong>':''}</td><td>${r.status}</td><td><a href="screenshots/${slug(r)}-ar-1440.png">AR 1440</a> · <a href="screenshots/${slug(r)}-ar-390.png">AR 390</a> · <a href="screenshots/${slug(r)}-en-390.png">EN 390</a></td><td>${r.views.some(v=>v.overflow)?'Overflow':'No measured page overflow'}<br>${esc(r.axe.map(x=>x.id).join(', '))}</td></tr>`;}
html+='</tbody></table></div><h2>Page-by-page redesign plan</h2><p>Proposal only. Existing route scope is preserved. Embedded features stay in their current authorized workflows.</p><div class="scroll"><table><thead><tr><th>Existing surface</th><th>Template / module</th><th>Phase</th><th>Proposed work</th></tr></thead><tbody>';
for(const p of plans)html+='<tr>'+p.map(x=>'<td>'+esc(x)+'</td>').join('')+'</tr>';
html+='</tbody></table></div><p class="note">No separate routes currently exist for a customer overview, notifications inbox, standalone customer payment history, admin settings, review moderation dashboard or chart-based analytics. Existing reviews/payments/activities/settings are embedded as documented. New backend capability is outside the frozen redesign scope.</p><h2>Complete frontend source inventory</h2><p>64 Blade templates, 12 JavaScript source files, 5 CSS source files, plus 8 public language/image assets. Build output and favicon are tracked separately in the rollback archive/manifests.</p>';
for(const f of inventory){html+=`<details><summary><code>${esc(f.file)}</code> <small>— ${f.bytes.toLocaleString()} bytes${f.lines?' / '+f.lines+' lines':''}</small></summary><div><p><a href="../../${esc(f.file)}">Open source</a></p>${f.includes.length?'<p><strong>Includes/layout:</strong> '+esc(f.includes.join(', '))+'</p>':''}${f.fields.length?'<p><strong>Literal fields:</strong> '+esc(f.fields.join(', '))+'</p>':''}${f.hooks.length?'<p><strong>Hooks:</strong> '+esc(f.hooks.join(', '))+'</p>':''}<p>Dynamic loops, JS-built fields and endpoint lines: <a href="evidence/frontend-inventory.json">machine-readable inventory</a>.</p></div></details>`;}
html+='<h2>Verification evidence</h2><ul>'+['laravel-tests.txt','build.txt','browser-audit.json','frontend-inventory.json','frontend-manifest.json','frozen-manifest.json','frontend-verification.json','frozen-verification.json','routes.json','packages.json','module-exports.json','performance.json'].map(f=>`<li><a href="evidence/${f}">${f}</a></li>`).join('')+'</ul><p><a href="rollback/frontend-baseline.zip">Frontend rollback archive</a> — excludes secrets, database and uploads.</p></main></html>';
fs.writeFileSync(path.join(root,'INVENTORY.html'),html);
