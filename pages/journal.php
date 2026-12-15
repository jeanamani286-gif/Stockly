<?php
if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }
?>
<h1>Journal système
</h1>
<section class="panel">
    <?php
    foreach (q('SELECT * FROM journal ORDER BY id DESC LIMIT 100') as $v): ?>
    <p><?= h($v['date_evenement'] . ' — ' . $v['evenement']) ?>
    </p>
    <?php
    endforeach ?>
</section>
