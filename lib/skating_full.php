
<?php
/**
 * Skating Full (Relative Placement) – simplified implementation for single-dance and multi-dance.
 *
 * API (per dance):
 *   skating_rank_single($judges_places)
 *     $judges_places = [ competitor_id => [judge_id => place_int, ...], ...]
 *     returns ordered array of competitor_ids by placement according to rules 2..8.
 *
 * API (overall multi-dance):
 *   skating_rank_overall($dance_results)
 *     $dance_results = [ dance_key => [ competitor_id => place_int, ... by Skating single], ...]
 *     returns overall order by rules 9..11 (progressive majority by totals of places, tie-broken by next sums).
 *
 * NOTE: This aims to follow WDSF/BDC relative placement essence: majority on place r (count of places <= r),
 * then tie-break by sum of places used to reach majority, escalate r until decision, remove decided competitor(s) and repeat.
 */

function majority_needed(int $judges_count): int {
  // majority is floor(j/2)+1
  return intdiv($judges_count,2)+1;
}

function counts_leq(array $places_counts, int $r): int {
  $s=0; foreach($places_counts as $place=>$cnt){ if($place <= $r) $s += $cnt; } return $s;
}

function summarize_places(array $judge_places): array {
  // return [counts => [place=>cnt], sum => total]
  $counts=[]; $sum=0; foreach($judge_places as $pl){ $sum += (int)$pl; $counts[$pl] = ($counts[$pl]??0)+1; }
  ksort($counts); return ['counts'=>$counts,'sum'=>$sum];
}

function skating_rank_single(array $judges_places): array {
  // Build per-competitor summaries
  $competitors = array_keys($judges_places);
  // Normalize data to integers
  $J=0; foreach($judges_places as $cid=>$m){ $J = max($J, count($m)); }
  $need = majority_needed($J);
  $remaining = $competitors; $order=[]; $r=1;

  // For stability across rounds
  $summaries=[]; foreach($judges_places as $cid=>$m) $summaries[$cid]=summarize_places($m);

  while(count($remaining)>0){
    // Find who reaches majority at current r
    $eligible=[]; foreach($remaining as $cid){ $cnt = counts_leq($summaries[$cid]['counts'],$r); if($cnt >= $need) $eligible[]=$cid; }
    if(!$eligible){ $r++; continue; }
    // Tie-break among eligible using: (1) higher count <= r wins; (2) sum of places used to reach majority (lower better)
    // We sort eligible with a custom comparator and append the best to order; then remove it and restart from r=1
    usort($eligible, function($a,$b) use($summaries,$r){
      $ca = counts_leq($summaries[$a]['counts'],$r);
      $cb = counts_leq($summaries[$b]['counts'],$r);
      if($ca !== $cb) return $cb <=> $ca; // more counts first
      // Build sums up to r: expand counts to list
      $sumA=0; $left=$ca; foreach($summaries[$a]['counts'] as $pl=>$cnt){ if($pl>$r) break; $use=min($cnt,$left); $sumA += $pl*$use; $left-=$use; if($left<=0) break; }
      $sumB=0; $left=$cb; foreach($summaries[$b]['counts'] as $pl=>$cnt){ if($pl>$r) break; $use=min($cnt,$left); $sumB += $pl*$use; $left-=$use; if($left<=0) break; }
      if($sumA !== $sumB) return $sumA <=> $sumB; // lower sum better
      // as final guard fallback: total sum lower is better
      return ($summaries[$a]['sum']??9999) <=> ($summaries[$b]['sum']??9999);
    });
    // Pick top and lock at next available place
    $winner = array_shift($eligible);
    $order[] = $winner;
    $remaining = array_values(array_filter($remaining, fn($x)=>$x!=$winner));
    $r=1; // reset search radius for the next place
  }
  return $order; // array of competitor_ids in increasing place order
}

function skating_rank_overall(array $dance_results): array {
  // dance_results: [dance => [cid => place_int_by_single_dance_order]]
  // Compute totals per competitor and apply progressive majority on totals
  $all_cids=[]; foreach($dance_results as $d=>$res){ foreach(array_keys($res) as $cid){ $all_cids[$cid]=true; } }
  $remaining = array_keys($all_cids);

  // Precompute totals and per-dance placements
  $totals=[]; foreach($remaining as $cid){ $sum=0; foreach($dance_results as $res){ $sum += (int)($res[$cid]??count($remaining)); } $totals[$cid]=$sum; }

  // For progressive majority, we simulate r from 1..max and count how many dances place a competitor <= r
  $order=[]; $r=1; $maxR = max(10, count($remaining));
  while(count($remaining)>0){
    $need = majority_needed(count($dance_results));
    $eligible=[]; foreach($remaining as $cid){
      $cnt=0; foreach($dance_results as $res){ if((int)($res[$cid]??$maxR) <= $r) $cnt++; }
      if($cnt >= $need) $eligible[]=$cid;
    }
    if(!$eligible){ $r++; if($r>$maxR) $r=$maxR; continue; }
    usort($eligible, function($a,$b) use($dance_results,$r,$totals){
      // First: higher count of dances <= r
      $ca=0;$cb=0; foreach($dance_results as $res){ if((int)($res[$a]??999) <= $r) $ca++; if((int)($res[$b]??999) <= $r) $cb++; }
      if($ca!==$cb) return $cb <=> $ca;
      // Second: sum of places over dances (lower better)
      if($totals[$a]!==$totals[$b]) return $totals[$a] <=> $totals[$b];
      return $a <=> $b; // deterministic
    });
    $winner=array_shift($eligible);
    $order[]=$winner;
    $remaining=array_values(array_filter($remaining, fn($x)=>$x!=$winner));
    $r=1;
  }
  return $order;
}
