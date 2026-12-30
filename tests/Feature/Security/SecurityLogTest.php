<?php

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Mockery\MockInterface;

/** Registra no canal "security" as mensagens esperadas (o sentry lê esse log para detectar ataques). */
function securityLogger(): MockInterface
{
    $logger = Mockery::mock();
    Log::shouldReceive('channel')->with('security')->andReturn($logger);

    return $logger;
}

it('logs the IP and a hash of the e-mail (never the e-mail) on a failed login', function () {
    $user = User::factory()->create();
    $logger = securityLogger();
    $logger->shouldReceive('warning')->once()->with('Auth failure', Mockery::on(
        fn ($context) => $context['ip'] === '127.0.0.1'
            && $context['email_hash'] === hash('sha256', $user->email)
            && ! array_key_exists('email', $context)
            && ! array_key_exists('password', $context),
    ));

    $this->post(route('login'), ['email' => $user->email, 'password' => Str::random(16)])
        ->assertSessionHasErrors('email');
});

it('logs the IP and the path without the query string on a 404', function () {
    $logger = securityLogger();
    $logger->shouldReceive('warning')->once()->with('404 não encontrado', Mockery::on(
        fn ($context) => $context['ip'] === '127.0.0.1' && $context['path'] === '/rota-inexistente',
    ));

    $this->get('/rota-inexistente?signature=segredo')->assertNotFound();
});
