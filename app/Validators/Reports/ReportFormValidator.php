<?php
declare(strict_types=1);

namespace App\Validators\Reports;

use App\Lib\I18n\Translator;
use App\Lib\Settings\Settings;
use App\Models\Enums\ReportReason;
use App\Models\Enums\ReportTarget;
use App\Models\Errors\ErrorBag;
use App\Validators\Validator;

/**
 * @extends Validator<\App\Forms\Reports\ReportForm>
 */
final class ReportFormValidator extends Validator
{
    public function __construct(Settings $settings, Translator $translator)
    {
        parent::__construct($settings, $translator);
    }

    public function validate(mixed $item, ErrorBag $bag) : bool
    {
        $ok = true;

        $target = ReportTarget::tryFrom($item->targetType);
        if ($target === null) {
            $bag->add('targetType', [$this->translator->t('errors.reports.target_invalid')]);
            $ok = false;
        }

        if ($item->targetId <= 0) {
            $bag->add('targetId', [$this->translator->t('errors.common.required')]);
            $ok = false;
        }

        if ($target !== null && !ReportReason::isAllowed($target, $item->reasonCode)) {
            $bag->add('reasonCode', [$this->translator->t('errors.reports.reason_invalid')]);
            $ok = false;
        }

        $message = $item->message ?? '';
        if ($item->reasonCode === ReportReason::Other->value) {
            $len = mb_strlen($message);
            if ($len < 5 || $len > 1000) {
                $bag->add('message', [$this->translator->t('errors.reports.message_len', [':from' => 5, ':to' => 1000])]);
                $ok = false;
            }
        } elseif (mb_strlen($message) > 1000) {
            $bag->add('message', [$this->translator->t('errors.reports.message_too_long', [':to' => 1000])]);
            $ok = false;
        }

        return $ok;
    }
}
