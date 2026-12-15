<?php

$mot_de_passe = "azerty12";

$hash = '$2y$12$n5ngEExjw6zA/BcLhoUiqOmN2A70Vlp6ZenzYy3LJx5w/Bgj9YOg6';

if (password_verify($mot_de_passe, $hash)) {
    echo "Le mot de passe est correct : " . $mot_de_passe;
} else {
    echo "Le mot de passe est incorrect.";
}