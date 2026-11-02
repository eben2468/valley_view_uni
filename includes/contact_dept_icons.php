<?php
/**
 * Department icon from its name.
 *
 * Contact-page departments no longer need an icon picked by hand: the name
 * is matched against keyword rules (most specific first) and the matching
 * Material Symbols icon is used — "Finance Office (CFO)" → payments,
 * "Chaplaincy" → church, "Department of Nursing" → medical_services.
 * Shared by admin/manage_contact_page.php (on save, and for the live preview)
 * and contact_us.php.
 */

if (!function_exists('vvu_dept_icon_rules')) {

    /** [regex, icon] — the first match wins, so specific rules come first. */
    function vvu_dept_icon_rules()
    {
        return [
            ['/vice[\s-]*chancellor|\bvc\b|\bvc\'?s\b|president|\brector\b/i',      'business_center'],
            ['/registrar|records|transcript/i',                                  'assignment_ind'],
            ['/admission/i',                                                     'school'],
            ['/enrol+ment|registration/i',                                       'how_to_reg'],
            ['/treasur|bursar|cashier|accounts? office|fees?\b/i',               'account_balance'],
            ['/financ|\bcfo\b|scholarship|financial aid|payment/i',              'payments'],
            ['/audit/i',                                                         'policy'],
            ['/quality assurance|\bqa\b|accreditation/i',                        'verified'],
            ['/human resource|\bhr\b|personnel|staff/i',                         'badge'],
            ['/chaplain|church|pastor|spiritual|ministr|worship/i',              'church'],
            ['/theolog|religio|bible|divinity|mission/i',                        'menu_book'],
            ['/graduate|postgraduate|research|sgs/i',                            'auto_stories'],
            ['/teacher|education|pedagog/i',                                     'psychology'],
            ['/business|\bsob\b|management|marketing|accounting|economics/i',    'storefront'],
            ['/nurs|midwif|health|medical|clinic|hospital|pharma/i',             'medical_services'],
            ['/science|biology|chemistry|physics|laborator/i',                   'science'],
            ['/comput|\bict\b|information tech|\bit\b|technology|software|online|e-?learning|digital/i', 'lan'],
            ['/engineer|physical plant|maintenance|works|estate|facilit/i',      'engineering'],
            ['/public relations|\bpr\b|corporate affairs|communications/i',       'campaign'],
            ['/develop+ment studies|social|community|public/i',                  'public'],
            ['/\bfass\b|law|legal|arts|humanit|social science/i',                'gavel'],
            ['/language|english|french|communication|journalis|media/i',         'translate'],
            ['/studio|radio|broadcast|television|\btv\b|video/i',                'videocam'],
            ['/security|safety|guard/i',                                         'shield'],
            ['/alumni|graduat/i',                                                'workspace_premium'],
            ['/student|\bsrc\b|dean of students|welfare|residence|hostel|hall/i', 'groups'],
            ['/library|librar/i',                                                'local_library'],
            ['/sport|athlet|gym|recreation/i',                                   'sports_soccer'],
            ['/transport|driver|fleet|bus\b/i',                                  'directions_bus'],
            ['/procure|purchas|stores?\b|supply/i',                              'inventory_2'],
            ['/guest house|hospitality|catering|cafeteria|dining|food/i',        'restaurant'],
            ['/counsel|guidance|wellness/i',                                     'support_agent'],
            ['/exam|assessment|test/i',                                          'quiz'],
            ['/international|global|exchange/i',                                 'travel_explore'],
            ['/campus/i',                                                        'location_city'],
            ['/school|faculty|department|college|institute|centre|center/i',     'domain'],
            ['/office|admin/i',                                                  'apartment'],
        ];
    }

    /** The Material Symbols icon for a department name. */
    function vvu_dept_icon($name)
    {
        $name = trim((string) $name);
        foreach (vvu_dept_icon_rules() as $rule) {
            if (preg_match($rule[0], $name)) {
                return $rule[1];
            }
        }
        return 'contact_phone';
    }
}
