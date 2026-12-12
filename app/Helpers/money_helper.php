<?php

// 8170    -> "Eight Thousand One Hundred Seventy Pesos Only"
// 8170.37 -> "Eight Thousand One Hundred Seventy Pesos and 37/100 Only"
// Written on the official Purchase Order under "Total Amount in Words". Needs PHP's intl extension.
if (! function_exists('amount_in_words')) {
    function amount_in_words(float $amount): string
    {
        $cents = (int) round($amount * 100);
        $pesos = intdiv($cents, 100);
        $words = (new NumberFormatter('en', NumberFormatter::SPELLOUT))->format($pesos);

        // "one hundred seventy-two" -> "One Hundred Seventy-Two"
        $words = ucwords(str_replace(['-', ','], [' - ', ''], $words));
        $words = str_replace(' - ', '-', $words);

        return $words . ' Pesos' . ($cents % 100 ? sprintf(' and %02d/100', $cents % 100) : '') . ' Only';
    }

    // php app/Helpers/money_helper.php  ->  runs the checks below
    if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
        assert(amount_in_words(8170) === 'Eight Thousand One Hundred Seventy Pesos Only');
        assert(amount_in_words(43779.37) === 'Forty-Three Thousand Seven Hundred Seventy-Nine Pesos and 37/100 Only');
        assert(amount_in_words(0.5) === 'Zero Pesos and 50/100 Only');
        echo "money_helper ok
";
    }
}
