/**
 * ALNASRI Frontend Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
    const uniSelect = document.getElementById('university_id');
    const deptSelect = document.getElementById('department_id');

    if (uniSelect && deptSelect) {
        const preselectedDept = deptSelect.getAttribute('data-selected') || '';
        const deptEmptyHelp = document.getElementById('deptEmptyHelp');

        const loadDepartments = async (universityId, selectedDeptId = '') => {
            if (deptEmptyHelp) deptEmptyHelp.classList.add('d-none');
            deptSelect.innerHTML = '<option value="">Loading departments...</option>';
            deptSelect.disabled = true;

            if (!universityId) {
                deptSelect.innerHTML = '<option value="">-- Select University First --</option>';
                deptSelect.disabled = true;
                return;
            }

            try {
                const resp = await fetch(`api/departments.php?university_id=${encodeURIComponent(universityId)}`);
                const data = await resp.json();
                deptSelect.innerHTML = '<option value="">-- Select Department --</option>';
                if (data.ok && Array.isArray(data.departments)) {
                    if (data.departments.length === 0) {
                        deptSelect.innerHTML = '<option value="">No active departments available</option>';
                        deptSelect.disabled = true;
                        if (deptEmptyHelp) deptEmptyHelp.classList.remove('d-none');
                    } else {
                        data.departments.forEach(d => {
                            const opt = document.createElement('option');
                            opt.value = String(d.id);
                            opt.textContent = `${d.name} (${d.code})`;
                            if (selectedDeptId && String(d.id) === String(selectedDeptId)) {
                                opt.selected = true;
                            }
                            deptSelect.appendChild(opt);
                        });
                        deptSelect.disabled = false;
                    }
                }
            } catch (err) {
                deptSelect.innerHTML = '<option value="">Failed to load departments</option>';
                deptSelect.disabled = true;
            }
        };

        uniSelect.addEventListener('change', () => {
            loadDepartments(uniSelect.value, '');
        });

        if (uniSelect.value) {
            loadDepartments(uniSelect.value, preselectedDept);
        } else {
            deptSelect.disabled = true;
        }
    }
});

function handleGoogleCredentialResponse(response) {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    const csrfToken = csrfInput ? csrfInput.value : '';
    const alertBox = document.getElementById('google-auth-alert');

    fetch('api/auth.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({
            action: 'google_signin',
            credential: response.credential,
            csrf_token: csrfToken
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            if (data.action === 'complete_profile') {
                window.location.href = 'google_complete.php';
            } else {
                window.location.href = 'student_dashboard.php';
            }
        } else if (alertBox) {
            alertBox.className = 'alert alert-danger mt-3';
            alertBox.textContent = data.error || 'Google authentication failed.';
            alertBox.classList.remove('d-none');
        }
    })
    .catch(() => {
        if (alertBox) {
            alertBox.className = 'alert alert-danger mt-3';
            alertBox.textContent = 'Network error during Google authentication.';
            alertBox.classList.remove('d-none');
        }
    });
}
