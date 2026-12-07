(function () {
    "use strict";

    var form = document.getElementById("contact-form");
    if (!form) {
        return;
    }

    var fields = {
        name: {
            input: document.getElementById("contact-name"),
            error: document.getElementById("error-name"),
        },
        email: {
            input: document.getElementById("contact-email"),
            error: document.getElementById("error-email"),
        },
        subject: {
            input: null,
            error: document.getElementById("error-subject"),
            button: null,
        },
        message: {
            input: document.getElementById("contact-message"),
            error: document.getElementById("error-message"),
        },
    };
    // El dropdown Alpine guarda el valor en input[name=subject]; el botón es el foco visual.
    fields.subject.input = form.querySelector('input[name="subject"]');
    fields.subject.button = form.querySelector("[data-subject-button]");
    var success = document.getElementById("contact-success");
    var serverSuccess = document.querySelector("[data-contact-server-success]");
    var submitBtn = document.getElementById("contact-submit");
    var submitLabel = document.getElementById("contact-submit-label");
    var count = document.getElementById("contact-message-count");
    var namePattern = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' ]{2,80}$/;
    var emailPattern =
        /^[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;

    function updateCount() {
        if (count && fields.message.input) {
            count.textContent = fields.message.input.value.length + " / 1000";
        }
    }
    updateCount();

    function visualTarget(key) {
        // El asunto es un dropdown: el borde visible está en el botón, no en el hidden.
        if (key === "subject") {
            return fields.subject.button || fields.subject.input;
        }
        return fields[key].input || fields[key].button;
    }

    function setError(key, message) {
        var field = fields[key];
        if (!field || !field.error) {
            return;
        }
        field.error.textContent = message;
        field.error.hidden = false;
        var target = visualTarget(key);
        if (target && target.setAttribute) {
            target.setAttribute("aria-invalid", "true");
        }
        if (target && target.classList) {
            target.classList.add("border-red-400");
            target.classList.add("focus:border-red-400");
        }
    }

    function clearError(key) {
        var field = fields[key];
        if (!field || !field.error) {
            return;
        }
        field.error.textContent = "";
        field.error.hidden = true;
        var target = visualTarget(key);
        if (target && target.removeAttribute) {
            target.removeAttribute("aria-invalid");
        }
        if (target && target.classList) {
            target.classList.remove("border-red-400", "focus:border-red-400");
        }
    }

    function validate(showAll) {
        var firstInvalid = null;
        // Nombre: solo letras/espacios, sin números ni símbolos.
        var rawName = fields.name.input.value;
        var name = rawName.trim();
        if (/\d/.test(rawName)) {
            setError("name", "El nombre no debe contener números.");
            firstInvalid = firstInvalid || fields.name.input;
        } else if (name.length < 2) {
            setError("name", "Ingresa tu nombre (mínimo 2 letras).");
            firstInvalid = firstInvalid || fields.name.input;
        } else if (name.length > 80) {
            setError("name", "El nombre no debe superar 80 caracteres.");
            firstInvalid = firstInvalid || fields.name.input;
        } else if (!namePattern.test(name)) {
            setError(
                "name",
                "Usa solo letras y espacios, sin números ni símbolos.",
            );
            firstInvalid = firstInvalid || fields.name.input;
        } else {
            clearError("name");
        }

        var email = fields.email.input.value.trim();
        if (!email) {
            setError("email", "El correo es obligatorio.");
            firstInvalid = firstInvalid || fields.email.input;
        } else if (email.length > 120) {
            setError("email", "El correo no debe superar 120 caracteres.");
            firstInvalid = firstInvalid || fields.email.input;
        } else if (/\s/.test(email) || (email.match(/@/g) || []).length !== 1) {
            setError(
                "email",
                "Ingresa un correo válido, ej. tucorreo@email.com.",
            );
            firstInvalid = firstInvalid || fields.email.input;
        } else if (!emailPattern.test(email)) {
            setError(
                "email",
                "Ingresa un correo válido, ej. tucorreo@email.com.",
            );
            firstInvalid = firstInvalid || fields.email.input;
        } else {
            clearError("email");
        }

        // Asunto ahora es dropdown Alpine (hidden input[name=subject]).
        var subjectInput = form.querySelector('input[name="subject"]');
        if (!subjectInput || !subjectInput.value) {
            setError("subject", "Selecciona el motivo de tu consulta.");
            firstInvalid = firstInvalid || fields.subject.input || subjectInput;
        } else {
            clearError("subject");
        }

        var message = fields.message.input.value.trim();
        if (message.length < 10) {
            setError(
                "message",
                "Cuéntanos un poco más (mínimo 10 caracteres).",
            );
            firstInvalid = firstInvalid || fields.message.input;
        } else if (message.length > 1000) {
            setError("message", "El mensaje no debe superar 1000 caracteres.");
            firstInvalid = firstInvalid || fields.message.input;
        } else {
            clearError("message");
        }

        if (showAll && firstInvalid) {
            firstInvalid.focus();
        }
        return !firstInvalid;
    }

    // Validación profesional en vivo: muestra el mensaje debajo del campo
    // en cuanto el dato deja de ser válido (también al salir del campo).
    function validateField(key) {
        if (key === "name") {
            var raw = fields.name.input.value;
            var value = raw.trim();
            if (raw !== "" && /\d/.test(raw)) {
                setError(
                    "name",
                    "El nombre solo admite letras y espacios, sin números.",
                );
                return false;
            }
            if (value !== "" && value.length < 2) {
                setError("name", "Ingresa tu nombre (mínimo 2 letras).");
                return false;
            }
            if (value.length > 80) {
                setError("name", "El nombre no debe superar 80 caracteres.");
                return false;
            }
            if (value !== "" && !namePattern.test(value)) {
                setError(
                    "name",
                    "El nombre solo admite letras y espacios, sin números ni símbolos.",
                );
                return false;
            }
            clearError("name");
            return true;
        }
        if (key === "email") {
            var mail = fields.email.input.value.trim();
            if (mail === "") {
                clearError("email");
                return true;
            }
            if (mail.length > 120) {
                setError("email", "El correo no debe superar 120 caracteres.");
                return false;
            }
            if (/\s/.test(mail) || (mail.match(/@/g) || []).length !== 1) {
                setError(
                    "email",
                    "Ingresa un correo válido, ej. tucorreo@email.com.",
                );
                return false;
            }
            if (!emailPattern.test(mail)) {
                setError(
                    "email",
                    "Ingresa un correo válido, ej. tucorreo@email.com.",
                );
                return false;
            }
            clearError("email");
            return true;
        }
        if (key === "message") {
            var msg = fields.message.input.value.trim();
            if (msg !== "" && msg.length < 10) {
                setError(
                    "message",
                    "Cuéntanos un poco más (mínimo 10 caracteres).",
                );
                return false;
            }
            if (msg.length > 1000) {
                setError(
                    "message",
                    "El mensaje no debe superar 1000 caracteres.",
                );
                return false;
            }
            if (msg !== "") {
                clearError("message");
            }
            return true;
        }
        return true;
    }

    fields.name.input.addEventListener("input", function () {
        validateField("name");
    });
    fields.name.input.addEventListener("blur", function () {
        if (fields.name.input.value.trim() !== "") {
            validateField("name");
        }
    });
    fields.email.input.addEventListener("input", function () {
        validateField("email");
    });
    fields.email.input.addEventListener("blur", function () {
        if (fields.email.input.value.trim() !== "") {
            validateField("email");
        }
    });
    fields.message.input.addEventListener("blur", function () {
        if (fields.message.input.value.trim() !== "") {
            validateField("message");
        }
    });
    // El dropdown Alpine cambia el hidden sin eventos: limpiamos al elegir opción.
    form.addEventListener("click", function (event) {
        if (event.target.closest("[data-subject-option]")) {
            clearError("subject");
        }
    });
    fields.message.input.addEventListener("input", updateCount);

    // Efecto fill botones Contacto (idéntico a Ver catálogo en Inicio: entra
    // desde abajo y sale hacia arriba, con recolocación sin parpadeo).
    function attachFillEffect(btnId, fillId) {
        var btn = document.getElementById(btnId);
        var fill = document.getElementById(fillId);
        if (!btn || !fill) {
            return;
        }
        btn.addEventListener("mouseenter", function () {
            fill.style.transition = "transform 0.3s ease-out";
            fill.style.transform = "translateY(0)";
        });

        btn.addEventListener("mouseleave", function () {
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

    var submitFill = document.getElementById("contact-submit-fill");
    if (submitBtn && submitFill) {
        attachFillEffect("contact-submit", "contact-submit-fill");
    }
    attachFillEffect("contact-whatsapp-btn", "contact-whatsapp-fill");

    form.addEventListener("submit", function (event) {
        if (success) {
            success.hidden = true;
        }
        if (!validate(true)) {
            event.preventDefault();
            return;
        }
        var honeypot = document.getElementById("contact-company");
        if (honeypot && honeypot.value) {
            event.preventDefault();
            if (serverSuccess) {
                serverSuccess.hidden = false;
            }
            form.reset();
            updateCount();
            return;
        }
        // Envío real al servidor (POST /contacto con CSRF). Solo UI de espera.
        submitBtn.disabled = true;
        submitLabel.textContent = "Enviando...";
    });

    // FAQ accesible: click + teclado, una abierta a la vez
    document
        .querySelectorAll("#contact-faq .faq-toggle")
        .forEach(function (toggle) {
            var panel = toggle.nextElementSibling;
            var icon = toggle.querySelector(".faq-icon");
            function setOpen(open) {
                toggle.setAttribute("aria-expanded", open ? "true" : "false");
                panel.style.gridTemplateRows = open ? "1fr" : "0fr";
                if (icon) {
                    icon.style.transform = open ? "rotate(45deg)" : "";
                }
            }
            setOpen(false);
            toggle.addEventListener("click", function () {
                var willOpen = toggle.getAttribute("aria-expanded") !== "true";
                document
                    .querySelectorAll("#contact-faq .faq-toggle")
                    .forEach(function (other) {
                        if (other !== toggle) {
                            other.setAttribute("aria-expanded", "false");
                            var otherPanel = other.nextElementSibling;
                            if (otherPanel) {
                                otherPanel.style.gridTemplateRows = "0fr";
                            }
                            var otherIcon = other.querySelector(".faq-icon");
                            if (otherIcon) {
                                otherIcon.style.transform = "";
                            }
                        }
                    });
                setOpen(willOpen);
            });
            toggle.addEventListener("keydown", function (e) {
                if (e.key === "Enter" || e.key === " ") {
                    e.preventDefault();
                    toggle.click();
                }
            });
        });
})();
