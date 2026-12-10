// Saisie de vente : le navigateur affiche les lignes et les totaux,
// mais c'est le serveur qui recalcule le montant et enregistre la vente.
(function () {
  var lignes = [];
  var choix = document.getElementById('variante');
  var quantite = document.getElementById('quantite');
  var corps = document.getElementById('lignes');
  var message = document.getElementById('message');
  var mode = document.getElementById('mode');
  var taux = Number(document.getElementById('taux').value);

  function euros(montant) {
    return montant.toFixed(2).replace('.', ',') + ' €';
  }

  function afficher(texte, type) {
    message.className = 'alert alert-' + type;
    message.textContent = texte;
    message.hidden = false;
  }

  // Remet à jour le stock affiché dans la liste, après une vente réussie.
  function stockRestant(option) {
    return parseInt(option.dataset.stock, 10);
  }

  function rafraichirChoix() {
    for (var i = 0; i < choix.options.length; i++) {
      var option = choix.options[i];
      option.textContent = option.dataset.label + ' (' + euros(parseFloat(option.dataset.prix)) +
        ', stock ' + stockRestant(option) + ')';
    }
  }

  function dessiner() {
    corps.textContent = '';
    var ht = 0;
    lignes.forEach(function (ligne, index) {
      var montant = ligne.quantite * ligne.prix;
      ht += montant;
      var tr = document.createElement('tr');
      [ligne.libelle, String(ligne.quantite), euros(montant)].forEach(function (texte, colonne) {
        var td = document.createElement('td');
        td.textContent = texte;
        if (colonne > 0) {
          td.className = 'text-end';
        }
        tr.appendChild(td);
      });
      var action = document.createElement('td');
      var bouton = document.createElement('button');
      bouton.type = 'button';
      bouton.className = 'btn btn-outline-danger btn-sm';
      bouton.textContent = 'Retirer';
      bouton.addEventListener('click', function () {
        lignes.splice(index, 1);
        dessiner();
      });
      action.appendChild(bouton);
      tr.appendChild(action);
      corps.appendChild(tr);
    });
    document.getElementById('total-ht').textContent = euros(ht);
    document.getElementById('total-ttc').textContent = euros(ht * (1 + taux / 100));
  }

  document.getElementById('ajouter').addEventListener('click', function () {
    var option = choix.options[choix.selectedIndex];
    var nombre = parseInt(quantite.value, 10);
    if (!option || !(nombre > 0)) {
      afficher('Quantité invalide : un nombre entier supérieur à 0 est attendu.', 'danger');
      return;
    }
    var id = option.value;
    var dejaPris = 0;
    lignes.forEach(function (ligne) {
      if (ligne.id === id) {
        dejaPris += ligne.quantite;
      }
    });
    if (dejaPris + nombre > stockRestant(option)) {
      afficher('Stock insuffisant : il reste ' + (stockRestant(option) - dejaPris) + ' unité(s).', 'danger');
      return;
    }
    var ligne = lignes.find(function (l) { return l.id === id; });
    if (ligne) {
      ligne.quantite += nombre;
    } else {
      lignes.push({ id: id, libelle: option.dataset.label, prix: parseFloat(option.dataset.prix), quantite: nombre });
    }
    message.hidden = true;
    dessiner();
  });

  document.getElementById('valider').addEventListener('click', function () {
    if (lignes.length === 0) {
      afficher('La vente est vide : ajoutez au moins un article.', 'danger');
      return;
    }
    var bouton = this;
    bouton.disabled = true;
    fetch('api/sales_create.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        mode_paiement: mode.value,
        taux_taxe: taux,
        lignes: lignes.map(function (l) { return { variante_id: parseInt(l.id, 10), quantite: l.quantite }; })
      })
    }).then(function (reponse) {
      return reponse.json().catch(function () { return {}; }).then(function (donnees) {
        return { statut: reponse.status, donnees: donnees };
      });
    }).then(function (resultat) {
      if (resultat.statut === 201) {
        afficher('Vente n° ' + resultat.donnees.vente_id + ' enregistrée : ' +
          euros(resultat.donnees.total_ttc) + ' TTC.', 'success');
        lignes.forEach(function (ligne) {
          for (var i = 0; i < choix.options.length; i++) {
            if (choix.options[i].value === ligne.id) {
              choix.options[i].dataset.stock = stockRestant(choix.options[i]) - ligne.quantite;
            }
          }
        });
        lignes = [];
        rafraichirChoix();
        dessiner();
      } else if (resultat.statut === 401) {
        afficher('Votre session a expiré : reconnectez-vous.', 'danger');
      } else {
        afficher(resultat.donnees.erreur || 'La vente n\'a pas pu être enregistrée. Réessayez.', 'danger');
      }
    }).catch(function () {
      afficher('Connexion au serveur impossible. La vente n\'a pas été enregistrée.', 'danger');
    }).then(function () {
      bouton.disabled = false;
    });
  });

  dessiner();
})();
