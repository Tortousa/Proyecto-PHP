<?php

namespace App\Console\Commands;

use App\Mail\StatsReportMail;
use App\Models\Car;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class CarsStats extends Command
{
    protected $signature = 'app:cars-stats';
    protected $description = 'Shows fleet and customer statistics and emails a report to the administrator';

    public function handle(): void
    {
        $total     = Car::count();
        $published = Car::whereNotNull('published_at')->count();
        $drafts    = Car::whereNull('published_at')->count();
        $avgPrice  = Car::whereNotNull('published_at')->avg('daily_rate') ?? 0;
        $users     = User::customers()->count();

        $this->table(
            [__('Metric'), __('Value')],
            [
                [__('Total vehicles'),         $total],
                [__('In the catalogue'),       $published],
                [__('Out of the catalogue'),   $drafts],
                [__('Average daily rate (€)'), number_format($avgPrice, 2)],
                [__('Registered customers'),   $users],
            ]
        );

        $admin = User::where('rol', 'admin')->first();

        if ($admin) {
            Mail::to($admin->email)->send(
                new StatsReportMail($total, $published, $drafts, (float) $avgPrice, $users)
            );
            $this->info(__('Report sent to :email.', ['email' => $admin->email]));
        } else {
            $this->warn(__('No administrator was found to send the report to.'));
        }
    }
}
