<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountHead;
use App\Models\Distributor;
use App\Models\DistributorEmployee;
use App\Models\DistributorEmployeeSalary;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DistributorEmployeeTest extends TestCase
{
    use DatabaseTransactions;

    protected User $distUser;
    protected Distributor $distributor;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'Distributor Portal', 'guard_name' => 'web']);

        $this->distUser = User::factory()->create([
            'usertype' => 'distributor',
        ]);
        $this->distUser->givePermissionTo('Distributor Portal');

        $this->distributor = Distributor::create([
            'user_id'         => $this->distUser->id,
            'name'            => 'Test Distributor Staff',
            'code'            => 'DIST-EMP-' . rand(1000, 9999),
            'status'          => 'active',
        ]);
    }

    public function test_distributor_can_create_list_filter_update_and_delete_employees(): void
    {
        $this->actingAs($this->distUser);

        // Index loads
        $this->get(route('distributor.employees.index'))->assertStatus(200);

        // Create employee
        $this->post(route('distributor.employees.store'), [
            'name'         => 'Bilal Ahmed',
            'designation'  => 'Van Driver',
            'salary'       => 35000,
            'phone'        => '03001119988',
            'cnic'         => '42101-9988776-1',
            'joining_date' => '2026-12-01',
            'address'      => 'Saddar Karachi',
        ])->assertRedirect();

        $emp = DistributorEmployee::where('distributor_id', $this->distributor->id)
            ->where('name', 'Bilal Ahmed')
            ->firstOrFail();

        $this->assertStringStartsWith('DEMP-', $emp->employee_code);
        $this->assertEquals(35000.0, $emp->salary);
        $this->assertEquals('active', $emp->status);

        // Search & status filters work
        $this->get(route('distributor.employees.index', ['search' => 'Bilal', 'status' => 'active']))
            ->assertStatus(200)
            ->assertSee('Bilal Ahmed');

        // Update employee
        $this->post(route('distributor.employees.update', $emp->id), [
            'name'        => 'Bilal Ahmed Khan',
            'designation' => 'Senior Driver',
            'salary'      => 40000,
            'status'      => 'inactive',
        ])->assertRedirect();

        $emp->refresh();
        $this->assertEquals('Bilal Ahmed Khan', $emp->name);
        $this->assertEquals('Senior Driver', $emp->designation);
        $this->assertEquals(40000.0, $emp->salary);
        $this->assertEquals('inactive', $emp->status);

        // Delete employee
        $this->delete(route('distributor.employees.destroy', $emp->id))->assertRedirect();
        $this->assertDatabaseMissing('distributor_employees', ['id' => $emp->id]);
    }

    public function test_cross_distributor_isolation_and_booker_restriction_on_employees(): void
    {
        $otherUser = User::factory()->create(['usertype' => 'distributor']);
        $otherUser->givePermissionTo('Distributor Portal');
        $otherDist = Distributor::create([
            'user_id' => $otherUser->id,
            'name'    => 'Other Dist Emp',
            'code'    => 'DIST-OE-' . rand(1000, 9999),
            'status'  => 'active',
        ]);

        $otherEmp = DistributorEmployee::create([
            'distributor_id' => $otherDist->id,
            'employee_code'  => DistributorEmployee::generateCode(),
            'name'           => 'Other Staff',
            'status'         => 'active',
        ]);

        $this->actingAs($this->distUser);
        $this->post(route('distributor.employees.update', $otherEmp->id), ['name' => 'Hacked'])->assertStatus(404);
        $this->delete(route('distributor.employees.destroy', $otherEmp->id))->assertStatus(404);

        // Order Booker cannot access employees
        $booker = User::factory()->create([
            'usertype'       => 'order_booker',
            'distributor_id' => $this->distributor->id,
        ]);
        $booker->givePermissionTo('Distributor Portal');

        $this->actingAs($booker);
        $this->get(route('distributor.employees.index'))->assertRedirect(route('distributor.booker.create'));
    }

    public function test_distributor_can_pay_and_reverse_employee_salary(): void
    {
        $this->actingAs($this->distUser);

        $head = AccountHead::first() ?? AccountHead::create(['name' => 'Cash & Bank']);
        $account = Account::create([
            'distributor_id'  => $this->distributor->id,
            'head_id'         => $head->id,
            'account_code'    => 'ACC-SAL-' . rand(100, 999),
            'title'           => 'Salary Cash Account',
            'type'            => 'Debit',
            'status'          => 1,
            'opening_balance' => 100000.00,
        ]);

        // Account with status=1 appears in Employees, Vendors, and Purchase Create dropdowns
        $this->get(route('distributor.employees.index'))->assertStatus(200)->assertSee('Salary Cash Account');
        $this->get(route('distributor.vendors.index'))->assertStatus(200)->assertSee('Salary Cash Account');
        $this->get(route('distributor.purchases.create'))->assertStatus(200)->assertSee('Salary Cash Account');

        $emp = DistributorEmployee::create([
            'distributor_id' => $this->distributor->id,
            'employee_code'  => DistributorEmployee::generateCode(),
            'name'           => 'Salman Driver',
            'designation'    => 'Driver',
            'salary'         => 30000,
            'status'         => 'active',
        ]);

        // Pay salary
        $this->post(route('distributor.employees.salary.store', $emp->id), [
            'salary_month'   => '2026-12',
            'payment_date'   => '2026-12-16',
            'amount'         => 30000,
            'account_id'     => $account->id,
            'payment_method' => 'cash',
            'notes'          => 'December salary',
        ])->assertRedirect();

        $salary = DistributorEmployeeSalary::where('distributor_employee_id', $emp->id)->firstOrFail();
        $this->assertStringStartsWith('ESAL-', $salary->voucher_no);
        $this->assertEquals(30000.0, $salary->amount);

        $account->refresh();
        $this->assertEquals(70000.0, (float) $account->opening_balance);

        // History page loads
        $this->get(route('distributor.employees.salaries', $emp->id))
            ->assertStatus(200)
            ->assertSee($salary->voucher_no);

        // Reverse salary
        $this->delete(route('distributor.employees.salary.destroy', $salary->id))->assertRedirect();
        $this->assertDatabaseMissing('distributor_employee_salaries', ['id' => $salary->id]);

        $account->refresh();
        $this->assertEquals(100000.0, (float) $account->opening_balance);
    }
}
