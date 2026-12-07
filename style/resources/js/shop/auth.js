(function () {
    "use strict";

    // Login: solo si existe el form (no frena registro ni modales).
    var form = document.getElementById("shop-login-form");
    var email = document.getElementById("shop-login-email");
    var emailError = document.getElementById("shop-login-email-error");
    var password = document.getElementById("shop-login-password");
    var passwordError = document.getElementById("shop-login-password-error");
    var submit = document.getElementById("shop-login-submit");
    var submitLabel = document.getElementById("shop-login-submit-label");
    var toggle = document.getElementById("shop-login-toggle");
    var emailPattern =
        /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;

    function setError(input, error, message) {
        if (error) {
            error.textContent = message;
            error.hidden = false;
        }
        if (input) {
            input.setAttribute("aria-invalid", "true");
            input.classList.add("border-red-400");
            input.classList.add("focus:border-red-400");
        }
    }

    function clearError(input, error) {
        if (error) {
            error.textContent = "";
            error.hidden = true;
        }
        if (input) {
            input.removeAttribute("aria-invalid");
            input.classList.remove("border-red-400", "focus:border-red-400");
        }
    }

    function validateEmail(live) {
        var value = email.value.trim();
        if (live && value === "") {
            clearError(email, emailError);
            return true;
        }
        if (!value) {
            setError(
                email,
                emailError,
                "El correo electrónico es obligatorio.",
            );
            return false;
        }
        if (value.length > 150) {
            setError(
                email,
                emailError,
                "El correo no debe superar 150 caracteres.",
            );
            return false;
        }
        if (/\s/.test(value) || (value.match(/@/g) || []).length !== 1) {
            setError(
                email,
                emailError,
                "Ingresa un correo válido, ej. tucorreo@email.com.",
            );
            return false;
        }
        if (!emailPattern.test(value)) {
            setError(
                email,
                emailError,
                "Ingresa un correo válido, ej. tucorreo@email.com.",
            );
            return false;
        }
        clearError(email, emailError);
        return true;
    }

    function validatePassword(live) {
        var value = password.value;
        if (live && value === "") {
            clearError(password, passwordError);
            return true;
        }
        if (!value) {
            setError(password, passwordError, "La contraseña es obligatoria.");
            return false;
        }
        if (value.length < 8) {
            setError(
                password,
                passwordError,
                "La contraseña debe tener al menos 8 caracteres.",
            );
            return false;
        }
        clearError(password, passwordError);
        return true;
    }

    if (email && emailError) {
        email.addEventListener("input", function () {
            validateEmail(true);
        });
        email.addEventListener("blur", function () {
            if (email.value.trim() !== "") {
                validateEmail(false);
            }
        });
    }
    if (password && passwordError) {
        password.addEventListener("input", function () {
            validatePassword(true);
        });
        password.addEventListener("blur", function () {
            if (password.value !== "") {
                validatePassword(false);
            }
        });
    }

    // Mostrar / ocultar contraseña dentro del campo (alterna eye / eye-off).
    var eyeSvg =
        '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOffSvg =
        '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417 0 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-3.903"/><path d="m2 2 20 20"/></svg>';
    if (toggle && password) {
        toggle.addEventListener("click", function () {
            var show = password.type === "password";
            password.type = show ? "text" : "password";
            toggle.setAttribute(
                "aria-label",
                show ? "Ocultar contraseña" : "Mostrar contraseña",
            );
            toggle.innerHTML = show ? eyeOffSvg : eyeSvg;
            password.focus();
        });
    }

    // Restablecer contraseña: mismos toggles de visibilidad.
    function bindResetToggle(toggleBtn, input) {
        if (!toggleBtn || !input) {
            return;
        }
        toggleBtn.addEventListener("click", function () {
            var show = input.type === "password";
            input.type = show ? "text" : "password";
            toggleBtn.setAttribute(
                "aria-label",
                show ? "Ocultar contraseña" : "Mostrar contraseña",
            );
            toggleBtn.innerHTML = show ? eyeOffSvg : eyeSvg;
            input.focus();
        });
    }
    bindResetToggle(
        document.getElementById("shop-reset-toggle"),
        document.getElementById("shop-reset-password"),
    );
    bindResetToggle(
        document.getElementById("shop-reset-confirm-toggle"),
        document.getElementById("shop-reset-password-confirm"),
    );

    // Efecto fill idéntico a Registrarse del navbar (negro → teal).
    var fill = document.getElementById("shop-login-submit-fill");
    if (submit && fill) {
        submit.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
        });
        submit.addEventListener("mouseleave", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(-100%)";
        });
        fill.addEventListener("transitionend", function (e) {
            if (e.propertyName !== "transform") {
                return;
            }
            if (fill.style.transform === "translateY(-100%)") {
                fill.style.transition = "none";
                fill.style.transform = "translateY(100%)";
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        fill.style.transition = "";
                    });
                });
            }
        });
    }

    if (form) {
        form.addEventListener("submit", function (event) {
            var okEmail = validateEmail(false);
            var okPassword = validatePassword(false);
            if (!okEmail || !okPassword) {
                event.preventDefault();
                (okEmail ? password : email).focus();
                return;
            }
            submit.disabled = true;
            submitLabel.textContent = "Ingresando...";
        });
    }

    // Registro de la tienda (misma convención: en vivo + errores debajo).
    var registerForm = document.getElementById("shop-register-form");
    if (registerForm) {
        initRegister(registerForm);
    }

    function initRegister(registerForm) {
        var first = document.getElementById("shop-register-first");
        var firstError = document.getElementById("shop-register-first-error");
        var last = document.getElementById("shop-register-last");
        var lastError = document.getElementById("shop-register-last-error");
        var regEmail = document.getElementById("shop-register-email");
        var regEmailError = document.getElementById(
            "shop-register-email-error",
        );
        var regPassword = document.getElementById("shop-register-password");
        var regPasswordError = document.getElementById(
            "shop-register-password-error",
        );
        var confirm = document.getElementById("shop-register-password-confirm");
        var confirmError = document.getElementById(
            "shop-register-confirm-error",
        );
        var terms = document.getElementById("shop-register-terms");
        var termsError = document.getElementById("shop-register-terms-error");
        var regSubmit = document.getElementById("shop-register-submit");
        var regSubmitLabel = document.getElementById(
            "shop-register-submit-label",
        );
        var regToggle = document.getElementById("shop-register-toggle");
        var confirmToggle = document.getElementById(
            "shop-register-confirm-toggle",
        );
        var namePattern = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' ]{2,100}$/;

        function checkName(input, error, label) {
            var value = input.value.trim();
            if (value === "") {
                setError(input, error, label + " es obligatorio.");
                return false;
            }
            if (value.length < 2) {
                setError(
                    input,
                    error,
                    label + " debe tener al menos 2 letras.",
                );
                return false;
            }
            if (!namePattern.test(value)) {
                setError(
                    input,
                    error,
                    label + " solo admite letras y espacios.",
                );
                return false;
            }
            clearError(input, error);
            return true;
        }

        function checkRegEmail(live) {
            var value = regEmail.value.trim();
            if (live && value === "") {
                clearError(regEmail, regEmailError);
                return true;
            }
            if (!value) {
                setError(
                    regEmail,
                    regEmailError,
                    "El correo electrónico es obligatorio.",
                );
                return false;
            }
            if (
                /\s/.test(value) ||
                (value.match(/@/g) || []).length !== 1 ||
                !emailPattern.test(value)
            ) {
                setError(
                    regEmail,
                    regEmailError,
                    "Ingresa un correo válido, ej. tucorreo@email.com.",
                );
                return false;
            }
            clearError(regEmail, regEmailError);
            return true;
        }

        function checkRegPassword(live) {
            var value = regPassword.value;
            if (live && value === "") {
                clearError(regPassword, regPasswordError);
                return true;
            }
            if (!value) {
                setError(
                    regPassword,
                    regPasswordError,
                    "La contraseña es obligatoria.",
                );
                return false;
            }
            if (value.length < 8) {
                setError(
                    regPassword,
                    regPasswordError,
                    "La contraseña debe tener al menos 8 caracteres.",
                );
                return false;
            }
            if (!/[A-Za-z]/.test(value) || !/[0-9]/.test(value)) {
                setError(
                    regPassword,
                    regPasswordError,
                    "Usa letras y números en tu contraseña.",
                );
                return false;
            }
            clearError(regPassword, regPasswordError);
            return checkConfirm(false);
        }

        function checkConfirm(live) {
            var value = confirm.value;
            if (live && value === "") {
                confirmError.textContent = "";
                confirmError.hidden = true;
                return true;
            }
            if (value !== regPassword.value) {
                confirmError.textContent = "Las contraseñas no coinciden.";
                confirmError.hidden = false;
                return false;
            }
            confirmError.textContent = "";
            confirmError.hidden = true;
            return true;
        }

        first.addEventListener("input", function () {
            if (first.value.trim() !== "") {
                checkName(first, firstError, "El nombre");
            } else {
                clearError(first, firstError);
            }
        });
        last.addEventListener("input", function () {
            if (last.value.trim() !== "") {
                checkName(last, lastError, "Los apellidos");
            } else {
                clearError(last, lastError);
            }
        });
        regEmail.addEventListener("input", function () {
            checkRegEmail(true);
        });
        regPassword.addEventListener("input", function () {
            checkRegPassword(true);
        });
        confirm.addEventListener("input", function () {
            checkConfirm(true);
        });
        terms.addEventListener("change", function () {
            termsError.hidden = terms.checked;
        });

        function attachPasswordToggle(btn, input, showLabel, hideLabel) {
            if (!btn || !input) {
                return;
            }
            btn.addEventListener("click", function () {
                var show = input.type === "password";
                input.type = show ? "text" : "password";
                btn.setAttribute("aria-label", show ? hideLabel : showLabel);
                btn.innerHTML = show ? eyeOffSvg : eyeSvg;
                input.focus();
            });
        }
        attachPasswordToggle(
            regToggle,
            regPassword,
            "Mostrar contraseña",
            "Ocultar contraseña",
        );
        attachPasswordToggle(
            confirmToggle,
            confirm,
            "Mostrar confirmación",
            "Ocultar confirmación",
        );

        var regFill = document.getElementById("shop-register-submit-fill");
        if (regSubmit && regFill) {
            regSubmit.addEventListener("mouseenter", function () {
                regFill.style.transition = "transform 0.3s ease-out";
                regFill.style.transform = "translateY(0)";
            });
            regSubmit.addEventListener("mouseleave", function () {
                regFill.style.transition = "transform 0.3s ease-out";
                regFill.style.transform = "translateY(-100%)";
            });
            regFill.addEventListener("transitionend", function (e) {
                if (e.propertyName !== "transform") {
                    return;
                }
                if (regFill.style.transform === "translateY(-100%)") {
                    regFill.style.transition = "none";
                    regFill.style.transform = "translateY(100%)";
                    requestAnimationFrame(function () {
                        requestAnimationFrame(function () {
                            regFill.style.transition = "";
                        });
                    });
                }
            });
        }

        // Modales legales: abrir/cerrar + scroll total habilita el botón.
        document
            .querySelectorAll("[data-legal-modal]")
            .forEach(function (opener) {
                opener.addEventListener("click", function () {
                    var modal = document.getElementById(
                        "legal-" +
                            opener.getAttribute("data-legal-modal") +
                            "-modal",
                    );
                    if (!modal) {
                        return;
                    }
                    openLegalModal(modal);
                });
            });

        function openLegalModal(modal) {
            var scroll = modal.querySelector("[data-legal-scroll]");
            var accept = modal.querySelector("[data-legal-accept]");
            var hint = modal.querySelector("[data-legal-hint]");
            modal.classList.remove("hidden");
            modal.classList.add("flex");
            document.body.style.overflow = "hidden";
            if (scroll) {
                scroll.scrollTop = 0;
            }
            function updateAccept() {
                var done =
                    scroll.scrollHeight -
                        scroll.scrollTop -
                        scroll.clientHeight <
                    24;
                accept.disabled = !done;
                if (hint) {
                    hint.textContent = done
                        ? "Gracias por leer. Ya puedes cerrar."
                        : "Lee hasta el final para cerrar.";
                }
            }
            if (scroll && accept) {
                updateAccept();
                scroll.onscroll = updateAccept;
            }
            if (accept) {
                accept.onclick = function () {
                    closeLegalModal(modal);
                };
            }
            modal
                .querySelectorAll("[data-legal-close]")
                .forEach(function (btn) {
                    btn.onclick = function () {
                        closeLegalModal(modal);
                    };
                });
            modal.onclick = function (event) {
                if (event.target === modal) {
                    closeLegalModal(modal);
                }
            };
        }

        function closeLegalModal(modal) {
            modal.classList.add("hidden");
            modal.classList.remove("flex");
            document.body.style.overflow = "";
        }
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                document
                    .querySelectorAll(
                        "#legal-terms-modal, #legal-privacy-modal",
                    )
                    .forEach(closeLegalModal);
            }
        });

        registerForm.addEventListener("submit", function (event) {
            var ok = checkName(first, firstError, "El nombre");
            ok = checkName(last, lastError, "Los apellidos") && ok;
            ok = checkRegEmail(false) && ok;
            ok = checkRegPassword(false) && ok;
            ok = checkConfirm(false) && ok;
            if (!terms.checked) {
                termsError.hidden = false;
                ok = false;
            }
            if (!ok) {
                event.preventDefault();
                return;
            }
            regSubmit.disabled = true;
            regSubmitLabel.textContent = "Creando cuenta...";
        });
    }
})();
