function afficherMotDePasse() {
    const champ = document.getElementById('pw');
    if (champ) champ.type = champ.type === 'password' ? 'text' : 'password';
}
