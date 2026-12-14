<?php

if (!defined('STOCKLY_APP')) {
    http_response_code(403);
    exit('Accès refusé.');
}

if (!$admin || !$u || $u['role'] !== 'admin') {
    http_response_code(403);
    exit('Accès refusé.');
}

?>

<h1>Utilisateurs</h1>

<?php if (isset($_GET['deleted'])): ?>

    <div class="notice">
        L'utilisateur a été supprimé avec succès.
    </div>

<?php endif; ?>

<section class="panel">

    <!-- Formulaire de création -->

    <form method="post">

        <?php token('user'); ?>

        <input
            name="nom"
            placeholder="Nom"
            required
        >

        <input
            name="prenoms"
            placeholder="Prénoms"
            required
        >

        <input
            name="password"
            type="password"
            placeholder="Mot de passe"
            required
            minlength="8"
        >

        <select name="role">
            <option value="vendeur">Vendeur</option>
            <option value="responsable">Responsable</option>
        </select>

        <button class="primary">
            Créer
        </button>

    </form>

    <!-- Liste des utilisateurs -->

    <table>

        <tr>
            <th>Identifiant</th>
            <th>Nom</th>
            <th>Fonction</th>
            <th>État</th>
            <th>Actions</th>
        </tr>

        <?php foreach (q('SELECT * FROM utilisateurs') as $v): ?>

            <tr>

                <td>
                    <?= h($v['identifiant']) ?>
                </td>

                <td>
                    <?= h($v['nom'] . ' ' . $v['prenoms']) ?>
                </td>

                <td>
                    <?= h($v['role']) ?>
                </td>

                <td>
                    <?= $v['actif'] ? 'Actif' : 'Inactif' ?>
                </td>

                <td>

                    <?php if ($v['role'] !== 'admin'): ?>

                        <div class="user-actions">

                            <!-- Activation / Désactivation -->

                            <form method="post">

                                <?php token('toggle'); ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $v['id'] ?>"
                                >

                                <button type="submit">

                                    <?= $v['actif']
                                        ? 'Désactiver'
                                        : 'Activer' ?>

                                </button>

                            </form>

                            <!-- Suppression -->

                            <form
                                method="post"
                                onsubmit="return confirm(
                                    'ATTENTION : voulez-vous vraiment supprimer cet utilisateur ? Cette action est définitive.'
                                );"
                            >

                                <?php token('delete'); ?>

                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $v['id'] ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn-danger"
                                >
                                    Supprimer
                                </button>

                            </form>

                        </div>

                    <?php else: ?>

                        <span class="protected-account">
                            Compte protégé
                        </span>

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

    </table>

</section>