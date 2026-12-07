<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$pdo = db();
$tab = clean($_GET['tab'] ?? 'testimonials', 20);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $act = $_POST['act'] ?? '';
    $tid = (int)($_POST['id'] ?? 0);

    /* ---- Testimonials ---- */
    if ($act === 'testimonial_save') {
        $v = [clean($_POST['name'] ?? '', 150), clean($_POST['role'] ?? '', 120), clean($_POST['message'] ?? '', 1000), min(5, max(1, (int)($_POST['rating'] ?? 5))), (int)($_POST['sort_order'] ?? 0)];
        if ($v[0] === '' || $v[2] === '') flash('Name and message are required.', 'error');
        elseif ($tid) { $pdo->prepare('UPDATE testimonials SET name=?,role=?,message=?,rating=?,sort_order=? WHERE id=?')->execute([...$v, $tid]); flash('Testimonial updated.'); }
        else { $pdo->prepare('INSERT INTO testimonials (name,role,message,rating,sort_order) VALUES (?,?,?,?,?)')->execute($v); flash('Testimonial added.'); }
    } elseif ($act === 'testimonial_delete' && $tid) {
        $pdo->prepare('DELETE FROM testimonials WHERE id=?')->execute([$tid]); flash('Testimonial deleted.');
    } elseif ($act === 'testimonial_toggle' && $tid) {
        $pdo->prepare("UPDATE testimonials SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$tid]); flash('Visibility updated.');

    /* ---- Buying guide ---- */
    } elseif ($act === 'guide_save') {
        $title = clean($_POST['title'] ?? '', 190);
        $content = clean($_POST['content'] ?? '', 20000);
        $excerpt = clean($_POST['excerpt'] ?? '', 255);
        $order = (int)($_POST['sort_order'] ?? 0);
        if ($title === '' || $content === '') flash('Title and content are required.', 'error');
        else {
            $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
            $chk = $pdo->prepare('SELECT id FROM buying_guides WHERE slug=? AND id<>?'); $chk->execute([$slug, $tid]);
            if ($chk->fetch()) $slug .= '-' . ($tid ?: time());
            if ($tid) { $pdo->prepare('UPDATE buying_guides SET title=?,slug=?,excerpt=?,content=?,sort_order=? WHERE id=?')->execute([$title,$slug,$excerpt,$content,$order,$tid]); flash('Guide section updated.'); }
            else { $pdo->prepare('INSERT INTO buying_guides (title,slug,excerpt,content,sort_order) VALUES (?,?,?,?,?)')->execute([$title,$slug,$excerpt,$content,$order]); flash('Guide section added.'); }
            log_activity('guide_saved', "Saved guide: $title");
        }
    } elseif ($act === 'guide_delete' && $tid) {
        $pdo->prepare('DELETE FROM buying_guides WHERE id=?')->execute([$tid]); flash('Guide section deleted.');
    } elseif ($act === 'guide_toggle' && $tid) {
        $pdo->prepare("UPDATE buying_guides SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$tid]); flash('Visibility updated.');

    /* ---- FAQs ---- */
    } elseif ($act === 'faq_save') {
        $q2 = clean($_POST['question'] ?? '', 255); $a2 = clean($_POST['answer'] ?? '', 3000); $o = (int)($_POST['sort_order'] ?? 0);
        if ($q2 === '' || $a2 === '') flash('Question and answer are required.', 'error');
        elseif ($tid) { $pdo->prepare('UPDATE faqs SET question=?,answer=?,sort_order=? WHERE id=?')->execute([$q2,$a2,$o,$tid]); flash('FAQ updated.'); }
        else { $pdo->prepare('INSERT INTO faqs (question,answer,sort_order) VALUES (?,?,?)')->execute([$q2,$a2,$o]); flash('FAQ added.'); }
    } elseif ($act === 'faq_delete' && $tid) {
        $pdo->prepare('DELETE FROM faqs WHERE id=?')->execute([$tid]); flash('FAQ deleted.');
    } elseif ($act === 'faq_toggle' && $tid) {
        $pdo->prepare("UPDATE faqs SET status=IF(status='active','inactive','active') WHERE id=?")->execute([$tid]); flash('Visibility updated.');
    }
    redirect('admin/content.php?tab=' . urlencode($tab));
}

$testimonials = $pdo->query('SELECT * FROM testimonials ORDER BY sort_order, id')->fetchAll();
$guides       = $pdo->query('SELECT * FROM buying_guides ORDER BY sort_order, id')->fetchAll();
$faqs         = $pdo->query('SELECT * FROM faqs ORDER BY sort_order, id')->fetchAll();

// Edit targets
$editT = isset($_GET['edit_t']) ? $pdo->query('SELECT * FROM testimonials WHERE id=' . (int)$_GET['edit_t'])->fetch() : null;
$editG = isset($_GET['edit_g']) ? $pdo->query('SELECT * FROM buying_guides WHERE id=' . (int)$_GET['edit_g'])->fetch() : null;
$editF = isset($_GET['edit_f']) ? $pdo->query('SELECT * FROM faqs WHERE id=' . (int)$_GET['edit_f'])->fetch() : null;

$admTitle = 'Site Content'; $active = 'content';
require_once __DIR__ . '/../includes/staff_header.php';
?>

<div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap">
  <?php foreach (['testimonials'=>'Testimonials','guide'=>'Buying Guide','faqs'=>'FAQs'] as $k=>$l): ?>
    <a class="tb-btn <?= $tab === $k ? 'primary' : '' ?>" href="<?= url('admin/content.php?tab=' . $k) ?>"><?= $l ?></a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'testimonials'): ?>
