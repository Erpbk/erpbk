<?php

return [
    /*
    | Fixed WPS salary used on the Rider Report → WPS tab (Amount = Payable − salary).
    | Change here (or via env) without code edits when the MOHRE figure changes.
    */
    'wps_salary' => (float) env('RIDER_REPORT_WPS_SALARY', 2200),

    /*
    | Exact riders.wps value that qualifies a rider for the WPS (Mohre) employee list.
    */
    'wps_mohre_value' => env('RIDER_REPORT_WPS_MOHRE', 'WPS (Mohre)'),
];
