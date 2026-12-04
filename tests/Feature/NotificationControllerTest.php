<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_only_their_notifications_and_can_mark_them_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $notification = Notification::create([
            'user_id' => $user->id,
            'judul' => 'Pengaduan diproses',
            'pesan' => 'Laporan sedang ditangani.',
        ]);
        Notification::create([
            'user_id' => $otherUser->id,
            'judul' => 'Privat',
            'pesan' => 'Notifikasi pengguna lain.',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Pengaduan diproses')
            ->assertDontSeeText('Notifikasi pengguna lain.');

        $this->post(route('notifications.read', $notification))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->dibaca_pada);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $notification = Notification::create([
            'user_id' => $otherUser->id,
            'judul' => 'Privat',
            'pesan' => 'Notifikasi pengguna lain.',
        ]);

        $this->actingAs($user)
            ->post(route('notifications.read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->dibaca_pada);
    }

    public function test_user_can_mark_all_of_their_notifications_read_without_affecting_other_users(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $firstNotification = Notification::create([
            'user_id' => $user->id,
            'judul' => 'Pertama',
            'pesan' => 'Notifikasi belum dibaca.',
        ]);
        $secondNotification = Notification::create([
            'user_id' => $user->id,
            'judul' => 'Kedua',
            'pesan' => 'Notifikasi lain belum dibaca.',
        ]);
        $otherNotification = Notification::create([
            'user_id' => $otherUser->id,
            'judul' => 'Pengguna lain',
            'pesan' => 'Tidak boleh berubah.',
        ]);

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertNotNull($firstNotification->fresh()->dibaca_pada);
        $this->assertNotNull($secondNotification->fresh()->dibaca_pada);
        $this->assertNull($otherNotification->fresh()->dibaca_pada);
    }

    public function test_clicking_a_complaint_notification_opens_the_complaint_and_marks_it_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $user->id,
            'nomor' => 'NOTIFICATION-001',
            'judul' => 'Kursi rusak',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Kursi perlu diperbaiki.',
            'status' => 'menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $notification = Notification::create([
            'user_id' => $user->id,
            'complaint_id' => $complaintId,
            'judul' => 'Pengaduan baru',
            'pesan' => 'Pengaduan NOTIFICATION-001 sedang ditangani.',
        ]);

        $this->actingAs($user)
            ->post(route('notifications.open', $notification))
            ->assertRedirect(route('user.complaints.show', $complaintId));

        $this->assertNotNull($notification->fresh()->dibaca_pada);
    }

    public function test_user_cannot_open_another_users_complaint_notification(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $complaintId = DB::table('pengaduans')->insertGetId([
            'user_id' => $otherUser->id,
            'nomor' => 'NOTIFICATION-PRIVATE-001',
            'judul' => 'Pengaduan privat',
            'lokasi' => 'Ruang kelas',
            'deskripsi' => 'Tidak boleh dibuka oleh pengguna lain.',
            'status' => 'menunggu',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $notification = Notification::create([
            'user_id' => $otherUser->id,
            'complaint_id' => $complaintId,
            'judul' => 'Pengaduan baru',
            'pesan' => 'Pengaduan privat.',
        ]);

        $this->actingAs($user)
            ->post(route('notifications.open', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->dibaca_pada);
    }
}