<div class="grid-2" style="grid-template-columns:1fr 2fr">
  <div class="card">
    <div class="card-h"><h3><?= $editT ? 'Edit' : 'Add' ?> Testimonial</h3></div>
    <div class="card-b">
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="act" value="testimonial_save"><input type="hidden" name="id" value="<?= (int)($editT['id'] ?? 0) ?>">
        <div class="fld" style="margin-bottom:12px"><label>Client Name <i>*</i></label><input type="text" name="name" value="<?= e($editT['name'] ?? '') ?>" required maxlength="150"></div>
        <div class="fld" style="margin-bottom:12px"><label>Role / Location</label><input type="text" name="role" value="<?= e($editT['role'] ?? '') ?>" placeholder="e.g. Homeowner, Ayala Alabang" maxlength="120"></div>
        <div class="fld" style="margin-bottom:12px"><label>Testimonial <i>*</i></label><textarea name="message" rows="4" required maxlength="1000"><?= e($editT['message'] ?? '') ?></textarea></div>
        <div class="frm-grid">
          <div class="fld"><label>Rating</label><select name="rating"><?php for ($i=5;$i>=1;$i--): ?><option value="<?= $i ?>" <?= (int)($editT['rating'] ?? 5) === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i>1?'s':'' ?></option><?php endfor; ?></select></div>
          <div class="fld"><label>Sort Order</label><input type="number" name="sort_order" value="<?= (int)($editT['sort_order'] ?? 0) ?>"></div>
        </div>
        <div class="form-actions" style="margin-top:16px;padding-top:0;border:0">
          <?php if ($editT): ?><a class="btn btn-ghost btn-sm" href="<?= url('admin/content.php?tab=testimonials') ?>">Cancel</a><?php endif; ?>
          <button class="btn btn-sm" type="submit"><?= $editT ? 'Save' : 'Add' ?></button>
        </div>
      </form>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h3>All Testimonials</h3><div class="sub"><?= count($testimonials) ?> entries</div></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($testimonials as $t): ?>
      <tr>
        <td><div class="t-name"><?= e($t['name']) ?> <span style="color:var(--adm-gold)"><?= str_repeat('★',(int)$t['rating']) ?></span></div>
            <div class="t-sub"><?= e($t['role']) ?> — “<?= e(mb_strimwidth($t['message'],0,90,'…')) ?>”</div></td>
        <td><span class="st <?= status_class($t['status']) ?>"><?= e($t['status']) ?></span></td>
        <td><div class="row-actions">
          <a class="icon-btn" href="<?= url('admin/content.php?tab=testimonials&edit_t=' . $t['id']) ?>"><?= icon('edit', 14) ?></a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="testimonial_toggle"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="icon-btn" title="Toggle visibility"><?= icon($t['status']==='active'?'eye':'x',14) ?></button></form>
          <form method="post" style="display:inline" data-confirm="Delete this testimonial?"><?= csrf_field() ?><input type="hidden" name="act" value="testimonial_delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="icon-btn danger"><?= icon('trash', 14) ?></button></form>
        </div></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>

