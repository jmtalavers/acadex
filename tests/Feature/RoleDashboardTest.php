<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_staff_dashboard_shows_role_relevant_quick_views(): void
    {
        $expectations = [
            Role::SuperAdministrator->value => ['admin', 'User accounts'],
            Role::SchoolAdministrator->value => ['admin', 'Faculty proposals', 1],
            Role::Registrar->value => ['registrar', 'Pending applications', 1],
            Role::AccountingStaff->value => ['accounting', 'Outstanding balance'],
            Role::DepartmentHead->value => ['department', 'Departments'],
            Role::Faculty->value => ['faculty', 'Assigned subjects'],
        ];

        foreach ($expectations as $roleName => $expectation) {
            [$portal, $cardTitle] = $expectation;
            $cardIndex = $expectation[2] ?? 0;
            $user = User::factory()->create();
            $user->syncRoles([Role::from($roleName)]);

            $this->actingAs($user)->get('/'.$portal)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('workspace')
                ->where('portal', $portal)
                ->has('quickViews', fn (Assert $cards) => $cards->where($cardIndex.'.title', $cardTitle)->etc())
            );
        }
    }

    public function test_accounting_dashboard_links_to_its_finance_ledger(): void
    {
        $user = User::factory()->create();
        $user->syncRoles([Role::AccountingStaff]);

        $this->actingAs($user)->get('/accounting')->assertInertia(fn (Assert $page) => $page
            ->component('workspace')
            ->where('quickLinks.0.href', '/accounting/ledger')
            ->where('financeNotice', null)
        );
    }
}
