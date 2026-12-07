<?php

use App\Mail\NewMessageMail;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

test('contact form labels subject field correctly', function () {
    $response = $this->get('/');

    $response
        ->assertSee('for="subject"', false)
        ->assertSee('Subject');
});

test('contact form stores message and sends notification', function () {
    Mail::fake();

    $response = $this->post('/contact', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'subject' => 'Project inquiry',
        'message' => 'Please send more information.',
    ]);

    $response
        ->assertSessionHas('success', 'Pesan berhasil dikirim!')
        ->assertRedirect('/');

    $this->assertDatabaseHas('messages', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'subject' => 'Project inquiry',
    ]);

    Mail::assertSent(NewMessageMail::class, function (NewMessageMail $mail) {
        return $mail->hasTo('dhikzzportfolio@gmail.com')
            && $mail->contactMessage->subject === 'Project inquiry'
            && $mail->contactMessage->message === 'Please send more information.';
    });
});

test('contact form rejects invalid input without storing a message', function () {
    $response = $this->from('/#contact')->post('/contact', [
        'name' => '',
        'email' => 'not-an-email',
        'message' => '',
    ]);

    $response
        ->assertSessionHasErrors(['name', 'email', 'message'])
        ->assertRedirect('/#contact');

    $this->assertDatabaseCount('messages', 0);
});

test('contact form throttles repeated submissions', function () {
    Mail::fake();

    $payload = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'message' => 'Please send more information.',
    ];

    foreach (range(1, 5) as $attempt) {
        $this->post('/contact', $payload)->assertRedirect('/');
    }

    $this->post('/contact', $payload)->assertTooManyRequests();
});

test('admin projects page renders projects without timestamps', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    Project::withoutTimestamps(fn () => Project::create([
        'title' => 'Legacy project',
        'slug' => 'legacy-project',
        'description' => 'Imported project without timestamps.',
    ]));

    $this->actingAs($admin)
        ->get('/admin/projects')
        ->assertOk()
        ->assertSee('Legacy project');
});

test('contact form keeps message when SMTP sending fails', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP unavailable'));

    $this->post('/contact', [
        'name' => 'SMTP Failure User',
        'email' => 'smtp-failure@example.com',
        'message' => 'Store this message even when email fails.',
    ])
        ->assertRedirect('/')
        ->assertSessionHas('warning');

    $this->assertDatabaseHas('messages', [
        'email' => 'smtp-failure@example.com',
        'message' => 'Store this message even when email fails.',
    ]);
});
