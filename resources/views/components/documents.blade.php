<section class="panel" data-documents="{{ $kind }}" data-review="{{ auth()->user()->role->value === 'admin' ? 'true' : 'false' }}">
<h2>الوثائق الخاصة / Private documents</h2>
<div class="field"><label>رقم {{ $kind === 'companies' ? 'الشركة / Company' : 'السيارة / Car' }} ID<input type="number" min="1" name="parent_id" value="{{ $parentId ?? '' }}"></label></div><button type="button" class="button outline" data-load>عرض / Load</button>
<p role="status"></p><div data-list></div>
<form method="post" enctype="multipart/form-data" class="form-grid">
<div class="field"><label>النوع / Type<select name="type">@foreach($kind === 'companies' ? ['company_registration','business_license','transport_license','tax_certificate','signatory_id','authorization_letter','bank_proof'] : ['vehicle_registration','insurance_policy'] as $type)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select></label></div>
<div class="field"><label>ملف / File<input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required></label></div>
<div class="field"><label>تاريخ الإصدار / Issued<input type="date" name="issued_at"></label></div><div class="field"><label>تاريخ الانتهاء / Expires<input type="date" name="expires_at"></label></div>
<button type="submit" class="button primary">رفع وثيقة / Upload</button></form>
</section>
