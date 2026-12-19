<?php
declare(strict_types=1);

namespace App\Validators\Auth;

use App\Validators\Validator;
use App\Lib\I18n\Translator;
use App\Models\Errors\ErrorBag;
use App\Lib\Settings\Settings;

/**
 * @extends Validator<PassResetForm>
 */
final class PassResetFormValidator extends Validator 
{
    public function __construct(Settings $settings, Translator $translator)
    {
        parent::__construct($settings, $translator);
    }

    public function validate(mixed $item, ErrorBag $bag) : bool 
    {
        $ok = true;
        
        if (empty($item->token))
        {
            $bag->add('token', [$this->translator->t("errors.account.token_empty")]);
            $ok = false;
        }

        if (strlen($item->password) < 8) {
            $bag->add('password', [$this->translator->t("errors.common.min_len", [":value" => 8])]);
            $ok = false;
        }

        if (strlen($item->password) > 64) {
            $bag->add('password', [$this->translator->t("errors.common.max_len", [":value" => 64])]);
            $ok = false;
        }

        if ($item->password !== $item->passwordConfirm) {
            $bag->add('password_confirm', [$this->translator->t("errors.validation.passwords_different")]);
            $ok = false;
        }

        return $ok;
    }
}