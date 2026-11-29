<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Support\Facades\DB;
use Tests\DatabaseTestCase;
use Tests\Fixtures;

class WorkflowNotificationTest extends DatabaseTestCase
{
    use Fixtures;

    public function test_workflow_mail_uses_the_configured_default_mailer_and_specific_company_copy(): void
    {
        $message = (new WorkflowNotification('company.approved', 'Company #12'))
            ->toMail(User::factory()->make());

        $this->assertNull($message->mailer);
        $this->assertSame('YALLA CAR · company approved', $message->subject);
        $this->assertContains('Your company account has been approved.', $message->introLines);
    }

    public function test_company_approval_and_rejection_are_recorded_as_notification_events(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = Company::factory()->create();

        $this->actingAs($admin)->patchJson('/api/v1/admin/companies/'.$pending->id, [
            'status' => 'rejected',
            'rejection_reason' => 'Required documents are missing.',
        ])->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'company.rejected',
            'subject_type' => $pending->getMorphClass(),
            'subject_id' => $pending->id,
        ]);

        $car = $this->eligibleCar();
        $company = $car->company;
        $company->status = 'rejected';
        $company->save();

        $this->patchJson('/api/v1/admin/companies/'.$company->id, ['status' => 'approved'])->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'company.approved',
            'subject_type' => $company->getMorphClass(),
            'subject_id' => $company->id,
        ]);
        $this->assertSame('approved', $company->fresh()->status->value);
        $this->assertSame(2, DB::table('activity_logs')->whereIn('action', ['company.approved', 'company.rejected'])->count());
    }
}
