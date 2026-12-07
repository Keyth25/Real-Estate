<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/icons.php';

$prePrice = preg_replace('/[^0-9.]/', '', $_GET['price'] ?? '25000000');
if ($prePrice === '' || $prePrice <= 0) $prePrice = '25000000';

$pageTitle = 'Mortgage Calculator';
$bodyClass = 'inner-page';
include __DIR__ . '/includes/public_header.php';
?>

<div class="page-hero">
  <div class="bg"><img src="<?= url('uploads/properties/int-01.jpg') ?>" alt=""></div>
  <div class="wrap">
    <div class="crumbs"><a href="<?= url('index.php') ?>">Home</a><span class="sep">/</span><span>Mortgage Calculator</span></div>
    <h1>Mortgage Calculator</h1>
    <p>Model your monthly payments instantly — adjust the down payment, interest rate and loan term to see real numbers.</p>
  </div>
</div>

<section>
  <div class="wrap">
    <div class="calc-grid">
      <!-- ============ INPUTS ============ -->
      <div class="calc-inputs">
        <div class="sec-head" style="margin-bottom:26px">
          <span class="eyebrow">Plan Your Purchase</span>
          <h2>Estimate Your Loan</h2>
        </div>

        <div class="fld">
          <label>Property Price (₱)</label>
          <input type="number" id="price" value="<?= e($prePrice) ?>" min="0" step="100000">
        </div>

        <div class="f-2col" style="margin-top:16px">
          <div class="fld">
            <label>Down Payment %</label>
            <input type="number" id="dpPct" value="20" min="0" max="100" step="1">
          </div>
          <div class="fld">
            <label>Down Payment Amount (₱)</label>
            <input type="number" id="dpAmt" min="0" step="10000">
          </div>
        </div>
        <input type="range" class="slider" id="dpSlider" min="0" max="100" value="20" step="1" style="margin-top:6px">

        <div class="fld" style="margin-top:16px">
          <label>Loan Amount (₱)</label>
          <input type="number" id="loan" min="0" step="10000">
          <span class="hint">Auto-computed as price minus down payment — editable.</span>
        </div>

        <div class="f-2col" style="margin-top:16px">
          <div class="fld">
            <label>Annual Interest Rate (%)</label>
            <input type="number" id="rate" value="7.0" min="0" max="30" step="0.25">
          </div>
          <div class="fld">
            <label>Loan Term (years)</label>
            <input type="number" id="term" value="20" min="1" max="40" step="1">
          </div>
        </div>
        <input type="range" class="slider" id="termSlider" min="1" max="40" value="20" step="1" style="margin-top:6px">

        <div class="inline-ok" style="margin-top:22px;font-size:13px">
          Quick presets:
          <button class="btn btn-ghost btn-sm" style="margin:6px 4px 0 0" data-preset="6.5,15">6.5% / 15yrs</button>
          <button class="btn btn-ghost btn-sm" style="margin:6px 4px 0 0" data-preset="7,20">7% / 20yrs</button>
          <button class="btn btn-ghost btn-sm" style="margin:6px 4px 0 0" data-preset="7.5,25">7.5% / 25yrs</button>
          <button class="btn btn-ghost btn-sm" style="margin:6px 4px 0 0" data-preset="8,10">8% / 10yrs</button>
        </div>
      </div>

      <!-- ============ RESULTS ============ -->
      <div class="calc-results">
        <span class="eyebrow">Your Estimate</span>
        <h3 style="margin-top:10px">Monthly Amortization</h3>
        <div class="calc-big" id="rMonthly">—</div>
        <div class="calc-big-sub">per month for <span id="rTermLbl">20</span> years</div>

        <div class="calc-bars">
          <div class="b1" id="barPrincipal" style="width:60%"></div>
          <div class="b2" id="barInterest" style="width:40%"></div>
        </div>
        <div class="calc-legend">
          <span><i style="background:var(--gold-2)"></i>Principal</span>
          <span><i style="background:rgba(255,255,255,.3)"></i>Interest</span>
        </div>

        <div class="calc-rows">
          <div class="r"><span>Down payment</span><b id="rDp">—</b></div>
          <div class="r"><span>Loan amount</span><b id="rLoan">—</b></div>
          <div class="r"><span>Monthly payment</span><b id="rMonthly2">—</b></div>
          <div class="r"><span>Total interest payable</span><b id="rInterest">—</b></div>
          <div class="r"><span>Total amount payable</span><b id="rTotal">—</b></div>
          <div class="r"><span>Total cost incl. down payment</span><b id="rGrand">—</b></div>
        </div>

        <p class="calc-fine">Disclaimer: This calculator provides estimates for illustration purposes only, using standard amortization formulas. Actual loan terms, interest rates and monthly payments are subject to bank approval and may differ. This does not constitute a loan offer or financial advice.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ RELATED ============ -->
