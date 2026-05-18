// ============================================
// inscription.js — Gestion de la recherche AJAX
// ============================================

function rechercherEtudiant() {
    const champ = document.getElementById('champ-recherche');
    const zoneResultats = document.getElementById('resultats');
    const saisie = champ.value.trim();

    // Si le champ est vide, on nettoie la zone des résultats et on s'arrête
    if (saisie.length === 0) {
        zoneResultats.innerHTML = '';
        zoneResultats.style.display = 'none';
        return;
    }

    // Appel AJAX vers notre fichier POO recherche.php
    // fetch() transmet automatiquement les cookies de session sous XAMPP/Wamp
    fetch(`recherche.php?q=${encodeURIComponent(saisie)}`)
        .then(response => {
            // Si le serveur renvoie une erreur (ex: 401 Non autorisé ou 404)
            if (!response.ok) {
                throw new Error('Erreur serveur ou accès refusé');
            }
            return response.json(); // Convertit la réponse reçue en objet JavaScript
        })
        .then(etudiants => {
            // On vide les anciens résultats
            zoneResultats.innerHTML = '';

            if (etudiants.length === 0) {
                zoneResultats.innerHTML = '<div style="padding:10px; color:#64748b; font-size:0.9rem;">Aucun étudiant trouvé</div>';
                zoneResultats.style.display = 'block';
                return;
            }

            // On boucle sur les étudiants trouvés pour créer la liste de suggestions
            etudiants.forEach(etudiant => {
                const item = document.createElement('div');
                
                // Style de chaque ligne de résultat (Design SaaS)
                item.style.padding = '10px 15px';
                item.style.cursor = 'pointer';
                item.style.borderBottom = '1px solid #f1f5f9';
                item.style.fontSize = '0.9rem';
                item.innerHTML = `<strong>${etudiant.matricule}</strong> — ${etudiant.prenom} ${etudiant.nom} <span style="color:#64748b; font-size:0.8rem;">(${etudiant.filiere})</span>`;
                
                // Au clic, on appelle la fonction de sélection
                item.onclick = function() {
                    selectionnerEtudiant(etudiant.id);
                };

                // Effet de survol à la souris
                item.onmouseover = () => item.style.backgroundColor = '#f1f5f9';
                item.onmouseout = () => item.style.backgroundColor = '#ffffff';

                zoneResultats.appendChild(item);
            });

            // On affiche le conteneur de résultats
            zoneResultats.style.display = 'block';
        })
        .catch(erreur => {
            console.error('Erreur de recherche:', erreur);
            zoneResultats.innerHTML = '<div style="padding:10px; color:#ef4444; font-size:0.85rem;">⚠️ Session expirée ou erreur réseau.</div>';
            zoneResultats.style.display = 'block';
        });
}

// Gère la redirection dynamique selon la page où l'on se trouve
function selectionnerEtudiant(id) {
    const pageActuelle = window.location.pathname.split("/").pop();
    // Conserve "inscription.php?charger=ID" ou "reinscription.php?charger=ID"
    window.location.href = pageActuelle + "?charger=" + id;
}

// Ferme la liste de recherche si on clique n'importe où ailleurs sur l'écran
document.addEventListener('click', function(evenement) {
    const zoneResultats = document.getElementById('resultats');
    const champ = document.getElementById('champ-recherche');
    if (evenement.target !== champ && evenement.target !== zoneResultats) {
        zoneResultats.style.display = 'none';
    }
});