<?php elseif ($tab === 'guide'): ?>
<div class="grid-2" style="grid-template-columns:1fr 2fr">
  <div class="card">
    <div class="card-h"><h3><?= $editG ? 'Edit' : 'Add' ?> Guide Section</h3></div>
    <div class="card-b">
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="act" value="guide_save"><input type="hidden" name="id" value="<?= (int)($editG['id'] ?? 0) ?>">
        <div class="fld" style="margin-bottom:12px"><label>Section Title <i>*</i></label><input type="text" name="title" value="<?= e($editG['title'] ?? '') ?>" required maxlength="190"></div>
        <div class="fld" style="margin-bottom:12px"><label>Excerpt / Tagline</label><input type="text" name="excerpt" value="<?= e($editG['excerpt'] ?? '') ?>" maxlength="255"></div>
        <div class="fld" style="margin-bottom:12px"><label>Content <i>*</i></label><textarea name="content" rows="12" required><?= e($editG['content'] ?? '') ?></textarea><span class="hint">Use blank lines for paragraphs. Use "•" or "-" for list items.</span></div>
        <div class="fld"><label>Sort Order</label><input type="number" name="sort_order" value="<?= (int)($editG['sort_order'] ?? 0) ?>"></div>
        <div class="form-actions" style="margin-top:16px;padding-top:0;border:0">
          <?php if ($editG): ?><a class="btn btn-ghost btn-sm" href="<?= url('admin/content.php?tab=guide') ?>">Cancel</a><?php endif; ?>
          <button class="btn btn-sm" type="submit"><?= $editG ? 'Save' : 'Add' ?> Section</button>
        </div>
      </form>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h3>Guide Sections</h3><div class="sub"><?= count($guides) ?> chapters · <a href="<?= url('guide.php') ?>" target="_blank" style="color:var(--adm-gold)">view page</a></div></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($guides as $i=>$g): ?>
      <tr>
        <td style="width:40px;color:var(--adm-gold);font-family:var(--ff-d)"><?= str_pad($i+1,2,'0',STR_PAD_LEFT) ?></td>
        <td><div class="t-name"><?= e($g['title']) ?></div><div class="t-sub"><?= e(mb_strimwidth($g['excerpt'] ?: $g['content'],0,80,'…')) ?></div></td>
        <td><span class="st <?= status_class($g['status']) ?>"><?= e($g['status']) ?></span></td>
        <td><div class="row-actions">
          <a class="icon-btn" href="<?= url('admin/content.php?tab=guide&edit_g=' . $g['id']) ?>"><?= icon('edit', 14) ?></a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="guide_toggle"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="icon-btn"><?= icon($g['status']==='active'?'eye':'x',14) ?></button></form>
          <form method="post" style="display:inline" data-confirm="Delete this guide section?"><?= csrf_field() ?><input type="hidden" name="act" value="guide_delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="icon-btn danger"><?= icon('trash', 14) ?></button></form>
        </div></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>

<?php else: ?>
<div class="grid-2" style="grid-template-columns:1fr 2fr">
  <div class="card">
    <div class="card-h"><h3><?= $editF ? 'Edit' : 'Add' ?> FAQ</h3></div>
    <div class="card-b">
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="act" value="faq_save"><input type="hidden" name="id" value="<?= (int)($editF['id'] ?? 0) ?>">
        <div class="fld" style="margin-bottom:12px"><label>Question <i>*</i></label><input type="text" name="question" value="<?= e($editF['question'] ?? '') ?>" required maxlength="255"></div>
        <div class="fld" style="margin-bottom:12px"><label>Answer <i>*</i></label><textarea name="answer" rows="5" required maxlength="3000"><?= e($editF['answer'] ?? '') ?></textarea></div>
        <div class="fld"><label>Sort Order</label><input type="number" name="sort_order" value="<?= (int)($editF['sort_order'] ?? 0) ?>"></div>
        <div class="form-actions" style="margin-top:16px;padding-top:0;border:0">
          <?php if ($editF): ?><a class="btn btn-ghost btn-sm" href="<?= url('admin/content.php?tab=faqs') ?>">Cancel</a><?php endif; ?>
          <button class="btn btn-sm" type="submit"><?= $editF ? 'Save' : 'Add' ?></button>
        </div>
      </form>
    </div>
  </div>
  <div class="card">
    <div class="card-h"><h3>All FAQs</h3><div class="sub"><?= count($faqs) ?> entries</div></div>
    <div class="tbl-wrap"><table class="tbl"><tbody>
      <?php foreach ($faqs as $f): ?>
      <tr>
        <td><div class="t-name"><?= e($f['question']) ?></div><div class="t-sub"><?= e(mb_strimwidth($f['answer'],0,90,'…')) ?></div></td>
        <td><span class="st <?= status_class($f['status']) ?>"><?= e($f['status']) ?></span></td>
        <td><div class="row-actions">
          <a class="icon-btn" href="<?= url('admin/content.php?tab=faqs&edit_f=' . $f['id']) ?>"><?= icon('edit', 14) ?></a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="faq_toggle"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="icon-btn"><?= icon($f['status']==='active'?'eye':'x',14) ?></button></form>
          <form method="post" style="display:inline" data-confirm="Delete this FAQ?"><?= csrf_field() ?><input type="hidden" name="act" value="faq_delete"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><button class="icon-btn danger"><?= icon('trash', 14) ?></button></form>
        </div></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/staff_footer.php'; ?>
