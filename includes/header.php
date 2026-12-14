<?php
if (!defined('STOCKLY_APP')) { http_response_code(403); exit('Accès refusé.'); }
?>
<header>
    <b class="logo">▥ Stockly
    </b>
    <div>
        <strong><?= h(ucfirst($u['role'] === 'admin'?'administrateur':$u['role'])) ?>
        </strong>
        <br><?= h($u['prenoms'] . ' ' . $u['nom']) ?>
    </div>
    <form method="post">
        <?php
        token('logout') ?>
        <button>Déconnexion
        </button>
    </form>
</header>
