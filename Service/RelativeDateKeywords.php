<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * What the date value builder (Resources/js/date-value-builder.js) shares between the segment filters and the campaign
 * condition "Contact fields": core's relative keywords in the user's language (core matches the stored text exactly) and
 * the style of the builder.
 */
final class RelativeDateKeywords
{
    public const KEYS = ['today', 'tomorrow', 'yesterday', 'week_this', 'week_next', 'week_last', 'month_this', 'month_next', 'month_last', 'year_this', 'year_next', 'year_last', 'anniversary'];

    public const STYLE = '.patches-date{flex:1 1 auto;min-width:0;display:flex;align-items:center;gap:8px}.patches-date:empty{display:none}'
        .'.patches-date__pane{flex:1 1 auto;min-width:0;display:flex;align-items:center;gap:8px}.patches-date__pane>.form-control{width:auto;flex:1 1 0;min-width:0}'
        .'.patches-date__pane>.patches-date__num{flex:0 0 80px}.patches-date__type{width:auto;flex:none}'
        .'.patches-date-on{display:flex;flex-direction:row;flex-wrap:nowrap;align-items:center;gap:8px}.patches-date__typebox{display:inline-flex;flex:none;align-items:center;gap:8px}.patches-date__pane>.patches-date__dir{flex:1.5 1 0}.patches-date-on>.properties-form{flex:1 1 0;min-width:0}.patches-date-core-off{display:none!important}'
        .'.patches-date .is-invalid{border-color:#da1e28;box-shadow:0 0 0 1px #da1e28}'
        // the builder inside the value cell of a row of the condition "Contact fields"
        .'.cf-criterion .patches-date-on{display:flex;align-items:center;gap:8px}.cf-criterion .patches-date__pane{gap:1px}.cf-criterion .patches-date__pane>.form-control{border-radius:0!important}.cf-criterion .patches-date__pane>.form-control:first-child{border-radius:6px 0 0 6px!important}.cf-criterion .patches-date__pane>.form-control:last-child{border-radius:0 6px 6px 0!important}.cf-criterion .patches-date__pane>.form-control:only-child{border-radius:6px!important}.cf-criterion .patches-date__pane>.patches-date__unit-text{flex:0 0 80px;pointer-events:none;user-select:none}.cf-criterion .patches-date__typebox>.patches-date__type{border-radius:6px!important}.cf-criterion .patches-date-on>.cf-criterion-value{border-radius:6px!important}.cf-criterion .input-group .patches-date-on>.cf-criterion-value{border-radius:6px 0 0 6px!important}.cf-criterion .input-group .patches-date__pane>.form-control:last-child{border-radius:0!important}.cf-criterion .input-group .patches-date__pane>.form-control:only-child{border-radius:6px 0 0 6px!important}';

    /**
     * Core's relative keywords in the user's language, by the key the builder uses.
     *
     * @return array<string, string>
     */
    public static function all(?TranslatorInterface $translator): array
    {
        $dates = [];
        foreach (self::KEYS as $key) {
            $dates[$key] = $translator ? $translator->trans('mautic.lead.list.'.$key) : $key;
        }

        return $dates;
    }

    public static function json(?TranslatorInterface $translator): string
    {
        return (string) json_encode(self::all($translator), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }
}
