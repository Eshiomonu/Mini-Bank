<?php
require_once '../includes/db.php';
redirectIfNotAdmin();

$admin_page  = 'transfers';
$admin_title = 'Transfer Approvals';

$msg = ''; $msgType = 'success';

// ── Handle POST actions ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['tx_id'])) {
    $tx_id  = intval($_POST['tx_id']);
    $action = $_POST['action'];
    $notes  = sanitize($conn, $_POST['admin_notes'] ?? '');

    $txQ = $conn->prepare("SELECT * FROM transactions WHERE id=? AND status IN ('Pending','Delayed')");
    $txQ->bind_param("i", $tx_id); $txQ->execute();
    $tx = $txQ->get_result()->fetch_assoc(); $txQ->close();

    if (!$tx) {
        $msg = 'Transaction not found or already finalised.'; $msgType = 'danger';

    } elseif ($action === 'approve') {
        // ── Approve ────────────────────────────────────────────────────────
        if ($tx['type'] === 'Wire Transfer') {
            // Wire: just mark Completed — no internal credit
            $upd = $conn->prepare("
                UPDATE transactions
                SET status='Completed', admin_notes=?, reviewed_at=NOW()
                WHERE id=?
            ");
            $upd->bind_param("si", $notes, $tx_id); $upd->execute(); $upd->close();
            $msg = 'Wire transfer approved and marked Completed.';

        } else {
            // Domestic transfer: credit recipient
            $rAcct = sanitize($conn, $_POST['recipient_acct'] ?? '');
            $rQ = $conn->prepare("SELECT id, balance FROM users WHERE account_number=?");
            $rQ->bind_param("s", $rAcct); $rQ->execute();
            $recipient = $rQ->get_result()->fetch_assoc(); $rQ->close();
            if (!$recipient) {
                $msg = 'Recipient account not found.'; $msgType = 'danger';
            } else {
                $newRBal = $recipient['balance'] + $tx['amount'];
                $upR = $conn->prepare("UPDATE users SET balance=? WHERE id=?");
                $upR->bind_param("di", $newRBal, $recipient['id']); $upR->execute(); $upR->close();

                $upTx = $conn->prepare("
                    UPDATE transactions
                    SET status='Completed', admin_notes=?, reviewed_at=NOW()
                    WHERE id=?
                ");
                $upTx->bind_param("si", $notes, $tx_id); $upTx->execute(); $upTx->close();

                $ref  = 'CR'.$tx['reference']; $type = 'Credit'; $status = 'Completed';
                $desc = 'Transfer from '.$tx['sender'];
                $log = $conn->prepare("INSERT INTO transactions (user_id,type,amount,description,sender,status,reference) VALUES (?,?,?,?,?,?,?)");
                $log->bind_param("isdssss", $recipient['id'], $type, $tx['amount'], $desc, $tx['sender'], $status, $ref);
                $log->execute(); $log->close();
                $msg = 'Transfer approved. Funds credited to recipient.';
            }
        }

    } elseif ($action === 'delay') {
        // ── Delay (wire only) ─────────────────────────────────────────────
        $upd = $conn->prepare("
            UPDATE transactions
            SET status='Delayed', admin_notes=?, reviewed_at=NOW()
            WHERE id=?
        ");
        $upd->bind_param("si", $notes, $tx_id); $upd->execute(); $upd->close();
        $msg = 'Wire transfer marked as Delayed. Customer will see your note.'; $msgType = 'warning';

    } elseif ($action === 'reject') {
        // ── Reject: refund sender ─────────────────────────────────────────
        $sQ = $conn->prepare("SELECT id, balance FROM users WHERE id=?");
        $sQ->bind_param("i", $tx['user_id']); $sQ->execute();
        $sender = $sQ->get_result()->fetch_assoc(); $sQ->close();
        if ($sender) {
            $newSBal = $sender['balance'] + $tx['amount'];
            $upS = $conn->prepare("UPDATE users SET balance=? WHERE id=?");
            $upS->bind_param("di", $newSBal, $sender['id']); $upS->execute(); $upS->close();
        }
        $upTx = $conn->prepare("
            UPDATE transactions
            SET status='Failed', admin_notes=?, reviewed_at=NOW()
            WHERE id=?
        ");
        $upTx->bind_param("si", $notes, $tx_id); $upTx->execute(); $upTx->close();
        $msg = 'Transfer rejected. Sender balance refunded.'; $msgType = 'warning';
    }
}

// ── Fetch data ──────────────────────────────────────────────────────────────
$pendingWires = $conn->query("
    SELECT t.*, u.first_name, u.last_name, u.account_number AS sender_account, u.email
    FROM transactions t JOIN users u ON t.user_id=u.id
    WHERE t.type='Wire Transfer' AND t.status IN ('Pending','Delayed')
    ORDER BY t.created_at ASC
")->fetch_all(MYSQLI_ASSOC);

$pendingDomestic = $conn->query("
    SELECT t.*, u.first_name, u.last_name, u.account_number AS sender_account
    FROM transactions t JOIN users u ON t.user_id=u.id
    WHERE t.type='Transfer' AND t.status='Pending'
    ORDER BY t.created_at ASC
")->fetch_all(MYSQLI_ASSOC);

$wireHistory = $conn->query("
    SELECT t.*, u.first_name, u.last_name
    FROM transactions t JOIN users u ON t.user_id=u.id
    WHERE t.type='Wire Transfer'
    ORDER BY t.created_at DESC LIMIT 30
")->fetch_all(MYSQLI_ASSOC);

$allTransfers = $conn->query("
    SELECT t.*, u.first_name, u.last_name, u.account_number AS sender_account
    FROM transactions t JOIN users u ON t.user_id=u.id
    WHERE t.type='Transfer'
    ORDER BY t.created_at DESC LIMIT 30
")->fetch_all(MYSQLI_ASSOC);

require_once '../includes/admin_layout.php';
?>

<style>
/* Modal overlay */
.review-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:2000;align-items:center;justify-content:center;padding:1rem;}
.review-modal.open{display:flex;}
.modal-box{background:#fff;border-radius:16px;width:100%;max-width:540px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25);}
.modal-hdr{padding:1.25rem 1.5rem;display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid var(--g100);}
.modal-hdr h6{margin:0;font-weight:700;font-size:1rem;}
.modal-body-inner{padding:1.5rem;}
.modal-footer-inner{padding:1rem 1.5rem;border-top:1.5px solid var(--g100);display:flex;gap:.65rem;justify-content:flex-end;flex-wrap:wrap;}

/* Wire detail expand */
.wire-expand{display:none;margin-top:.75rem;padding:.85rem 1rem;background:var(--g50,#f9fafb);border-radius:10px;border:1.5px solid var(--g100);font-size:.82rem;}
.wire-expand.show{display:block;}
.wire-drow{display:flex;gap:.5rem;margin-bottom:.4rem;}
.wire-drow .lbl{min-width:120px;color:var(--g400);font-weight:600;}
.wire-drow .val{color:var(--primary);font-weight:500;}
</style>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?> border-0 rounded-3 mb-3" style="font-size:.87rem;">
  <i class="bi bi-<?= $msgType==='success'?'check-circle-fill':($msgType==='warning'?'exclamation-triangle-fill':'x-circle-fill') ?> me-2"></i>
  <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════
     SECTION 1: PENDING WIRE TRANSFERS
═══════════════════════════════════════════════ -->
<div class="a-card mb-4">
  <div class="a-card-hdr">
    <span class="hdr-t">
      <i class="bi bi-globe-americas me-2" style="color:#4338CA;"></i>
      Wire Transfers — Pending Review
      <span class="pill ms-2" style="background:#EEF2FF;color:#4338CA;"><?= count($pendingWires) ?></span>
    </span>
    <?php
    $pendingCount  = count(array_filter($pendingWires, fn($w)=>$w['status']==='Pending'));
    $delayedCount  = count(array_filter($pendingWires, fn($w)=>$w['status']==='Delayed'));
    if ($pendingCount): ?><span class="pill pill-amber"><?= $pendingCount ?> pending</span><?php endif; ?>
    <?php if ($delayedCount): ?><span class="pill ms-1" style="background:#EEF2FF;color:#4338CA;"><?= $delayedCount ?> delayed</span><?php endif; ?>
  </div>

  <?php if (empty($pendingWires)): ?>
  <div class="empty-state">
    <i class="bi bi-check-circle-fill" style="color:var(--green-lt);"></i>
    <p>No pending wire transfers — all clear.</p>
  </div>
  <?php else: ?>
  <div style="padding:.5rem 0;">
    <?php foreach ($pendingWires as $w):
      $isDelayed = ($w['status'] === 'Delayed');
      $borderCol = $isDelayed ? '#a5b4fc' : '#fde68a';
      $bgCol     = $isDelayed ? '#EEF2FF' : '#FFFBEB';
    ?>
    <div style="margin:.75rem 1rem;border:1.5px solid <?= $borderCol ?>;background:<?= $bgCol ?>;border-radius:12px;padding:1.1rem 1.25rem;">

      <!-- Top row -->
      <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
        <div>
          <div style="font-weight:700;font-size:.92rem;color:var(--primary);">
            <?= htmlspecialchars($w['first_name'].' '.$w['last_name']) ?>
            <span style="font-weight:400;color:var(--g400);font-size:.8rem;">
              Acct: <code style="font-size:.78rem;"><?= htmlspecialchars($w['sender_account']) ?></code>
            </span>
          </div>
          <div style="font-size:.78rem;color:var(--g400);margin-top:.15rem;">
            <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y H:i', strtotime($w['created_at'])) ?>
            &bull; Ref: <code style="font-size:.75rem;"><?= htmlspecialchars($w['reference']) ?></code>
          </div>
        </div>
        <div class="text-end">
          <div style="font-family:'Playfair Display',serif;font-size:1.2rem;font-weight:700;color:var(--primary);"><?= formatCurrency($w['amount']) ?></div>
          <?php if ($isDelayed): ?>
          <span class="pill" style="font-size:.7rem;background:#EEF2FF;color:#4338CA;"><i class="bi bi-hourglass-split"></i> Delayed</span>
          <?php else: ?>
          <span class="pill pill-amber" style="font-size:.7rem;"><i class="bi bi-clock"></i> Pending</span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recipient summary -->
      <div style="margin-top:.75rem;display:flex;flex-wrap:wrap;gap:.5rem 1.5rem;font-size:.83rem;">
        <div><span style="color:var(--g400);">To:</span> <strong><?= htmlspecialchars($w['wire_account_name'] ?: '—') ?></strong></div>
        <div><span style="color:var(--g400);">Bank:</span> <?= htmlspecialchars($w['wire_bank_name'] ?: '—') ?></div>
        <div><span style="color:var(--g400);">Country:</span> <?= htmlspecialchars($w['wire_country'] ?: '—') ?></div>
        <?php if ($w['wire_swift']): ?>
        <div><span style="color:var(--g400);">SWIFT:</span> <code style="font-size:.78rem;"><?= htmlspecialchars($w['wire_swift']) ?></code></div>
        <?php endif; ?>
      </div>

      <!-- Expand toggle -->
      <button type="button" class="btn-link mt-2" style="font-size:.78rem;color:var(--accent);background:none;border:none;padding:0;cursor:pointer;"
        onclick="toggleWireDetails(<?= $w['id'] ?>)">
        <i class="bi bi-chevron-down me-1" id="chevron-<?= $w['id'] ?>"></i>View full wire details
      </button>

      <!-- Expandable detail panel -->
      <div class="wire-expand" id="wire-detail-<?= $w['id'] ?>">
        <?php foreach([
          ['Beneficiary',   $w['wire_account_name']],
          ['Bank Name',     $w['wire_bank_name']],
          ['Account/IBAN',  $w['wire_acct_number']],
          ['Routing/Sort',  $w['wire_routing']  ?: '—'],
          ['SWIFT/BIC',     $w['wire_swift']    ?: '—'],
          ['Country',       $w['wire_country']  ?: '—'],
          ['Purpose',       $w['description']   ?: '—'],
          ['Amount',        formatCurrency($w['amount'])],
          ['Submitted',     date('M d, Y H:i', strtotime($w['created_at']))],
        ] as $row): ?>
        <div class="wire-drow">
          <span class="lbl"><?= $row[0] ?>:</span>
          <span class="val"><?= htmlspecialchars($row[1]) ?></span>
        </div>
        <?php endforeach; ?>
        <?php if (!empty($w['admin_notes'])): ?>
        <div class="wire-drow">
          <span class="lbl">Previous Note:</span>
          <span class="val" style="color:#92400E;"><?= htmlspecialchars($w['admin_notes']) ?></span>
        </div>
        <?php endif; ?>
      </div>

      <!-- Action buttons -->
      <div class="d-flex gap-2 flex-wrap mt-3">
        <button type="button" class="act-btn act-btn-ok"
          onclick="openReviewModal(<?= $w['id'] ?>, 'approve', '<?= htmlspecialchars(addslashes($w['wire_account_name'] ?: $w['recipient'])) ?>', '<?= formatCurrency($w['amount']) ?>')">
          <i class="bi bi-check-lg"></i> Approve
        </button>
        <button type="button" class="act-btn" style="background:#EEF2FF;color:#4338CA;border:1px solid #C7D2FE;"
          onclick="openReviewModal(<?= $w['id'] ?>, 'delay', '<?= htmlspecialchars(addslashes($w['wire_account_name'] ?: $w['recipient'])) ?>', '<?= formatCurrency($w['amount']) ?>')">
          <i class="bi bi-hourglass-split"></i> Delay
        </button>
        <button type="button" class="act-btn act-btn-ban"
          onclick="openReviewModal(<?= $w['id'] ?>, 'reject', '<?= htmlspecialchars(addslashes($w['wire_account_name'] ?: $w['recipient'])) ?>', '<?= formatCurrency($w['amount']) ?>')">
          <i class="bi bi-x-lg"></i> Reject
        </button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- ═══════════════════════════════════════════════
     SECTION 2: PENDING DOMESTIC TRANSFERS
═══════════════════════════════════════════════ -->
<div class="a-card mb-4">
  <div class="a-card-hdr">
    <span class="hdr-t">
      <i class="bi bi-arrow-left-right me-2" style="color:var(--amber);"></i>
      Domestic Transfers — Pending
      <span class="pill pill-amber ms-2"><?= count($pendingDomestic) ?></span>
    </span>
  </div>

  <?php if (empty($pendingDomestic)): ?>
  <div class="empty-state">
    <i class="bi bi-check-circle-fill" style="color:var(--green-lt);"></i>
    <p>No pending domestic transfers.</p>
  </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="a-table">
      <thead>
        <tr>
          <th>Ref</th><th>Sender</th><th class="hide-sm">Sender Acct</th>
          <th>Recipient</th><th class="hide-sm">Recip. Acct</th>
          <th>Amount</th><th class="hide-sm">Date</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($pendingDomestic as $tx):
        $rAcctDisplay = '—';
        $nameParts = explode(' ', trim($tx['recipient'] ?? ''), 2);
        if (count($nameParts) >= 2) {
            $rQ2 = $conn->prepare("SELECT account_number FROM users WHERE first_name=? AND last_name=?");
            $rQ2->bind_param("ss", $nameParts[0], $nameParts[1]); $rQ2->execute();
            $rRow = $rQ2->get_result()->fetch_assoc(); $rQ2->close();
            if ($rRow) $rAcctDisplay = $rRow['account_number'];
        }
      ?>
      <tr>
        <td><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($tx['reference']??'—') ?></code></td>
        <td style="font-weight:600;font-size:.84rem;"><?= htmlspecialchars($tx['first_name'].' '.$tx['last_name']) ?></td>
        <td class="hide-sm"><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($tx['sender_account']) ?></code></td>
        <td style="font-weight:600;font-size:.84rem;"><?= htmlspecialchars($tx['recipient']??'—') ?></td>
        <td class="hide-sm"><code style="font-size:.76rem;background:var(--amber-lt);color:var(--amber);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($rAcctDisplay) ?></code></td>
        <td style="font-weight:700;"><?= formatCurrency($tx['amount']) ?></td>
        <td class="hide-sm" style="color:var(--g400);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y H:i',strtotime($tx['created_at'])) ?></td>
        <td>
          <div class="d-flex gap-1 flex-wrap">
            <button type="button" class="act-btn act-btn-ok"
              onclick="openReviewModal(<?= $tx['id'] ?>, 'approve', '<?= htmlspecialchars(addslashes($tx['recipient'])) ?>', '<?= formatCurrency($tx['amount']) ?>', '<?= htmlspecialchars(addslashes($rAcctDisplay)) ?>')">
              <i class="bi bi-check-lg"></i> Approve
            </button>
            <button type="button" class="act-btn act-btn-ban"
              onclick="openReviewModal(<?= $tx['id'] ?>, 'reject', '<?= htmlspecialchars(addslashes($tx['recipient'])) ?>', '<?= formatCurrency($tx['amount']) ?>')">
              <i class="bi bi-x-lg"></i> Reject
            </button>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- ═══════════════════════════════════════════════
     SECTION 3: WIRE HISTORY
═══════════════════════════════════════════════ -->
<div class="a-card mb-4">
  <div class="a-card-hdr"><span class="hdr-t"><i class="bi bi-globe-americas me-2"></i>Wire Transfer History</span></div>
  <div class="table-responsive">
    <table class="a-table">
      <thead>
        <tr>
          <th>Ref</th><th>Sender</th><th>Beneficiary</th>
          <th class="hide-sm">Bank / Country</th>
          <th>Amount</th><th class="hide-sm">Date</th>
          <th>Status</th><th class="hide-sm">Notes</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($wireHistory as $w):
        $sp = match($w['status']){
          'Completed' => ['pill-green',   'bi-check-circle-fill'],
          'Pending'   => ['pill-amber',   'bi-clock'],
          'Delayed'   => ['',             'bi-hourglass-split'],
          'Failed'    => ['pill-red',     'bi-x-circle-fill'],
          default     => ['pill-gray',    'bi-dash-circle'],
        };
        $delayStyle = ($w['status']==='Delayed') ? 'background:#EEF2FF;color:#4338CA;border:1px solid #C7D2FE;' : '';
      ?>
      <tr>
        <td><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($w['reference']??'—') ?></code></td>
        <td style="font-weight:600;font-size:.84rem;"><?= htmlspecialchars($w['first_name'].' '.$w['last_name']) ?></td>
        <td style="font-size:.84rem;"><?= htmlspecialchars($w['wire_account_name'] ?: $w['recipient'] ?: '—') ?></td>
        <td class="hide-sm" style="font-size:.8rem;color:var(--g600);">
          <?= htmlspecialchars($w['wire_bank_name'] ?: '—') ?>
          <?php if ($w['wire_country']): ?><br><span style="font-size:.75rem;"><?= htmlspecialchars($w['wire_country']) ?></span><?php endif; ?>
        </td>
        <td style="font-weight:700;"><?= formatCurrency($w['amount']) ?></td>
        <td class="hide-sm" style="color:var(--g400);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y',strtotime($w['created_at'])) ?></td>
        <td>
          <span class="pill <?= $sp[0] ?>" style="<?= $delayStyle ?>font-size:.75rem;">
            <i class="bi <?= $sp[1] ?>"></i> <?= htmlspecialchars($w['status']) ?>
          </span>
          <?php if ($w['reviewed_at']): ?>
          <div style="font-size:.7rem;color:var(--g400);margin-top:.2rem;"><?= date('M d H:i',strtotime($w['reviewed_at'])) ?></div>
          <?php endif; ?>
        </td>
        <td class="hide-sm" style="font-size:.78rem;color:#92400E;max-width:180px;">
          <?= !empty($w['admin_notes']) ? '<i class="bi bi-chat-square-text me-1"></i>'.htmlspecialchars(mb_strimwidth($w['admin_notes'],0,80,'…')) : '<span style="color:var(--g400);">—</span>' ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ═══════════════════════════════════════════════
     SECTION 4: DOMESTIC TRANSFER HISTORY
═══════════════════════════════════════════════ -->
<div class="a-card">
  <div class="a-card-hdr"><span class="hdr-t"><i class="bi bi-arrow-left-right me-2"></i>Domestic Transfer History</span></div>
  <div class="table-responsive">
    <table class="a-table">
      <thead><tr><th>Ref</th><th>Sender</th><th>Recipient</th><th>Amount</th><th class="hide-sm">Date</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($allTransfers as $tx):
        $sp = match($tx['status']){'Completed'=>'pill-green','Pending'=>'pill-amber','Failed'=>'pill-red',default=>'pill-gray'};
      ?>
      <tr>
        <td><code style="font-size:.76rem;background:var(--g100);padding:.15rem .4rem;border-radius:4px;"><?= htmlspecialchars($tx['reference']??'—') ?></code></td>
        <td style="font-weight:600;font-size:.84rem;"><?= htmlspecialchars($tx['first_name'].' '.$tx['last_name']) ?></td>
        <td style="color:var(--g600);font-size:.84rem;"><?= htmlspecialchars($tx['recipient']??'—') ?></td>
        <td style="font-weight:700;"><?= formatCurrency($tx['amount']) ?></td>
        <td class="hide-sm" style="color:var(--g400);font-size:.8rem;white-space:nowrap;"><?= date('M d, Y',strtotime($tx['created_at'])) ?></td>
        <td><span class="pill <?= $sp ?>"><?= htmlspecialchars($tx['status']) ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ═══════════════════════════════════════════════
     REVIEW MODAL
═══════════════════════════════════════════════ -->
<div class="review-modal" id="reviewModal">
  <div class="modal-box">
    <div class="modal-hdr">
      <h6 id="modalTitle">Review Transfer</h6>
      <button type="button" onclick="closeModal()" style="background:none;border:none;font-size:1.2rem;cursor:pointer;color:var(--g400);">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <form method="POST" id="reviewForm">
      <input type="hidden" name="tx_id"         id="modalTxId">
      <input type="hidden" name="action"         id="modalAction">
      <input type="hidden" name="recipient_acct" id="modalRecipientAcct">

      <div class="modal-body-inner">
        <!-- Summary -->
        <div id="modalSummary" style="background:var(--g50,#f9fafb);border-radius:10px;padding:.85rem 1rem;margin-bottom:1.25rem;font-size:.88rem;">
          <div style="display:flex;justify-content:space-between;margin-bottom:.3rem;">
            <span style="color:var(--g400);">Recipient</span>
            <strong id="modalRecipientName"></strong>
          </div>
          <div style="display:flex;justify-content:space-between;">
            <span style="color:var(--g400);">Amount</span>
            <strong id="modalAmount" style="color:var(--primary);font-family:'Playfair Display',serif;font-size:1.1rem;"></strong>
          </div>
        </div>

        <!-- Action-specific message -->
        <div id="modalActionMsg" style="border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.85rem;display:flex;gap:.6rem;align-items:flex-start;"></div>

        <!-- Notes field -->
        <div>
          <label style="font-weight:600;font-size:.84rem;color:#475569;margin-bottom:.35rem;display:block;" id="notesLabel">
            Admin Note <span id="notesRequired" style="color:var(--g400);">(optional)</span>
          </label>
          <textarea name="admin_notes" id="adminNotesField" class="form-control" rows="3"
            placeholder="Add a note that the customer will see on their transfer..."
            style="border:1.5px solid var(--g200);border-radius:10px;font-size:.87rem;resize:vertical;"></textarea>
          <div style="font-size:.75rem;color:var(--g400);margin-top:.35rem;" id="notesHint">
            This note will be visible to the customer in their wire transfer history.
          </div>
        </div>
      </div>

      <div class="modal-footer-inner">
        <button type="button" onclick="closeModal()" style="border:1.5px solid var(--g200);background:#fff;border-radius:9px;padding:.55rem 1.2rem;font-weight:600;font-size:.87rem;cursor:pointer;">Cancel</button>
        <button type="submit" id="modalSubmitBtn" style="border-radius:9px;padding:.55rem 1.4rem;font-weight:700;font-size:.87rem;border:none;cursor:pointer;"></button>
      </div>
    </form>
  </div>
</div>

<?php require_once '../includes/admin_layout_end.php'; ?>

<script>
function openReviewModal(txId, action, recipientName, amount, recipientAcct='') {
  document.getElementById('modalTxId').value          = txId;
  document.getElementById('modalAction').value        = action;
  document.getElementById('modalRecipientAcct').value = recipientAcct;
  document.getElementById('modalRecipientName').textContent = recipientName;
  document.getElementById('modalAmount').textContent  = amount;
  document.getElementById('adminNotesField').value    = '';

  const msg   = document.getElementById('modalActionMsg');
  const btn   = document.getElementById('modalSubmitBtn');
  const title = document.getElementById('modalTitle');
  const hint  = document.getElementById('notesHint');
  const req   = document.getElementById('notesRequired');

  if (action === 'approve') {
    title.textContent = 'Approve Transfer';
    msg.style.cssText = 'background:#f0fdf4;border:1.5px solid #86efac;border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.85rem;display:flex;gap:.6rem;align-items:flex-start;';
    msg.innerHTML     = '<i class="bi bi-check-circle-fill" style="color:#16a34a;"></i><span>This will <strong>mark the wire as Completed</strong>. Add an optional note for the customer.</span>';
    btn.textContent   = '✓ Approve Transfer';
    btn.style.cssText = 'background:#16a34a;color:#fff;border-radius:9px;padding:.55rem 1.4rem;font-weight:700;font-size:.87rem;border:none;cursor:pointer;';
    req.textContent   = '(optional)';
    hint.textContent  = 'The customer will see this note alongside Completed status.';

  } else if (action === 'delay') {
    title.textContent = 'Mark as Delayed';
    msg.style.cssText = 'background:#EEF2FF;border:1.5px solid #C7D2FE;border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.85rem;display:flex;gap:.6rem;align-items:flex-start;';
    msg.innerHTML     = '<i class="bi bi-hourglass-split" style="color:#4338CA;"></i><span>This will set status to <strong>Delayed</strong>. The customer will see your note explaining the hold.</span>';
    btn.textContent   = '⏸ Mark as Delayed';
    btn.style.cssText = 'background:#4338CA;color:#fff;border-radius:9px;padding:.55rem 1.4rem;font-weight:700;font-size:.87rem;border:none;cursor:pointer;';
    req.textContent   = '(recommended)';
    hint.textContent  = 'Explain to the customer why this wire is being held — e.g. compliance review, missing documents.';

  } else { // reject
    title.textContent = 'Reject & Refund';
    msg.style.cssText = 'background:#fef2f2;border:1.5px solid #fca5a5;border-radius:10px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.85rem;display:flex;gap:.6rem;align-items:flex-start;';
    msg.innerHTML     = '<i class="bi bi-x-circle-fill" style="color:#ef4444;"></i><span>This will <strong>reject the wire and refund</strong> the sender. Add a reason so the customer understands.</span>';
    btn.textContent   = '✕ Reject & Refund';
    btn.style.cssText = 'background:#ef4444;color:#fff;border-radius:9px;padding:.55rem 1.4rem;font-weight:700;font-size:.87rem;border:none;cursor:pointer;';
    req.textContent   = '(recommended)';
    hint.textContent  = 'This note will be shown to the customer alongside the Failed status.';
  }

  document.getElementById('reviewModal').classList.add('open');
  setTimeout(()=>document.getElementById('adminNotesField').focus(), 150);
}

function closeModal() {
  document.getElementById('reviewModal').classList.remove('open');
}

// Close on backdrop click
document.getElementById('reviewModal').addEventListener('click', function(e){
  if (e.target === this) closeModal();
});

function toggleWireDetails(id) {
  const el  = document.getElementById('wire-detail-'+id);
  const chv = document.getElementById('chevron-'+id);
  const open = el.classList.toggle('show');
  chv.className = open ? 'bi bi-chevron-up me-1' : 'bi bi-chevron-down me-1';
}
</script>
