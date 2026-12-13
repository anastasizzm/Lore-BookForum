<?php
declare(strict_types=1);

namespace App\Controllers\Auth;


use App\Http\HttpContext;
use App\Http\Response;
use App\Http\UrlGenerator;
use App\Http\HttpException;
use App\Lib\I18n\Translator;

use App\Controllers\Controller;

use App\Services\Configuration\CookieService;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\PasswordResetService;
use App\Services\Auth\AccountService;

use App\Exceptions\ValidationException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\MailException;
use App\Exceptions\ForbiddenException;
use App\Constants;

use App\Extensions\Parsers\RouteParamParser;

use App\Forms\Auth\AccountCreditsForm;
use App\Forms\Auth\MailOnlyForm;
use App\Forms\Auth\PassResetForm;

use App\Models\Errors\InnerMessage;


final class AccountController extends Controller
{
    public function __construct(
        private readonly EmailVerificationService $mailVerify,
        private readonly PasswordResetService $passResetService,
        private readonly AccountService $accountService,
        private readonly CookieService $cookies,
        private readonly Translator $translator,
        private readonly UrlGenerator $url
    ){}

    public function verifyMail(HttpContext $context, string $token)
    {
        $isVerified = $context->attribute(Constants::VERIFIED_ATTR) ?? false;
        if($isVerified) return Response::redirect($this->url->url('home'));

        try{
            $sessionToken = $this->mailVerify->completeVerification($token);
            $response = Response::redirect($this->url->url('home'));
            
            return $this->cookies->set($response, Constants::TOKEN_COOKIE, $sessionToken);
        }
        catch(HttpException $e){
            if ($e->getStatus() === 302) return Response::redirect($this->url->url('home'));
            return $this->render('auth/verify-result', ['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function getPasswordMail(HttpContext $context) : Response 
    {
        $redirect = $context->query('redirect');
        $redirectUrl = $this->internalRedirect(is_string($redirect) ? $redirect : null, $this->url->url('home'));

        $userId = (int) ($context->attribute(Constants::USER_ID_ATTR) ?? 0);
        $authMode = $userId > 0;
        $email = '';

        if ($authMode) {
            $credits = $this->accountService->getCredits($userId);
            $email = $credits?->email ?? '';
            $authMode = $email !== '';
        }

        return $this->render('auth/password-email', [
            'redirectUrl' => $redirectUrl,
            'authMode' => $authMode,
            'email' => $email,
        ]);
    }

    public function passwordMail(HttpContext $context) : Response 
    {
        $formData = $context->request->body();
        $redirect = $context->query('redirect');
        $redirectUrl = $this->internalRedirect(is_string($redirect) ? $redirect : null, $this->url->url('home'));

        $userId = (int) ($context->attribute(Constants::USER_ID_ATTR) ?? 0);
        $authMode = $userId > 0;
        $email = '';

        if ($authMode) {
            $credits = $this->accountService->getCredits($userId);
            $email = $credits?->email ?? '';
            $authMode = $email !== '';
        }

        try{
            if ($userId > 0) {
                // The target account is fixed by the session. The form value is
                // ignored so a logged-in user cannot target another account.
                $this->passResetService->startResetForUser($userId, $redirectUrl);
            } else {
                $this->passResetService->startReset(MailOnlyForm::fromInput($formData), $redirectUrl);
            }

            return $this->render('message', [
                'message' => $this->translator->t("common.email.pass_msg"),
                'actionUrl' => $redirectUrl,
                'actionTitle' => $this->translator->t("common.common.back"),
            ]);
        }
        catch(ValidationException $e)
        {
            return $this->render('auth/password-email', [
                'form' => $formData,
                'errors' => $e->errors(),
                'redirectUrl' => $redirectUrl,
                'authMode' => $authMode,
                'email' => $email,
            ]);
        }
        catch(MailException $e)
        {
            // Keep the response neutral for mail-server failures: the email
            // itself has already been validated above.
            error_log('[password-reset] ' . $e->getMessage());

            return $this->render('message', [
                'message' => $this->translator->t('common.email.pass_msg'),
                'actionUrl' => $redirectUrl,
                'actionTitle' => $this->translator->t("common.common.back"),
            ]);
        }
    }

    public function getPasswordReset(HttpContext $context, string $token) : Response 
    {
        $redirect = $context->query('redirect');
        $redirectUrl = $this->internalRedirect(is_string($redirect) ? $redirect : null, $this->url->url('home'));

        try {
            // Validate the link before showing the form. This does not consume
            // the token, so mail clients/link scanners cannot burn it.
            $this->passResetService->assertTokenUsable($token);
        }
        catch(HttpException $e)
        {
            return $this->withResetHeaders($this->render('message', [
                'statusCode' => $e->getStatus(),
                'message' => $e->getMessage(),
                'actionUrl' => $this->url->url('password.email'),
                'actionTitle' => $this->translator->t('common.auth.forgot_title'),
            ], $e->getStatus()));
        }

        return $this->withResetHeaders($this->render('auth/password-reset', [
            'token' => $token,
            'redirectUrl' => $redirectUrl,
        ]));
    }

    public function passwordReset(HttpContext $context) : Response 
    {
        $formData = $context->request->body();
        $redirect = $context->query('redirect');
        $redirectUrl = $this->internalRedirect(is_string($redirect) ? $redirect : null, $this->url->url('home'));

        try{
            $this->passResetService->completeReset(PassResetForm::fromInput($formData));
            return $this->withResetHeaders($this->render('message', [
                'message' => $this->translator->t('common.email.reset_msg'),
                'actionUrl' => $redirectUrl,
                'actionTitle' => $this->translator->t("common.drafts.continue"),
            ]));
        }
        catch(ValidationException $e)
        {
            return $this->withResetHeaders($this->render('auth/password-reset', [
                'form' => $formData,
                'errors' => $e->errors(),
                'redirectUrl' => $redirectUrl,
            ]));
        }
        catch(HttpException $e)
        {
            return $this->withResetHeaders($this->render('message', [
                'statusCode' => $e->getStatus(),
                'message' => $e->getMessage(),
                'actionUrl' => $this->url->url('password.email'),
                'actionTitle' => $this->translator->t('common.auth.forgot_title'),
            ], $e->getStatus()));
        }
    }

    private function withResetHeaders(Response $response) : Response
    {
        return $response
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->withHeader('Pragma', 'no-cache')
            ->withHeader('Referrer-Policy', 'no-referrer')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}