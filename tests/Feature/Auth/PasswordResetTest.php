
<?php

use App\Models\User;
use App\Notifications\PasswordResetNotification;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $response = $this->post('/forgot-password', [
        'email' => $user->email,
    ]);

    $response->assertSessionHasNoErrors();

    Notification::assertSentTo(
        $user,
        PasswordResetNotification::class
    );
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', [
        'email' => $user->email,
    ]);

    Notification::assertSentTo(
        $user,
        PasswordResetNotification::class,
        function ($notification) use ($user) {

            $property = new ReflectionProperty(
                $notification,
                'token'
            );

            $token = $property->getValue($notification);

            $response = $this->get(
                '/reset-password/' . urlencode($token) .
                '?email=' . urlencode($user->email)
            );

            $response->assertStatus(200);

            return true;
        }
    );
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', [
        'email' => $user->email,
    ]);

    Notification::assertSentTo(
        $user,
        PasswordResetNotification::class,
        function ($notification) use ($user) {

            $property = new ReflectionProperty(
                $notification,
                'token'
            );

            $token = $property->getValue($notification);

            $response = $this->post('/reset-password', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        }
    );

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
