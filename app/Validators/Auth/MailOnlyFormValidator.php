<?php
declare(strict_types=1);

namespace App\Validators\Auth;

use App\Validators\Validator;
use App\Lib\I18n\Translator;
use App\Models\Errors\ErrorBag;
use App\Lib\Settings\Settings;

/**
 * @extends Validator<MailOnlyForm>
 */
final class MailOnlyFormValidator extends Validator 
{
    public function __construct(Settings $settings, Translator $translator)
    {
        parent::__construct($settings, $translator);
    }

    public function validate(mixed $item, ErrorBag $bag) : bool 
    {
        $ok = true;
        
        if (!filter_var($item->email, FILTER_VALIDATE_EMAIL)) {
            $bag->add('email', [$this->translator->t("errors.account.email_format")]);
            $ok = false;
        }

        if (mb_strlen($item->email) > 254) {
            $bag->add('email', [$this->translator->t("errors.common.max_length", [":max" => 254])]);
            $ok = false;
        }

        return $ok;
    }
}