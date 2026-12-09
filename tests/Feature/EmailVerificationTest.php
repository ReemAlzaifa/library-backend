<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00'));
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Sara',
            'phone' => '0988000001',
            'email' => 'sara@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ], $override);
    }

    private function makeUser(string $phone, ?string $email, bool $verified): User
    {
        $user = (new User)->forceFill([
            'name' => 'User ' . $phone,
            'phone' => $phone,
            'email' => $email,
            'email_verified_at' => $verified ? now() : null,
            'password' => '123456',
            'role' => 'borrower',
            'locale' => 'en',
        ]);
        $user->save();

        return $user;
    }

    // آخر كود انبعت لهالإيميل (من الـ Mailable المسجّل)
    private function sentCode(string $email): string
    {
        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function ($mail) use ($email, &$code) {
            if ($mail->hasTo($email)) {
                $code = $mail->code;
            }

            return true;
        });
        $this->assertNotNull($code);

        return $code;
    }

    private function wrongCode(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    public function test_register_creates_an_unverified_account_without_a_token_and_sends_a_code(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'sara@example.com')
            ->assertJsonPath('data.user.role', 'borrower')
            ->assertJsonMissingPath('data.token');

        $this->assertDatabaseHas('users', [
            'phone' => '0988000001',
            'email' => 'sara@example.com',
            'email_verified_at' => null,
        ]);
        Mail::assertSent(VerificationCodeMail::class, 1);
    }

    public function test_verify_email_confirms_the_account_and_returns_a_token(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(201);
        $code = $this->sentCode('sara@example.com');

        $this->postJson('/api/v1/auth/verify-email', ['phone' => '0988000001', 'code' => $code])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'email']]]);

        $this->assertNotNull(User::where('phone', '0988000001')->value('email_verified_at'));
        $this->assertDatabaseCount('email_verifications', 0);
    }

    public function test_wrong_codes_are_limited_to_five_attempts(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(201);
        $code = $this->sentCode('sara@example.com');

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/verify-email', ['phone' => '0988000001', 'code' => $this->wrongCode($code)])
                ->assertStatus(422)
                ->assertJsonStructure(['errors' => ['code']]);
        }

        // بعد 5 محاولات حتى الكود الصح ما بينقبل، لازم كود جديد
        $this->postJson('/api/v1/auth/verify-email', ['phone' => '0988000001', 'code' => $code])
            ->assertStatus(422);
        $this->assertNull(User::where('phone', '0988000001')->value('email_verified_at'));
    }

    public function test_expired_code_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(201);
        $code = $this->sentCode('sara@example.com');

        $this->travelTo(Carbon::parse('2026-12-10 10:11:00'));

        $this->postJson('/api/v1/auth/verify-email', ['phone' => '0988000001', 'code' => $code])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['code']]);
    }

    public function test_resend_has_a_cooldown_and_sends_a_new_code(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(201);

        $this->postJson('/api/v1/auth/resend-code', ['phone' => '0988000001'])
            ->assertStatus(429);

        $this->travelTo(Carbon::parse('2026-12-10 10:01:01'));

        $this->postJson('/api/v1/auth/resend-code', ['phone' => '0988000001'])
            ->assertOk();
        Mail::assertSent(VerificationCodeMail::class, 2);

        $code = $this->sentCode('sara@example.com');
        $this->postJson('/api/v1/auth/verify-email', ['phone' => '0988000001', 'code' => $code])
            ->assertOk();
    }

    public function test_resend_for_an_unknown_phone_looks_the_same_and_sends_nothing(): void
    {
        $this->postJson('/api/v1/auth/resend-code', ['phone' => '0900000000'])
            ->assertOk();

        Mail::assertNothingSent();
    }

    public function test_login_is_rejected_until_the_email_is_verified(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(201);

        $this->postJson('/api/v1/auth/login', ['phone' => '0988000001', 'password' => '123456'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['verification']]);

        $code = $this->sentCode('sara@example.com');
        $this->postJson('/api/v1/auth/verify-email', ['phone' => '0988000001', 'code' => $code])->assertOk();

        $this->postJson('/api/v1/auth/login', ['phone' => '0988000001', 'password' => '123456'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_account_without_an_email_can_still_login(): void
    {
        $this->makeUser('0991111111', null, false);

        $this->postJson('/api/v1/auth/login', ['phone' => '0991111111', 'password' => '123456'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_registering_again_replaces_a_pending_account_with_the_same_phone(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(201);
        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'sara.new@example.com']))
            ->assertStatus(201);

        $this->assertSame(1, User::count());
        $this->assertSame('sara.new@example.com', User::first()->email);

        $code = $this->sentCode('sara.new@example.com');
        $this->postJson('/api/v1/auth/verify-email', ['phone' => '0988000001', 'code' => $code])
            ->assertOk();
    }

    public function test_registering_again_replaces_a_pending_account_with_the_same_email(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(201);
        $this->postJson('/api/v1/auth/register', $this->payload(['phone' => '0988000002']))
            ->assertStatus(201);

        $this->assertSame(1, User::count());
        $this->assertSame('0988000002', User::first()->phone);
    }

    public function test_register_rejects_a_phone_or_email_of_a_verified_account(): void
    {
        $this->makeUser('0987000001', 'taken@example.com', true);

        $this->postJson('/api/v1/auth/register', $this->payload(['phone' => '0987000001']))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['phone']]);

        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'taken@example.com']))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email']]);

        Mail::assertNothingSent();
    }

    public function test_register_requires_a_valid_email(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['email' => '']))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email']]);

        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'not-an-email']))
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email']]);
    }
}