document.addEventListener('DOMContentLoaded', function() {
    const passwordField = document.getElementById('password');
    const strengthBar = document.getElementById('password-strength-bar');
    const strengthText = document.getElementById('strength-text');
    const initialHint = document.getElementById('initial-hint');
    const progressBarContainer = document.querySelector('#password-strength-container .progress');

    if (passwordField) {
        passwordField.addEventListener('keyup', updatePasswordStrength);
    }

    /**
     * Calcule la complexité du mot de passe en temps réel.
     */
    function calculateStrength(password) {
        let score = 0;
        const requirements = {
            length: password.length >= 8,
            lower: /[a-z]/.test(password),
            upper: /[A-Z]/.test(password),
            number: /[0-9]/.test(password),
            symbol: /[!@#$%^&*()]/.test(password)
        };

        // Ajout des points basés sur les critères
        if (requirements.length) score += 20;
        if (requirements.lower) score += 15;
        if (requirements.upper) score += 20;
        if (requirements.number) score += 20;
        if (requirements.symbol) score += 25;
        
        // Bonus pour la longueur totale
        if (password.length >= 12) score += 10;
        
        // On s'assure que le score ne dépasse pas 100
        return Math.min(score, 100);
    }

    /**
     * Met à jour la jauge et le texte en fonction du score.
     */
    function updatePasswordStrength() {
        const password = passwordField.value;
        const strengthScore = calculateStrength(password);
        let strengthLabel = '';
        let barColorClass = '';

        if (password.length === 0) {
            // Si le champ est vide, on masque la jauge et affiche l'indice initial
            initialHint.classList.remove('d-none');
            progressBarContainer.classList.add('d-none');
            strengthText.textContent = '';
            strengthBar.style.width = '0%';
            return;
        } 

        // Si on commence à taper, on masque l'indice initial et affiche la jauge
        initialHint.classList.add('d-none');
        progressBarContainer.classList.remove('d-none');

        // Détermination du niveau de complexité
        if (strengthScore < 40) {
            strengthLabel = 'Faible';
            barColorClass = 'bg-danger'; // Rouge
        } else if (strengthScore < 75) {
            strengthLabel = 'Moyen';
            barColorClass = 'bg-warning'; // Jaune/Orange Safran
        } else {
            strengthLabel = 'Fort';
            barColorClass = 'bg-success'; // Vert Olive Fumé (Action Primaire)
        }

        // Mise à jour de la jauge
        strengthBar.style.width = strengthScore + '%';
        strengthBar.setAttribute('aria-valuenow', strengthScore);

        // Mise à jour de la couleur (retire l'ancienne et ajoute la nouvelle)
        strengthBar.className = 'progress-bar ' + barColorClass;
        
        // Mise à jour du texte
        strengthText.textContent = 'Complexité : ' + strengthLabel;
        strengthText.style.color = (barColorClass === 'bg-success' || barColorClass === 'bg-danger') ? '' : 'var(--color-dark)';
    }
});