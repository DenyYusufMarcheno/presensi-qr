<?php

use App\Enums\UserRole;
use App\Mail\StudentTemporaryPasswordMail;
use App\Models\ImportBatch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('student import creates accounts with a random password and logs a mailable', function () {
    Mail::fake();
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $file = UploadedFile::fake()->createWithContent(
        'students.csv',
        "nama,email,npm,telegram_chat_id\n".
        "Budi Santoso,budi@student.example.ac.id,21010001,\n"
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'mahasiswa', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('status', 'Impor berhasil. 1 baris disimpan.');

    $student = User::query()->where('email', 'budi@student.example.ac.id')->firstOrFail();
    expect($student->role)->toBe(UserRole::Mahasiswa)
        ->and($student->must_change_password)->toBeTrue()
        ->and(Hash::check('password', $student->password))->toBeFalse()
        ->and($student->npm_nidn)->toBe('21010001')
        ->and($student->telegram_chat_id)->toBeNull()
        ->and(ImportBatch::firstOrFail()->status)->toBe('success');

    Mail::assertSent(StudentTemporaryPasswordMail::class, function (StudentTemporaryPasswordMail $mail) use ($student): bool {
        return $mail->hasTo($student->email)
            && $mail->temporaryPassword !== ''
            && Hash::check($mail->temporaryPassword, $student->password);
    });
});

test('CSV uploads with a text plain MIME type are accepted by their CSV extension', function () {
    Mail::fake();
    $administrator = User::factory()->create(['role' => UserRole::Administrator]);
    $temporaryFile = UploadedFile::fake()->createWithContent(
        'temporary.csv',
        "nama,email,npm,telegram_chat_id\n".
        "Uji Mahasiswa,uji.mhs@example.com,99990001,\n"
    );
    $file = new UploadedFile(
        $temporaryFile->getPathname(),
        'mahasiswa_uji.csv',
        'text/plain',
        UPLOAD_ERR_OK,
        true,
    );

    $this->actingAs($administrator)
        ->from(route('admin.master-data.import.create'))
        ->post(route('admin.master-data.import.store'), ['jenis' => 'mahasiswa', 'file' => $file])
        ->assertRedirect(route('admin.master-data.import.create'))
        ->assertSessionHas('status', 'Impor berhasil. 1 baris disimpan.');

    expect(User::query()->where('npm_nidn', '99990001')->exists())->toBeTrue();
});

test('flagged users are redirected to password change until they update it', function () {
    $user = User::factory()->create([
        'password' => 'temporary-password',
        'must_change_password' => true,
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'temporary-password',
    ])->assertRedirect(route('password.change', absolute: false));

    $this->get(route('dashboard'))
        ->assertRedirect(route('password.change', absolute: false));
    $this->get(route('profile.edit'))
        ->assertRedirect(route('password.change', absolute: false));
    $this->get(route('password.change'))->assertOk();

    $this->put(route('password.update'), [
        'current_password' => 'temporary-password',
        'password' => 'new-secure-password',
        'password_confirmation' => 'new-secure-password',
    ])->assertRedirect(route('dashboard', absolute: false));

    expect($user->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check('new-secure-password', $user->fresh()->password))->toBeTrue();

    $logoutUser = User::factory()->create(['must_change_password' => true]);
    $this->actingAs($logoutUser)->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});

test('seeded accounts do not require a password change', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('must_change_password', true)->count())->toBe(0);
});
