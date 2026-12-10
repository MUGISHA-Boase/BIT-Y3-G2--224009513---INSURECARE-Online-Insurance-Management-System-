
document.addEventListener('DOMContentLoaded', function () {

    const passwordInput = document.getElementById('password');
    const togglePassword = document.getElementById('togglePassword');
    const loginForm = document.getElementById('loginForm');
    const registrationLink = document.getElementById('clientRegistrationLink');
    const roleOptions = document.querySelectorAll('input[name="login_role"]');

    function updateRegistrationLink() {
        if (!registrationLink) {
            return;
        }

        const selectedRole = document.querySelector('input[name="login_role"]:checked');
        registrationLink.hidden = !selectedRole || selectedRole.value !== 'client';
    }

    roleOptions.forEach(function (roleOption) {
        roleOption.addEventListener('change', updateRegistrationLink);
    });
    updateRegistrationLink();

    // Show or hide password
    if (togglePassword && passwordInput) {

        togglePassword.addEventListener('click', function () {

            if (passwordInput.type === 'password') {

                passwordInput.type = 'text';
                togglePassword.textContent = 'Hide';

            } else {

                passwordInput.type = 'password';
                togglePassword.textContent = 'Show';

            }

        });

    }

    // Prevent accidental empty submission
    if (loginForm) {

        loginForm.addEventListener('submit', function (event) {

            const email = document.getElementById('email').value.trim();
            const password = passwordInput.value;

            if (!email || !password) {

                event.preventDefault();

                alert('Please enter your email and password.');

            }

        });

    }

});
