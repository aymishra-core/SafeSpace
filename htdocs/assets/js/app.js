(function () {
    const roleTitles = {
        student: ["Student Login", "fa-graduation-cap"],
        counsellor: ["Counsellor Login", "fa-user-tie"],
        admin: ["Admin Login", "fa-user-shield"]
    };

    document.querySelectorAll(".role-btn").forEach(function (button) {
        button.addEventListener("click", function () {
            const role = button.getAttribute("data-role");
            const hidden = document.getElementById("selected_role");
            const title = document.getElementById("login-title");
            const icon = document.getElementById("main-icon");
            if (hidden) hidden.value = role;
            document.querySelectorAll(".role-btn").forEach(function (item) {
                item.classList.toggle("active", item === button);
            });
            if (title && roleTitles[role]) title.textContent = roleTitles[role][0];
            if (icon && roleTitles[role]) icon.innerHTML = '<i class="fa-solid ' + roleTitles[role][1] + '"></i>';
        });
    });

    document.querySelectorAll(".toggle-password").forEach(function (button) {
        button.addEventListener("click", function () {
            const input = document.getElementById(button.getAttribute("data-target"));
            if (!input) return;
            const show = input.type === "password";
            input.type = show ? "text" : "password";
            button.setAttribute("aria-label", show ? "Hide password" : "Show password");
            const icon = button.querySelector("i");
            if (icon) {
                icon.classList.toggle("fa-eye", !show);
                icon.classList.toggle("fa-eye-slash", show);
            }
        });
    });

    const userButton = document.getElementById("userMenuButton");
    const userMenu = document.getElementById("userMenu");
    if (userButton && userMenu) {
        userButton.addEventListener("click", function () {
            const open = userMenu.classList.toggle("is-open");
            userButton.setAttribute("aria-expanded", open ? "true" : "false");
        });
        document.addEventListener("click", function (event) {
            if (!userButton.contains(event.target) && !userMenu.contains(event.target)) {
                userMenu.classList.remove("is-open");
                userButton.setAttribute("aria-expanded", "false");
            }
        });
    }

    const roleSelect = document.getElementById("roleSelect");
    const studentFields = document.getElementById("studentFields");
    function toggleStudentFields() {
        if (!roleSelect || !studentFields) return;
        const show = roleSelect.value === "student";
        studentFields.classList.toggle("is-hidden", !show);
        studentFields.querySelectorAll("select").forEach(function (select) {
            if (show) select.setAttribute("required", "required");
            else select.removeAttribute("required");
        });
    }
    if (roleSelect) {
        roleSelect.addEventListener("change", toggleStudentFields);
        toggleStudentFields();
    }

    const agree = document.getElementById("agreeCheckbox");
    const agreeBtn = document.getElementById("agreeBtn");
    if (agree && agreeBtn) {
        agree.addEventListener("change", function () {
            agreeBtn.disabled = !agree.checked;
        });
    }

    const startCountdown = document.getElementById("startCountdown");
    const startBtn = document.getElementById("startBtn");
    const countSeconds = document.getElementById("countSeconds");
    if (startCountdown && startBtn && countSeconds) {
        let remaining = parseInt(startCountdown.getAttribute("data-seconds") || "0", 10);
        const tick = function () {
            if (remaining <= 0) {
                startCountdown.hidden = true;
                startBtn.disabled = false;
                return;
            }
            countSeconds.textContent = String(remaining);
            remaining -= 1;
            window.setTimeout(tick, 1000);
        };
        tick();
    }

    const questionForm = document.getElementById("questionForm");
    const nextBtn = document.getElementById("nextBtn");
    if (questionForm && nextBtn) {
        const sync = function () {
            nextBtn.disabled = !questionForm.querySelector('input[name="answer"]:checked');
        };
        questionForm.addEventListener("change", sync);
        sync();
    }

    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.getAttribute("data-confirm"))) event.preventDefault();
        });
    });

    function escapeHtml(value) {
        return String(value ?? "").replace(/[&<>"']/g, function (char) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[char];
        });
    }

    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.hidden = false;
        modal.classList.add("is-open");
    }
    function closeModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove("is-open");
        modal.hidden = true;
    }
    document.querySelectorAll("[data-close-modal]").forEach(function (button) {
        button.addEventListener("click", function () {
            closeModal(button.getAttribute("data-close-modal"));
        });
    });
    document.querySelectorAll(".modal").forEach(function (modal) {
        modal.addEventListener("click", function (event) {
            if (event.target === modal) closeModal(modal.id);
        });
    });

    document.querySelectorAll("[data-edit]").forEach(function (button) {
        button.addEventListener("click", function () {
            const data = JSON.parse(button.getAttribute("data-edit"));
            ["id", "full_name", "email", "reg_number", "course", "department", "batch"].forEach(function (key) {
                const field = document.getElementById("edit_" + key);
                if (field) field.value = data[key] ?? "";
            });
            openModal("editModal");
        });
    });

    document.querySelectorAll("[data-view-student]").forEach(function (button) {
        button.addEventListener("click", function () {
            const box = document.getElementById("studentDetailsContent");
            box.innerHTML = "<p>Loading student details…</p>";
            openModal("studentDetailsModal");
            fetch("admin_dashboard.php?get_student_details=1&id=" + encodeURIComponent(button.getAttribute("data-view-student")))
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (data.error) {
                        box.innerHTML = "<p>" + escapeHtml(data.error) + "</p>";
                        return;
                    }
                    const rows = [
                        ["Full name", data.full_name],
                        ["Email", data.email],
                        ["Registration ID", data.reg_number],
                        ["Course", data.course],
                        ["Department", data.department],
                        ["Batch", data.batch],
                        ["Division", data.division],
                        ["Academic year", data.academic_year],
                        ["Survey status", String(data.completed) === "1" ? "Completed" : "Pending"],
                        ["Submitted on", data.submitted_at || "Not submitted"]
                    ];
                    let html = '<dl class="detail-grid">';
                    rows.forEach(function (row) {
                        html += "<div><dt>" + escapeHtml(row[0]) + "</dt><dd>" + escapeHtml(row[1] || "N/A") + "</dd></div>";
                    });
                    html += "</dl>";
                    if (data.responses_decoded && typeof data.responses_decoded === "object") {
                        html += "<h4>Survey responses</h4>";
                        Object.keys(data.responses_decoded).forEach(function (key) {
                            const answer = data.responses_decoded[key];
                            html += "<p><strong>" + escapeHtml(key) + "</strong><br>" + escapeHtml(Array.isArray(answer) ? answer.join(", ") : answer) + "</p>";
                        });
                    } else if (String(data.completed) === "1") {
                        html += "<p>Survey completed. Open the psychological report for scores.</p>";
                    } else {
                        html += "<p>Survey not yet submitted by the student.</p>";
                    }
                    box.innerHTML = html;
                })
                .catch(function () {
                    box.innerHTML = "<p>Error loading student details. Please try again.</p>";
                });
        });
    });

    document.querySelectorAll(".js-print").forEach(function (button) {
        button.addEventListener("click", function () {
            window.print();
        });
    });
})();
