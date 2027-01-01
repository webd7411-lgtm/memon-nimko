<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function distributor()
    {
        return $this->hasOne(Distributor::class);
    }

    public function assignedDistributor()
    {
        return $this->belongsTo(Distributor::class, 'distributor_id');
    }

    /**
     * Resolve the first Distributor Portal route name this user is permitted to visit.
     */
    public function firstAllowedPortalRoute(): string
    {
        $map = [
            'Portal Dashboard'           => 'distributor.dashboard',
            'Portal Secondary Sales'     => 'distributor.sales.create',
            'Portal Stock'               => 'distributor.stock.index',
            'Portal Products'            => 'distributor.products.index',
            'Portal Demand Orders'       => 'distributor.orders.index',
            'Portal Customers'           => 'distributor.customers.index',
            'Portal Customer Payments'   => 'distributor.customer_payments.index',
            'Portal Shop Bookings'       => 'distributor.shop_bookings.index',
            'Portal Booker Interface'    => 'distributor.booker.create',
            'Portal Sales Returns'       => 'distributor.returns.index',
            'Portal Purchases'           => 'distributor.purchases.index',
            'Portal Vendors'             => 'distributor.vendors.index',
            'Portal Employees'           => 'distributor.employees.index',
            'Portal Company Ledger'      => 'distributor.company_ledger.index',
            'Portal Payments to Company' => 'distributor.payments.index',
            'Portal Claims'              => 'distributor.claims.index',
            'Portal Accounts'            => 'distributor.accounts.index',
            'Portal Expenses'            => 'distributor.expenses.index',
        ];

        foreach ($map as $permission => $routeName) {
            try {
                if ($this->can($permission)) {
                    return $routeName;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return 'distributor.dashboard';
    }
}
