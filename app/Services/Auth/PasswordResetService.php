<?php
declare(strict_types=1);

namespace App\Services\Auth;

use App\Lib\Jwt;
use App\Lib\View;
use App\Lib\I18n\Translator;
use App\Lib\Data\RedisClient;

use App\Http\UrlGenerator;

use App\Services\Mail\Mailer;
use App\Services\Auth\TokenResetService;
use App\Services\ConsumesSignedTokens;

use App\Forms\Auth\MailOnlyForm;
use App\Forms\Auth\PassResetForm;
use App\Cache\Auth\PassResetCache;

use App\Repositories\Users\UsersRepository;

use App\Validators\Auth\MailOnlyFormValidator;
use App\Validators\Auth\PassResetFormValidator;

use App\Models\Email;

use App\Exceptions\GoneException;
use App\Exceptions\MailException;
use App\Exceptions\ValidationException;

final class PasswordResetService
{
    use ConsumesSignedTokens;

    private const RESET_TOKEN_TYP = 'pass_reset';
    private const RESET_TOKEN_TTL = 1800;
    private const REQUEST_THROTTLE_TTL = 300;

    public function __construct(
        private readonly Jwt                    $jwt,
        private readonly UrlGenerator           $url,
        private readonly Mailer                 $mailer,
        private readonly UsersRepository        $usersRepo,
        private readonly PassResetCache         $cache,
        private readonly TokenResetService      $tokenResetService,
        private readonly Translator             $translator,
        private readonly MailOnlyFormValidator  $mailFormValidator,
        private readonly PassResetFormValidator $passResetFormValidator,
        private readonly RedisClient            $redis,
    ) {}

    // ---- trait

    protected function tokenType(): string   { return self::RESET_TOKEN_TYP; }
    protected function tokenCache(): object  { return $this->cache; }
    protected function tokenJwt(): Jwt       { return $this->jwt; }
    protected function tokenTranslator(): Translator { return $this->translator; }

    // ---- public

    public function startReset(MailOnlyForm $form, string $redirectUrl): void
    {
        $errorBag = $this->mailFormValidator->validateOne($form);
        if (!$errorBag->isEmpty()) {
            throw new ValidationException($errorBag->all());
        }

        $userId = $this->usersRepo->identifyByEmail($form->email);
        if ($userId === null) {
            throw new ValidationException([
                'email' => [$this->translator->t('errors.account.email_not_registered')],
            ]);
        }

        if (!$this->allowRequest($form->email)) {
            return;
        }

        $credits = $this->usersRepo->getAccountCredits($userId);
        if ($credits === null) {
            throw new ValidationException([
                'email' => [$this->translator->t('errors.account.email_not_registered')],
            ]);
        }

        // Always send to the address stored on the account, never to an
        // arbitrary submitted value.
        $this->sendReset($userId, $credits->email, $redirectUrl);
    }

    /**
     * Authenticated "reset my password" flow: the target account is fixed by
     * the session and cannot be chosen from the form.
     */
    public function startResetForUser(int $userId, string $redirectUrl): void
    {
        $credits = $this->usersRepo->getAccountCredits($userId);
        if ($credits === null) {
            return;
        }

        if (!$this->allowRequest($credits->email)) {
            return;
        }

        $this->sendReset($userId, $credits->email, $redirectUrl);
    }

    /** Validate a reset link without consuming it (used by the GET form). */
    public function assertTokenUsable(string $token): void
    {
        $userId = $this->validateToken($token);

        if (!$this->usersRepo->exists($userId)) {
            throw new GoneException(
                $this->translator->t('errors.mail.link_expired')
            );
        }
    }

    public function completeReset(PassResetForm $form): void
    {
        $errorBag = $this->passResetFormValidator->validateOne($form);
        if (!$errorBag->isEmpty()) {
            throw new ValidationException($errorBag->all());
        }

        $claims = $this->decodeVerifiedToken($form->token);
        $userId = $this->extractUserId($claims);

        if (!$this->usersRepo->exists($userId)) {
            throw new GoneException(
                $this->translator->t('errors.mail.link_expired')
            );
        }

        // Consume the token atomically before touching the password. Two
        // concurrent submissions can no longer both validate the same link.
        if (!$this->cache->consume($userId, $this->fingerprint($form->token))) {
            throw new GoneException(
                $this->translator->t('errors.mail.link_expired')
            );
        }

        if (!$this->usersRepo->changePassword(
            $userId,
            password_hash($form->password, PASSWORD_DEFAULT),
        )) {
            throw new GoneException(
                $this->translator->t('errors.mail.link_expired')
            );
        }

        $this->tokenResetService->resetFromUser($userId);
    }

    // ---- service-specific

    private function sendReset(int $userId, string $email, string $redirectUrl): void
    {
        $token = $this->issueResetToken($userId);
        $this->cache->set($userId, $this->fingerprint($token), self::RESET_TOKEN_TTL);

        try {
            $this->mailer->send(Email::to(
                $email,
                'Lore profile password reset',
                View::render('email/reset-password', [
                    'resetUrl' => $this->url->fullUrl('password.reset', ['token' => $token], ['redirect' => $redirectUrl]),
                ]),
            ));
        } catch (MailException $e) {
            $this->cache->forget($userId);
            error_log('[password-reset] mail send failed for user ' . $userId . ': ' . $e->getMessage());

            throw new MailException(
                $this->translator->t('errors.verify.send_fail')
            );
        } catch (\Throwable $e) {
            $this->cache->forget($userId);
            throw $e;
        }
    }

    /**
     * Slightly throttles repeated reset requests per address while keeping
     * the response neutral. Redis outages fail open; the route rate limit
     * still applies.
     */
    private function allowRequest(string $email): bool
    {
        $key = 'pwd_reset_req:' . hash('sha256', mb_strtolower(trim($email)));

        try {
            $result = $this->redis->connection()->eval(
                "local ok = redis.call('SET', KEYS[1], '1', 'NX', 'EX', ARGV[1]) return ok and 1 or 0",
                [$key, self::REQUEST_THROTTLE_TTL],
                1,
            );

            return (int) $result === 1;
        } catch (\Throwable $e) {
            return true;
        }
    }

    private function issueResetToken(int $userId): string
    {
        return $this->jwt->custom(
            $userId,
            self::RESET_TOKEN_TYP,
            ttlSeconds: self::RESET_TOKEN_TTL,
        );
    }
}