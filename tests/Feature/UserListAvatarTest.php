<?php

namespace Tests\Feature;

use App\Livewire\Users\UserList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UserListAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_list_shows_round_photo_or_initials(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/maria.jpg', 'img');

        $viewer = User::factory()->create(['name' => 'Admin Geral']);
        $viewer->forceFill(['is_super_admin' => true])->save();
        $withPhoto = User::factory()->create(['name' => 'Maria Souza']);
        $withPhoto->forceFill(['profile_photo_path' => 'profile-photos/maria.jpg'])->save();
        User::factory()->create(['name' => 'Joao Pedro Lima']);
        User::factory()->create(['name' => 'Carla Dias'])
            ->forceFill(['profile_photo_path' => 'profile-photos/apagada.jpg'])->save();

        $this->actingAs($viewer);

        Livewire::test(UserList::class)
            ->assertSeeHtml('src="/storage/profile-photos/maria.jpg?v=')
            ->assertSeeHtml('alt="Maria Souza"')
            ->assertSeeHtml('<span aria-hidden="true">JP</span>')
            ->assertSeeHtml('<span aria-hidden="true">CD</span>')
            ->assertDontSeeHtml('profile-photos/apagada.jpg')
            ->assertSeeHtml('rounded-full');
    }
}
