<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\PasswordResetFailed;
use App\Http\Responses\PasswordResetLinkRequested;
use App\Models\User;
use App\Support\VisitorNetwork;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkRequested::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkRequested::class);
        $this->app->bind(FailedPasswordResetResponse::class, PasswordResetFailed::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        // A reset link is as good as a password, so it always points at the site's own address,
        // never at whatever host name the request claimed to be for.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ], absolute: false));
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('livewire.auth.login'));
        Fortify::verifyEmailView(fn () => view('livewire.auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('livewire.auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('livewire.auth.confirm-password'));
        Fortify::registerView(fn () => view('livewire.auth.register'));
        Fortify::resetPasswordView(fn () => view('livewire.auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('livewire.auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        // Every account form together (log in, sign up, forgotten password and so on), set in
        // config/fortify.php. The limits below stop guesses at one account; this one stops
        // somebody working through a list of accounts. Logging out always works.
        RateLimiter::for('account-forms', function (Request $request) {
            if ($request->isMethodSafe() || $request->routeIs('logout')) {
                return Limit::none();
            }

            $visitor = VisitorNetwork::key($request);

            return [
                Limit::perMinute(20)->by('minute|'.$visitor),
                Limit::perHour(100)->by('hour|'.$visitor),
            ];
        });

        // The hourly limit is there because a six-digit code can be guessed given enough time.
        RateLimiter::for('two-factor', fn (Request $request) => [
            Limit::perMinute(5)->by('minute|'.$request->session()->get('login.id')),
            Limit::perHour(20)->by('hour|'.$request->session()->get('login.id')),
        ]);

        // Nobody can guess a passkey, so this only keeps the load down.
        RateLimiter::for('passkeys', fn (Request $request) => Limit::perMinute(30)->by(VisitorNetwork::key($request)));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(app(LoginRateLimiter::class)->throttleKeyFor($request)));
    }
}
