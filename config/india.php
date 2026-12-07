<?php

/*
|--------------------------------------------------------------------------
| India: GST reference data
|--------------------------------------------------------------------------
|
| GST state codes are the first two digits of a GSTIN and decide whether a
| supply is intra-state (CGST + SGST) or inter-state (IGST) (decision D6).
| Source: GST state code list (CBIC). Codes 25 (old Daman and Diu) and 28 (old
| Andhra Pradesh) are no longer issued and are omitted. Verify against the
| official list before go-live and when territories are reorganised.
|
*/

return [

    'gst_states' => [
        '01' => 'Jammu and Kashmir',
        '02' => 'Himachal Pradesh',
        '03' => 'Punjab',
        '04' => 'Chandigarh',
        '05' => 'Uttarakhand',
        '06' => 'Haryana',
        '07' => 'Delhi',
        '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh',
        '10' => 'Bihar',
        '11' => 'Sikkim',
        '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland',
        '14' => 'Manipur',
        '15' => 'Mizoram',
        '16' => 'Tripura',
        '17' => 'Meghalaya',
        '18' => 'Assam',
        '19' => 'West Bengal',
        '20' => 'Jharkhand',
        '21' => 'Odisha',
        '22' => 'Chhattisgarh',
        '23' => 'Madhya Pradesh',
        '24' => 'Gujarat',
        '26' => 'Dadra and Nagar Haveli and Daman and Diu',
        '27' => 'Maharashtra',
        '29' => 'Karnataka',
        '30' => 'Goa',
        '31' => 'Lakshadweep',
        '32' => 'Kerala',
        '33' => 'Tamil Nadu',
        '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands',
        '36' => 'Telangana',
        '37' => 'Andhra Pradesh',
        '38' => 'Ladakh',
    ],

    // 15 characters: 2-digit state code, 10-character PAN, entity number,
    // the letter Z, and a check character.
    'gstin_pattern' => '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/',

    // HSN codes (goods) have 2, 4, 6 or 8 digits; SAC codes (services) have 6 digits
    // starting with 99, which the same pattern accepts.
    'hsn_pattern' => '/^([0-9]{2}|[0-9]{4}|[0-9]{6}|[0-9]{8})$/',

];
