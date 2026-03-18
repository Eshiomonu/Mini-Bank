<?php
require_once '../includes/db.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$user_id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc(); $stmt->close();

$page_title  = 'Virtual Card';
$active_link = 'virtual-card.php';

// Generate deterministic card number from user account (for demo)
$seed = crc32($user['account_number']);
srand($seed);
$card_number = '4' . implode(' ', [
    str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT),
    str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT),
    str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT),
    str_pad(rand(1000,9999),4,'0',STR_PAD_LEFT),
]);
$cvv = str_pad(rand(100,999),3,'0',STR_PAD_LEFT);
$expiry = date('m/y', strtotime('+3 years'));
$card_holder = strtoupper($user['first_name'].' '.$user['last_name']);

require_once '../includes/user_layout.php';
?>

<style>
/* ---- Virtual Card ---- */
.vcard-wrap{perspective:1000px;cursor:pointer;width:380px;max-width:100%;}
.vcard{width:100%;aspect-ratio:1.586/1;position:relative;transform-style:preserve-3d;transition:transform .7s cubic-bezier(.4,0,.2,1);}
.vcard.flipped{transform:rotateY(180deg);}
.vcard-front,.vcard-back{position:absolute;inset:0;border-radius:18px;backface-visibility:hidden;padding:1.5rem;color:#fff;overflow:hidden;}
.vcard-front{background:linear-gradient(135deg,var(--primary) 0%,#3730A3 60%,var(--accent) 100%);}
.vcard-back{background:linear-gradient(135deg,#2D2870 0%,var(--primary) 100%);transform:rotateY(180deg);}

/* decorative circles */
.vcard-front::before,.vcard-front::after{content:'';position:absolute;border-radius:50%;pointer-events:none;}
.vcard-front::before{width:280px;height:280px;top:-100px;right:-80px;background:rgba(255,255,255,.06);}
.vcard-front::after{width:180px;height:180px;bottom:-80px;left:-60px;background:rgba(245,158,11,.12);}

.vc-chip{width:44px;height:34px;background:linear-gradient(135deg,#d4a843,#f0c040);border-radius:6px;position:relative;overflow:hidden;margin-bottom:1.2rem;}
.vc-chip::before{content:'';position:absolute;width:100%;height:50%;background:linear-gradient(135deg,#f0c040,#d4a843);top:50%;border-top:1px solid rgba(0,0,0,.15);}
.vc-chip::after{content:'';position:absolute;width:1px;height:100%;background:rgba(0,0,0,.15);left:50%;}
.vc-wifi{font-size:1.1rem;color:rgba(255,255,255,.6);transform:rotate(90deg);display:inline-block;}
.vc-number{font-family:monospace;font-size:1.25rem;font-weight:700;letter-spacing:.12em;margin-bottom:1rem;}
.vc-info{display:flex;justify-content:space-between;align-items:flex-end;}
.vc-label{font-size:.6rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.5);margin-bottom:.15rem;}
.vc-value{font-size:.88rem;font-weight:700;letter-spacing:.05em;}
.vc-network{font-size:1.8rem;font-weight:900;font-style:italic;color:rgba(255,255,255,.9);}

/* back */
.vc-stripe{height:44px;background:rgba(0,0,0,.5);margin:-1.5rem -1.5rem 1rem;border-radius:18px 18px 0 0;}
.vc-sig{background:rgba(255,255,255,.1);border-radius:6px;padding:.6rem 1rem;display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;}
.vc-cvv-label{font-size:.62rem;color:rgba(255,255,255,.5);letter-spacing:.1em;text-transform:uppercase;}
.vc-cvv-val{font-family:monospace;font-size:1.1rem;font-weight:700;letter-spacing:.2em;}

/* details panel */
.detail-row{display:flex;justify-content:space-between;align-items:center;padding:.75rem 0;border-bottom:1px solid var(--g100);font-size:.88rem;}
.detail-row:last-child{border-bottom:none;}
.detail-label{color:var(--g600);}
.detail-value{font-weight:700;color:var(--primary);font-family:monospace;}

/* usage tip */
.usage-card{background:var(--g50);border:1.5px solid var(--g200);border-radius:var(--radius);padding:1.2rem 1.4rem;}
</style>

<div class="page-header">
  <h4><i class="bi bi-credit-card-2-front-fill me-2"></i>Virtual Card</h4>
  <p>Your Standard Chartered Bank virtual Visa card</p>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <!-- Card Visual -->
    <div class="vcard-wrap mb-3" onclick="flipCard()" title="Click to flip">
      <div class="vcard" id="vcard">
        <!-- Front -->
        <div class="vcard-front">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div style="font-family:'Playfair Display',serif;font-size:.95rem;font-weight:700;color:rgba(255,255,255,.9);">Standard Chartered Bank</div>
            <span class="vc-wifi"><i class="bi bi-wifi"></i></span>
          </div>
          <div class="vc-chip"></div>
          <div class="vc-number" id="vcNum">•••• •••• •••• ••••</div>
          <div class="vc-info">
            <div>
              <div class="vc-label">Card Holder</div>
              <div class="vc-value" style="font-size:.82rem;"><?= htmlspecialchars($card_holder) ?></div>
            </div>
            <div>
              <div class="vc-label">Expires</div>
              <div class="vc-value" id="vcExp">••/••</div>
            </div>
            <div class="vc-network">VISA</div>
          </div>
        </div>
        <!-- Back -->
        <div class="vcard-back">
          <div class="vc-stripe"></div>
          <div class="vc-sig">
            <div>
              <div class="vc-cvv-label">CVV</div>
              <div class="vc-cvv-val" id="vcCvv">•••</div>
            </div>
            <div style="font-size:.72rem;color:rgba(255,255,255,.4);text-align:right;max-width:160px;line-height:1.5;">
              This card is property of Standard Chartered Bank. Use is subject to terms and conditions.
            </div>
          </div>
          <div style="font-size:.78rem;color:rgba(255,255,255,.5);margin-top:.5rem;">
            <i class="bi bi-telephone-fill me-1"></i>Lost/Stolen: 1-800-STD-CHART
          </div>
        </div>
      </div>
    </div>

    <p class="text-muted mb-3" style="font-size:.8rem;"><i class="bi bi-hand-index me-1"></i>Click card to flip</p>

    <!-- Reveal / Hide Buttons -->
    <div class="d-flex gap-2 mb-3">
      <button class="btn fw-bold flex-fill" id="revealBtn" onclick="revealCard()"
        style="background:var(--primary);color:#fff;border-radius:10px;padding:.6rem;font-size:.88rem;border:none;">
        <i class="bi bi-eye me-1"></i> Reveal Details
      </button>
      <button class="btn fw-bold" onclick="copyCard()"
        style="border:1.5px solid var(--g200);border-radius:10px;padding:.6rem 1rem;font-size:.88rem;color:var(--primary);" title="Copy card number">
        <i class="bi bi-copy"></i>
      </button>
    </div>

    <!-- Status Badge -->
    <div class="d-flex align-items-center gap-2 p-3" style="background:var(--green-lt);border-radius:10px;border:1.5px solid #A7F3D0;">
      <i class="bi bi-shield-check-fill text-success fs-5"></i>
      <div>
        <div style="font-weight:700;font-size:.88rem;color:var(--green);">Card Active</div>
        <div style="font-size:.75rem;color:#065F46;">Ready for online & contactless payments</div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <!-- Card Details -->
    <div class="card-box mb-3">
      <div class="card-hdr"><span class="ch-title">Card Information</span></div>
      <div style="padding:0 1.4rem;">
        <?php
        $details = [
          ['Card Type',    'Virtual Visa Debit'],
          ['Card Number',  '<span id="detailNum" class="detail-value">•••• •••• •••• ••••</span>'],
          ['Expiry Date',  '<span id="detailExp" class="detail-value">••/••</span>'],
          ['CVV',          '<span id="detailCvv" class="detail-value">•••</span>'],
          ['Card Holder',  htmlspecialchars($card_holder)],
          ['Linked Account', htmlspecialchars($user['account_number'])],
          ['Card Status',  '<span class="pill pill-green"><i class="bi bi-check-circle-fill"></i> Active</span>'],
        ];
        foreach ($details as $d): ?>
        <div class="detail-row">
          <span class="detail-label"><?= $d[0] ?></span>
          <span><?= $d[1] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Where to Use -->
    <div class="card-box mb-3">
      <div class="card-hdr"><span class="ch-title">Where to Use</span></div>
      <div style="padding:1.2rem 1.4rem;">
        <div class="row g-2">
          <?php
          $uses = [
            ['bi-cart-fill',       '#DBEAFE','#2563EB','Online Shopping'],
            ['bi-phone-fill',      '#DCFCE7','#16A34A','Mobile Payments'],
            ['bi-globe',           '#F3E8FF','#7C3AED','International Sites'],
            ['bi-play-circle-fill','#FFF7ED','#EA580C','Subscriptions'],
            ['bi-bag-fill',        '#FDF2F8','#BE185D','Digital Services'],
            ['bi-bank2',           '#FEF9C3','#CA8A04','Bank Transfers'],
          ];
          foreach ($uses as $u): ?>
          <div class="col-4 col-sm-4">
            <div style="text-align:center;padding:.75rem .5rem;background:var(--g50);border-radius:10px;border:1px solid var(--g100);">
              <div style="width:36px;height:36px;border-radius:10px;background:<?= $u[1] ?>;display:flex;align-items:center;justify-content:center;margin:0 auto .4rem;">
                <i class="bi <?= $u[0] ?>" style="color:<?= $u[2] ?>;font-size:.95rem;"></i>
              </div>
              <div style="font-size:.75rem;font-weight:600;color:var(--primary);"><?= $u[3] ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Security Tips -->
    <div class="usage-card">
      <div style="font-weight:700;font-size:.88rem;margin-bottom:.75rem;"><i class="bi bi-shield-lock-fill me-1 text-warning"></i>Security Tips</div>
      <?php foreach([
        'Never share your card details over the phone or email',
        'Always verify the website is HTTPS before entering card info',
        'Monitor your transactions regularly for unauthorized charges',
        'Report suspicious activity immediately to our support team',
      ] as $tip): ?>
      <div class="d-flex gap-2 mb-2" style="font-size:.82rem;color:var(--g600);">
        <i class="bi bi-dot" style="color:var(--accent);font-size:1.2rem;line-height:1;flex-shrink:0;"></i>
        <span><?= $tip ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php
$card_num_js = $card_number;
$cvv_js = $cvv;
$exp_js = $expiry;

$extra_js = '<script>
const cardNum  = "' . $card_num_js . '";
const cardCvv  = "' . $cvv_js . '";
const cardExp  = "' . $exp_js . '";
let revealed   = false;

function flipCard(){ document.getElementById("vcard").classList.toggle("flipped"); }

function revealCard(){
  revealed = !revealed;
  const btn = document.getElementById("revealBtn");
  if(revealed){
    document.getElementById("vcNum").textContent    = cardNum;
    document.getElementById("vcExp").textContent    = cardExp;
    document.getElementById("vcCvv").textContent    = cardCvv;
    document.getElementById("detailNum").textContent = cardNum;
    document.getElementById("detailExp").textContent = cardExp;
    document.getElementById("detailCvv").textContent = cardCvv;
    btn.innerHTML = \'<i class="bi bi-eye-slash me-1"></i> Hide Details\';
    btn.style.background = "var(--accent)";
  } else {
    document.getElementById("vcNum").textContent    = "•••• •••• •••• ••••";
    document.getElementById("vcExp").textContent    = "••/••";
    document.getElementById("vcCvv").textContent    = "•••";
    document.getElementById("detailNum").textContent = "•••• •••• •••• ••••";
    document.getElementById("detailExp").textContent = "••/••";
    document.getElementById("detailCvv").textContent = "•••";
    btn.innerHTML = \'<i class="bi bi-eye me-1"></i> Reveal Details\';
    btn.style.background = "var(--primary)";
  }
}

function copyCard(){
  navigator.clipboard.writeText(cardNum.replace(/ /g,"")).then(()=>{
    const t = document.createElement("div");
    t.textContent = "Card number copied!";
    Object.assign(t.style,{position:"fixed",bottom:"24px",right:"24px",background:"#111",color:"#fff",padding:".6rem 1.2rem",borderRadius:"8px",fontSize:".85rem",fontWeight:"700",zIndex:"9999",opacity:"1",transition:"opacity .4s"});
    document.body.appendChild(t);
    setTimeout(()=>{ t.style.opacity="0"; setTimeout(()=>t.remove(),400); },2000);
  });
}
</script>';
require_once '../includes/user_layout_end.php';
