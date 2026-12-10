
// =================================
// NADI SARAWAK - FORM VALIDATION
// =================================

const registerForm = document.getElementById("registerForm");

if (registerForm) {

    registerForm.addEventListener("submit", function(event) {

        const password = document.getElementById("password").value;
        const confirmPassword = document.getElementById("confirm_password").value;

        const strongPassword =
            /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{10,64}$/;

        // Check password strength
        if (!strongPassword.test(password)) {

            event.preventDefault();

            alert(
                "Password must contain at least 10 characters, uppercase, lowercase, number and special character."
            );

            return;
        }

        // Check password confirmation
        if (password !== confirmPassword) {

            event.preventDefault();

            alert("Passwords do not match!");

            return;
        }

    });

}
