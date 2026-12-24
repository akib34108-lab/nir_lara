<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_notification_stores_its_payload_and_opening_it_marks_it_read(): void
    {
        $user = User::factory()->create();
        $url = route('home', [], false);

        $user->notify(new SystemNotification('Test title', 'Test message', $url));
        $notification = $user->notifications()->sole();

        $this->assertSame('Test title', $notification->data['title']);
        $this->assertSame('Test message', $notification->data['message']);
        $this->assertSame($url, $notification->data['url']);

        $this->actingAs($user)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('home'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_notification_click_rejects_external_redirect_urls(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification(
            $user,
            'External URL',
            false,
            'https://example.invalid/'
        );

        $this->actingAs($user)
            ->post(route('notifications.open', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_notification_listing_filters_and_paginates_only_the_signed_in_users_records(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        for ($index = 1; $index <= 16; $index++) {
            $this->createNotification($user, ($index % 2 === 0 ? 'Read ' : 'Unread ').$index, $index % 2 === 0);
        }
        $this->createNotification($otherUser, 'Another user notification');

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertDontSee('Another user notification');

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'read']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications) => $notifications->count() === 8
                && $notifications->every(fn ($notification) => $notification->read_at !== null));

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertViewHas('notifications', fn ($notifications) => $notifications->count() === 8
                && $notifications->every(fn ($notification) => $notification->read_at === null));
    }

    public function test_only_owners_can_open_mark_or_delete_a_notification(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $this->createNotification($owner, 'Private notice');

        $this->actingAs($otherUser)
            ->post(route('notifications.open', $notification->id))
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->delete(route('notifications.destroy', $notification->id))
            ->assertNotFound();

        $this->assertNotNull($owner->notifications()->find($notification->id));
    }

    public function test_mark_all_as_read_changes_only_the_authenticated_users_unread_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $unread = $this->createNotification($user, 'Unread');
        $read = $this->createNotification($user, 'Already read', true);
        $otherUnread = $this->createNotification($otherUser, 'Other user unread');

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull($unread->fresh()->read_at);
        $this->assertNotNull($read->fresh()->read_at);
        $this->assertNull($otherUnread->fresh()->read_at);
    }

    public function test_an_owner_can_mark_a_single_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user, 'Mark this read');

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_individual_and_bulk_deletion_are_limited_to_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $first = $this->createNotification($user, 'Delete this');
        $this->createNotification($user, 'Delete all');
        $otherNotification = $this->createNotification($otherUser, 'Keep this');

        $this->actingAs($user)
            ->delete(route('notifications.destroy', $first->id))
            ->assertRedirect();

        $this->assertNull($user->notifications()->find($first->id));
        $this->assertSame(1, $user->notifications()->count());

        $this->actingAs($user)
            ->delete(route('notifications.destroy-all'))
            ->assertRedirect();

        $this->assertSame(0, $user->notifications()->count());
        $this->assertNotNull($otherUser->notifications()->find($otherNotification->id));
    }

    public function test_notification_management_requires_authentication(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    private function createNotification(
        User $user,
        string $title,
        bool $read = false,
        ?string $url = null
    ) {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SystemNotification::class,
            'data' => [
                'title' => $title,
                'message' => 'Message for '.$title,
                'url' => $url,
            ],
            'read_at' => $read ? now() : null,
        ]);
    }
}
