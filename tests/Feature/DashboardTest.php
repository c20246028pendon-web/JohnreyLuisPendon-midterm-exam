<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }

    public function test_authenticated_users_can_visit_each_parking_data_table(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            '/parking/drivers' => 'Drivers',
            '/parking/zones' => 'Floors and zones',
            '/parking/slots' => 'Parking slots',
            '/parking/tickets' => 'Parking tickets',
            '/parking/payments' => 'Payments',
        ] as $uri => $title) {
            $this->get($uri)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('parking/data')
                    ->where('title', $title));
        }
    }

    public function test_authenticated_users_can_open_reservations_table_and_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/parking/reservations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('parking/data')
                ->where('title', 'Reservations'));

        $this->get('/parking/reservations/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('parking/reservations/create')
                ->has('slots'));
    }
}
