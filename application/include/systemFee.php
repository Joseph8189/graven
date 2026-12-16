<?php
if (!function_exists('loanCharge')) {
    function loanCharge($min, $charge, $loan) {
        if ($min <= 0) return 0;
        $lowerBound = $min;
        $backetRange = 1;
        $upperBound = 0;
        $safety = 0;
        while ($loan > $upperBound && $safety++ < 100) {
            $lowerBound  = $min * pow(2, ($backetRange - 1));
            $backetRange += 1;
            $upperBound  = $min * pow(2, ($backetRange - 1));
        }
        return $lowerBound * ($charge / 100);
    }
}

if (!function_exists('loanProcessingFees')) {
    function loanProcessingFees($PrincipalAmount) {
        if ($PrincipalAmount <= 0)                                          return 0;
        if ($PrincipalAmount >= 5000  && $PrincipalAmount <= 20000)        return 500;
        if ($PrincipalAmount > 20000  && $PrincipalAmount <= 50000)        return 1000;
        if ($PrincipalAmount > 50000  && $PrincipalAmount <= 100000)       return 1200;
        if ($PrincipalAmount > 100000 && $PrincipalAmount <= 150000)       return 1500;
        if ($PrincipalAmount > 150000 && $PrincipalAmount <= 200000)       return 2000;
        if ($PrincipalAmount > 200000)                                     return 2400;
        return 0; // below 5000
    }
}

if (!function_exists('loanIntrestPayablePercentage')) {
    function loanIntrestPayablePercentage($PrincipalAmount) {
        if ($PrincipalAmount > 200000) return '16%';
        return '15%';
    }
}

if (!function_exists('loanIntrestPayable')) {
    function loanIntrestPayable($PrincipalAmount, $ChargableIntrest) {
        return $PrincipalAmount * ((float)$ChargableIntrest / 100);
    }
}
