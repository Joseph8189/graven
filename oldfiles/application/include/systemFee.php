<?php
function loanCharge($min, $charge, $loan) {
    $lowerBound = $min;
    $backetRange = 1;
    $upperBound = 0;

    while ($loan > $upperBound){
        $lowerBound = $min * pow(2, ($backetRange - 1));
        $backetRange += 1;
        $upperBound = $min * pow(2, ($backetRange - 1));
    }

    return $lowerBound * ($charge / 100);
}

function loanProcessingFees($PrincipalAmount)
{
	  if($PrincipalAmount >= 5000 && $PrincipalAmount <= 20000)
	  {
		  $loanProcessingFees= 500;
	  }  
	  
	  if($PrincipalAmount > 20000 && $PrincipalAmount <= 50000)
		  
	  {
		  $loanProcessingFees= 1000;
	  } 
	  
	  if($PrincipalAmount > 50000 && $PrincipalAmount <= 100000)
		  
	  {
		  $loanProcessingFees= 1200;
	  }
	  
	  if($PrincipalAmount > 100000 && $PrincipalAmount <= 150000)
		  
	  {
		  $loanProcessingFees= 1500;
	  }
	  
	  if($PrincipalAmount > 150000 && $PrincipalAmount <= 200000)
		  
	  {
		  $loanProcessingFees= 2000;
	  }
	  
	  return $loanProcessingFees;
}

function loanIntrestPayablePercentage($PrincipalAmount)
{
	  if($PrincipalAmount >= 2000 && $PrincipalAmount <= 14000)
	  {
		  $loanIntrestPayablePercentage = '15%';
	  }  
	  
	  if($PrincipalAmount > 14000 && $PrincipalAmount <= 32000)
		  
	  {
		  $loanIntrestPayablePercentage = '15%';
	  } 
	  
	  if($PrincipalAmount > 32000)
		  
	  {
		  $loanIntrestPayablePercentage = '15%';
	  }
	  
	  return $loanIntrestPayablePercentage;
}

function loanIntrestPayable($PrincipalAmount)
{
	  if($PrincipalAmount >= 2000 && $PrincipalAmount <= 14000)
	  {
		  $loanIntrestPayable = $PrincipalAmount * (15 / 100);
	  }  
	  
	  if($PrincipalAmount > 14000 && $PrincipalAmount <= 32000)
		  
	  {
		  $loanIntrestPayable = $PrincipalAmount * (15 / 100);
	  } 
	  
	  if($PrincipalAmount > 32000)
		  
	  {
		  $loanIntrestPayable = $PrincipalAmount * (15 / 100);
	  }
	  
	  return $loanIntrestPayable;
}
