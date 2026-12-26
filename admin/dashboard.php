<?php
require_once __DIR__ . '/lib.php';
require_once GR_ROOT . '/config/config.php';
require_once GR_ROOT . '/includes/actualites-lib.php';
/** @var PDO $connexion */

$nbProjets = 0;
$messages = [];
$questionnaires = [];
if (!empty($connexion)) {
    try { $nbProjets = (int) $connexion->query('SELECT COUNT(*) FROM projects')->fetchColumn(); } catch (Exception $e) {}
    try { $messages = $connexion->query('SELECT id, nom AS name, tel, email, message, created_at FROM contact_messages ORDER BY created_at DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}
    try { $questionnaires = $connexion->query('SELECT id, client_name, client_email, client_phone, payload, created_at FROM questionnaire_submissions ORDER BY created_at DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}
}
$nbPubs = count(gr_actu_publications());
$nbReal = count(gr_realisations());
$nbComptes = count(gr_users());

gr_admin_head('Tableau de bord', 'dashboard');
?>
<div class="stats">
  <a class="stat" href="add-project.php"><i class="bi bi-buildings"></i><b><?= $nbProjets ?></b><span>Projets</span></a>
  <a class="stat" href="realisations.php"><i class="bi bi-images"></i><b><?= $nbReal ?></b><span>Photos « Nos réalisations »</span></a>
  <a class="stat" href="actualites.php"><i class="bi bi-newspaper"></i><b><?= $nbPubs ?></b><span>Publications</span></a>
  <a class="stat" href="#messages"><i class="bi bi-envelope"></i><b><?= count($messages) ?></b><span>Messages reçus</span></a>
  <a class="stat" href="#questionnaires"><i class="bi bi-clipboard-check"></i><b><?= count($questionnaires) ?></b><span>Questionnaires</span></a>
  <a class="stat" href="comptes.php"><i class="bi bi-people"></i><b><?= $nbComptes ?></b><span>Comptes admin</span></a>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
  <a href="add-project.php#ajout" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Ajouter un projet</a>
  <a href="realisations.php" class="btn btn-outline-secondary"><i class="bi bi-images"></i> Gérer « Nos réalisations »</a>
  <a href="actualites.php?new=1" class="btn btn-outline-secondary"><i class="bi bi-newspaper"></i> Nouvelle publication</a>
  <a href="comptes.php" class="btn btn-outline-secondary"><i class="bi bi-person-plus"></i> Créer un compte</a>
</div>

<div class="card p-3 mb-4" id="messages">
  <h2 class="card-h">Messages du formulaire de contact</h2>
  <?php if (!$messages): ?>
    <p class="help m-0">Aucun message enregistré.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th>Message</th><th>Reçu le</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($messages as $m): ?>
            <tr>
              <td><?= h($m['name']) ?></td>
              <td><?= h($m['tel']) ?></td>
              <td><?= h($m['email']) ?></td>
              <td style="max-width:360px;word-break:break-word"><?= nl2br(h($m['message'])) ?></td>
              <td class="text-nowrap"><?= h($m['created_at']) ?></td>
              <td>
                <form method="post" action="delete_entry.php" data-confirm="Supprimer ce message ?">
                  <?= gr_csrf_field() ?><input type="hidden" name="type" value="message"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card p-3" id="questionnaires">
  <h2 class="card-h">Questionnaires d'ouverture de dossier</h2>
  <?php if (!$questionnaires): ?>
    <p class="help m-0">Aucune soumission.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead><tr><th>Nom</th><th>Téléphone</th><th>E-mail</th><th>Détails</th><th>Reçu le</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($questionnaires as $q):
            $pl = json_decode((string) $q['payload'], true);
            $full = is_array($pl) ? json_encode($pl, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : (string) $q['payload'];
            $full = str_replace('"on"', '"oui"', $full); ?>
            <tr>
              <td><?= h($q['client_name']) ?></td>
              <td><?= h($q['client_phone']) ?></td>
              <td><?= h($q['client_email']) ?></td>
              <td style="max-width:420px">
                <div class="help" style="white-space:pre-wrap"><?= h(mb_strimwidth($full, 0, 120, '…')) ?></div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-1" data-bs-toggle="modal" data-bs-target="#payload" data-full="<?= h($full) ?>">Voir</button>
              </td>
              <td class="text-nowrap"><?= h($q['created_at']) ?></td>
              <td>
                <form method="post" action="delete_entry.php" data-confirm="Supprimer cette soumission ?">
                  <?= gr_csrf_field() ?><input type="hidden" name="type" value="questionnaire"><input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="payload" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Détails de la soumission</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body"><pre id="payloadText" style="white-space:pre-wrap"></pre></div>
    </div>
  </div>
</div>
<script>
  document.getElementById('payload').addEventListener('show.bs.modal', function (e) {
    document.getElementById('payloadText').textContent = e.relatedTarget.getAttribute('data-full') || '';
  });
</script>
<?php gr_admin_foot();
