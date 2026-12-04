<?php
if (est_post()) {
    verifier_csrf();
    deconnecter();
}
rediriger('connexion');
