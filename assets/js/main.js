// assets/js/main.js

document.addEventListener('DOMContentLoaded', () => {
    // 1. Interactive Nominal Selection
    const nominalCards = document.querySelectorAll('.nominal-card');
    nominalCards.forEach(card => {
        card.addEventListener('click', () => {
            // Remove selected class from all cards in the same group
            nominalCards.forEach(c => c.classList.remove('selected'));
            // Add selected class to the clicked card
            card.classList.add('selected');
            // Check the radio button inside
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
        });
    });

    // 2. Interactive Payment Method Selection
    const paymentCards = document.querySelectorAll('.payment-card');
    paymentCards.forEach(card => {
        card.addEventListener('click', () => {
            // Remove selected class from all payment cards
            paymentCards.forEach(c => c.classList.remove('selected'));
            // Add selected class to the clicked card
            card.classList.add('selected');
            // Check the radio button inside
            const radio = card.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
        });
    });

    // 3. Client Side Form Validations (General)
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', (e) => {
            // Can add general loaders here
        });
    });
});
