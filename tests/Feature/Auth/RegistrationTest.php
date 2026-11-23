<?php

<<<<<<< HEAD
use App\Models\User;
=======
>>>>>>> 2f69df1bd05cb22bbc35f51210491c91039f0121
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

<<<<<<< HEAD
    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    $this->assertAuthenticatedAs($user);
=======
    $this->assertAuthenticated();
>>>>>>> 2f69df1bd05cb22bbc35f51210491c91039f0121
    $response->assertRedirect(route('dashboard', absolute: false));
});
