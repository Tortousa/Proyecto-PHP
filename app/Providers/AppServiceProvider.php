<?php

namespace App\Providers;

use App\Events\CarPublished;
use App\Events\RentalDecided;
use App\Events\RentalRequested;
use App\Events\RentalReturned;
use App\Events\StaffAccountCreated;
use App\Events\UserRegistered;
use App\Listeners\NotifyBranchOfRentalRequest;
use App\Listeners\NotifyCarPublished;
use App\Listeners\NotifyCustomerOfRentalDecision;
use App\Listeners\SendInvoiceToCustomer;
use App\Listeners\SendEmailVerification;
use App\Listeners\SendStaffInvitation;
use App\Listeners\SendWelcomeMail;
use App\Models\Branch;
use App\Models\Car;
use App\Models\FuelType;
use App\Models\Rental;
use App\Models\User;
use App\Models\WorkOrder;
use App\Policies\BranchPolicy;
use App\Policies\CarPolicy;
use App\Policies\RentalPolicy;
use App\Policies\UserPolicy;
use App\Policies\WorkOrderPolicy;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Registramos qué listener escucha cada evento
        Event::listen(UserRegistered::class, SendWelcomeMail::class);
        Event::listen(UserRegistered::class, SendEmailVerification::class);
        Event::listen(CarPublished::class, NotifyCarPublished::class);
        Event::listen(RentalRequested::class, NotifyBranchOfRentalRequest::class);
        Event::listen(RentalDecided::class, NotifyCustomerOfRentalDecision::class);
        Event::listen(RentalReturned::class, SendInvoiceToCustomer::class);
        Event::listen(StaffAccountCreated::class, SendStaffInvitation::class);

        // Registramos las políticas de acceso
        Gate::policy(Car::class, CarPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Rental::class, RentalPolicy::class);
        Gate::policy(WorkOrder::class, WorkOrderPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);

        // Inyecta $fuelTypes automáticamente solo en el componente de filtros
        View::composer('components.car-filters', function ($view) {
            $view->with('fuelTypes', FuelType::all());
        });
    }
}
