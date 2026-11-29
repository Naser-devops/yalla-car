<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\DatabaseTestCase;

class DocumentsTest extends DatabaseTestCase
{
    public function test_replacement_preserves_history_and_optional_issue_date(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();
        $this->actingAs($company->owner);
        $payload = ['type' => 'business_license', 'expires_at' => today()->addYear()->toDateString(), 'file' => UploadedFile::fake()->create('first.pdf', 10, 'application/pdf')];
        $id = $this->postJson('/api/v1/companies/'.$company->id.'/documents', $payload)->assertCreated()->json('data.id');
        $payload['file'] = UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf');
        $this->postJson('/api/v1/companies/'.$company->id.'/documents', $payload)->assertCreated();
        $this->assertNotNull(CompanyDocument::find($id)->superseded_at);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->patchJson('/api/v1/documents/companies/'.$id, ['status' => 'verified'])->assertUnprocessable();
    }

    public function test_verified_document_remains_current_until_replacement_approval(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $url = '/api/v1/companies/'.$company->id.'/documents';
        $payload = ['type' => 'business_license', 'expires_at' => today()->addYear()->toDateString()];
        $old = $this->actingAs($company->owner)->postJson($url, $payload + ['file' => UploadedFile::fake()->create('old.pdf', 10, 'application/pdf')])->assertCreated()->json('data.id');
        $this->actingAs($admin)->patchJson('/api/v1/documents/companies/'.$old, ['status' => 'verified'])->assertOk();
        $new = $this->actingAs($company->owner)->postJson($url, $payload + ['file' => UploadedFile::fake()->create('new.pdf', 10, 'application/pdf')])->assertCreated()->json('data.id');
        $this->assertNull(CompanyDocument::findOrFail($old)->superseded_at);
        $this->actingAs($admin)->patchJson('/api/v1/documents/companies/'.$new, ['status' => 'verified'])->assertOk();
        $this->assertNotNull(CompanyDocument::findOrFail($old)->superseded_at);
    }

    public function test_document_reminder_deduplication(): void
    {
        Notification::fake();
        $company = Company::factory()->create();
        $doc = new CompanyDocument;
        $doc->forceFill(['company_id' => $company->id, 'type' => 'business_license', 'file_path' => 'fixture.pdf', 'mime_type' => 'application/pdf', 'file_size' => 1, 'expires_at' => today()->addDays(30), 'status' => 'verified']);
        $doc->save();
        $this->artisan('documents:remind')->assertSuccessful();
        $this->artisan('documents:remind')->assertSuccessful();
        Notification::assertSentToTimes($company->owner, WorkflowNotification::class, 1);
    }

    public function test_private_upload_review_and_tenant_isolation(): void
    {
        Storage::fake('local');
        $company = Company::factory()->create();
        $other = User::factory()->create(['role' => 'company']);
        $this->actingAs($other)->getJson('/api/v1/companies/'.$company->id.'/documents')->assertForbidden();
        $this->actingAs($company->owner);
        $id = $this->postJson('/api/v1/companies/'.$company->id.'/documents', ['type' => 'business_license', 'file' => UploadedFile::fake()->create('license.pdf', 10, 'application/pdf'), 'issued_at' => '2026-01-01', 'expires_at' => '2030-01-01'])->assertCreated()->json('data.id');
        $this->actingAs($other)->getJson('/api/v1/documents/companies/'.$id.'/file')->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->patchJson('/api/v1/documents/companies/'.$id, ['status' => 'verified'])->assertOk();
        $this->get('/api/v1/documents/companies/'.$id.'/file')->assertOk();
        $this->patchJson('/api/v1/admin/companies/'.$company->id, ['status' => 'approved'])->assertUnprocessable();
    }
}
