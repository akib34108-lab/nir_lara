<?php

namespace Tests\Feature;

use App\Models\ContactInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactInquiryReply;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ContactInquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_contact_submission_is_validated_and_saved_as_new(): void
    {
        $this->postJson('/api/public/contact-inquiries', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);

        $response = $this->postJson('/api/public/contact-inquiries', [
            'name' => 'Test Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Project inquiry',
            'message' => 'Please share more details.',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('contact_inquiries', [
            'name' => 'Test Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Project inquiry',
            'status' => ContactInquiry::STATUS_NEW,
        ]);
    }

    public function test_admin_can_view_update_and_delete_inquiries(): void
    {
        $permissions = [
            'contact-inquiries-list',
            'contact-inquiries-view',
            'contact-inquiries-edit',
            'contact-inquiries-delete',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $inquiry = ContactInquiry::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Subject',
            'message' => 'Message',
            'status' => ContactInquiry::STATUS_NEW,
        ]);

        $this->actingAs($user)
            ->get(route('contact-inquiries.show', $inquiry))
            ->assertOk();

        $this->assertDatabaseHas('contact_inquiries', [
            'id' => $inquiry->id,
            'status' => ContactInquiry::STATUS_READ,
        ]);

        $this->actingAs($user)
            ->put(route('contact-inquiries.update', $inquiry), [
                'status' => ContactInquiry::STATUS_REPLIED,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('contact_inquiries', [
            'id' => $inquiry->id,
            'status' => ContactInquiry::STATUS_REPLIED,
        ]);

        $this->actingAs($user)
            ->delete(route('contact-inquiries.destroy', $inquiry))
            ->assertRedirect();

        $this->assertDatabaseMissing('contact_inquiries', ['id' => $inquiry->id]);
    }

    public function test_admin_routes_require_contact_inquiry_permissions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('contact-inquiries.index'))
            ->assertForbidden();
    }

    public function test_admin_can_reply_to_inquiry_email(): void
    {
        Mail::fake();

        foreach ([
            'contact-inquiries-list',
            'contact-inquiries-view',
            'contact-inquiries-edit',
            'contact-inquiries-delete',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user = User::factory()->create();
        $user->givePermissionTo([
            'contact-inquiries-view',
            'contact-inquiries-edit',
        ]);

        $inquiry = ContactInquiry::create([
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Project details',
            'message' => 'Please send project details.',
            'status' => ContactInquiry::STATUS_READ,
        ]);

        $this->actingAs($user)
            ->post(route('contact-inquiries.reply', $inquiry), [
                'subject' => 'Re: Project details',
                'message' => 'Thank you for contacting Nirmanic.',
            ])
            ->assertRedirect(route('contact-inquiries.show', $inquiry));

        Mail::assertSent(ContactInquiryReply::class, function (ContactInquiryReply $mail) use ($inquiry) {
            return $mail->hasTo($inquiry->email)
                && $mail->replySubject === 'Re: Project details';
        });

        $this->assertDatabaseHas('contact_inquiries', [
            'id' => $inquiry->id,
            'status' => ContactInquiry::STATUS_REPLIED,
        ]);
    }
}