<section style="padding-top:0">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Next Step</span><h2>Ready to See It in Person?</h2>
      <p>Browse the collection and request a private viewing — or speak directly with one of our consultants about financing options.</p>
    </div>
    <div style="display:flex;gap:14px;flex-wrap:wrap">
      <a class="btn" href="<?= url('properties.php') ?>">Browse Properties</a>
      <a class="btn btn-ghost" href="<?= url('contact.php') ?>">Talk to a Consultant</a>
    </div>
  </div>
</section>

<script>
(function(){
  const P = id => document.getElementById(id);
  const price=P('price'), dpPct=P('dpPct'), dpAmt=P('dpAmt'), dpSlider=P('dpSlider'),
        loan=P('loan'), rate=P('rate'), term=P('term'), termSlider=P('termSlider');
  const fmt = n => '₱' + (isFinite(n)?n:0).toLocaleString('en-PH',{maximumFractionDigits:0});
  let editingLoan = false, editingDpAmt = false;

  function num(el){ return parseFloat(el.value) || 0; }

  function compute(){
    const p = num(price);
    let dpPercent = num(dpPct);
    if (editingDpAmt) { dpPercent = p>0 ? (num(dpAmt)/p)*100 : 0; dpPct.value = dpPercent.toFixed(1); dpSlider.value = Math.min(100, dpPercent); }
    else { dpAmt.value = Math.round(p * dpPercent/100); dpSlider.value = Math.min(100, dpPercent); }
    if (!editingLoan) loan.value = Math.round(p - num(dpAmt));

    const L = num(loan), r = num(rate)/100/12, n = Math.max(1, num(term))*12;
    const m = r === 0 ? L/n : L * r * Math.pow(1+r,n) / (Math.pow(1+r,n) - 1);
    const total = m * n, interest = Math.max(0, total - L), grand = total + num(dpAmt);

    P('rMonthly').textContent = fmt(m); P('rMonthly2').textContent = fmt(m);
    P('rDp').textContent = fmt(num(dpAmt)) + ' (' + (num(dpPct)).toFixed(0) + '%)';
    P('rLoan').textContent = fmt(L);
    P('rInterest').textContent = fmt(interest);
    P('rTotal').textContent = fmt(total);
    P('rGrand').textContent = fmt(grand);
    P('rTermLbl').textContent = num(term);
    const iShare = total > 0 ? Math.min(100, interest/total*100) : 0;
    P('barInterest').style.width = iShare + '%';
    P('barPrincipal').style.width = (100 - iShare) + '%';
  }

  price.addEventListener('input', ()=>{ editingLoan=false; editingDpAmt=false; compute(); });
  dpPct.addEventListener('input', ()=>{ editingDpAmt=false; editingLoan=false; compute(); });
  dpSlider.addEventListener('input', ()=>{ dpPct.value = dpSlider.value; editingDpAmt=false; editingLoan=false; compute(); });
  dpAmt.addEventListener('input', ()=>{ editingDpAmt=true; editingLoan=false; compute(); });
  loan.addEventListener('input', ()=>{ editingLoan=true; compute(); });
  rate.addEventListener('input', compute);
  term.addEventListener('input', ()=>{ termSlider.value = Math.min(40, num(term)); compute(); });
  termSlider.addEventListener('input', ()=>{ term.value = termSlider.value; compute(); });
  loan.addEventListener('change', ()=>{ editingLoan=false; });
  document.querySelectorAll('[data-preset]').forEach(b=>b.addEventListener('click',e=>{
    e.preventDefault(); const [r,t] = b.dataset.preset.split(','); rate.value=r; term.value=t; termSlider.value=t; compute();
  }));
  compute();
})();
</script>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
