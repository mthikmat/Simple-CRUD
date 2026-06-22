<?php
/**
 * index.php – Student Database Management System
 * Single‑file PHP + JavaScript + CSS CRUD app with SQLite
 */

header('Content-Type: text/html; charset=utf-8');

// ---------- Database Setup ----------
$pdo = new PDO('sqlite:' . __DIR__ . '/school.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("
    CREATE TABLE IF NOT EXISTS students (
        ID INTEGER PRIMARY KEY AUTOINCREMENT,
        studentname TEXT NOT NULL,
        address TEXT NOT NULL,
        email TEXT NOT NULL
    )
");

// ---------- API Handling ----------
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $response = ['success' => false, 'message' => 'Unknown action'];

    switch ($action) {
        case 'read':
            $stmt = $pdo->query('SELECT * FROM students ORDER BY ID DESC');
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response = ['success' => true, 'data' => $students];
            break;

        case 'create':
            $data = json_decode(file_get_contents('php://input'), true);
            if ($data && !empty($data['studentname']) && !empty($data['address']) && !empty($data['email'])) {
                $stmt = $pdo->prepare('INSERT INTO students (studentname, address, email) VALUES (:name, :address, :email)');
                $stmt->execute([
                    ':name' => $data['studentname'],
                    ':address' => $data['address'],
                    ':email' => $data['email'],
                ]);
                $response = ['success' => true, 'message' => 'Student added successfully'];
            } else {
                $response = ['success' => false, 'message' => 'All fields are required'];
            }
            break;

        case 'update':
            $data = json_decode(file_get_contents('php://input'), true);
            if ($data && isset($data['id']) && !empty($data['studentname']) && !empty($data['address']) && !empty($data['email'])) {
                $stmt = $pdo->prepare('UPDATE students SET studentname = :name, address = :address, email = :email WHERE ID = :id');
                $stmt->execute([
                    ':id' => $data['id'],
                    ':name' => $data['studentname'],
                    ':address' => $data['address'],
                    ':email' => $data['email'],
                ]);
                $response = ['success' => true, 'message' => 'Student updated successfully'];
            } else {
                $response = ['success' => false, 'message' => 'Invalid data'];
            }
            break;

        case 'delete':
            $data = json_decode(file_get_contents('php://input'), true);
            if ($data && isset($data['id'])) {
                $stmt = $pdo->prepare('DELETE FROM students WHERE ID = :id');
                $stmt->execute([':id' => $data['id']]);
                $response = ['success' => true, 'message' => 'Student deleted successfully'];
            } else {
                $response = ['success' => false, 'message' => 'Invalid ID'];
            }
            break;
    }

    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Student Database Management System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Glassmorphism & Neumorphism */
        body {
            background: #0A0A0A;
            min-height: 100vh;
            color: #F8FAFC;
        }

        .card {
            background: rgba(27, 67, 50, 0.15);
            /* Grid color with transparency */
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 15px;
            box-shadow: 8px 8px 15px rgba(0, 0, 0, 0.2), -8px -8px 15px rgba(255, 255, 255, 0.7);
        }

        .btn-glass {
            background: rgba(27, 67, 50, 0.2);
            border: none;
            color: #F8FAFC;
            transition: all .3s;
        }

        .btn-glass:hover {
            background: rgba(27, 67, 50, 0.3);
        }

        .toast-container {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 1055;
        }
    </style>
</head>

<body>
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 text-white">Student Database</h1>
            <button id="addBtn" class="btn btn-primary btn-glass"><i class="bi bi-plus-lg"></i> Add Student</button>
        </div>

        <div id="studentTable" class="table-responsive">
            <!-- Table will be injected here -->
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="studentModal" tabindex="-1" aria-labelledby="studentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content card">
                <div class="modal-header">
                    <h5 class="modal-title" id="studentModalLabel">Add Student</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="studentForm">
                        <input type="hidden" id="studentId">
                        <div class="mb-3">
                            <label for="studentName" class="form-label">Student Name</label>
                            <input type="text" class="form-control" id="studentName" required>
                        </div>
                        <div class="mb-3">
                            <label for="studentAddress" class="form-label">Address</label>
                            <input type="text" class="form-control" id="studentAddress" required>
                        </div>
                        <div class="mb-3">
                            <label for="studentEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="studentEmail" required>
                        </div>
                        <button type="submit" class="btn btn-success btn-glass w-100"><i class="bi bi-save"></i>
                            Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container"></div>

    <script>
        const api = (action, data = null) => {
            const url = new URL(window.location.href);
            url.searchParams.set('action', action);
            const options = {
                headers: { 'Content-Type': 'application/json' }
            };
            if (data) {
                options.method = 'POST';
                options.body = JSON.stringify(data);
            }
            return fetch(url, options).then(r => r.json());
        };

        const renderTable = (students) => {
            const container = document.getElementById('studentTable');
            if (!students.length) {
                container.innerHTML = '<div class="text-center text-white py-5"><h4>No students found. Add a new student to get started.</h4></div>';
                return;
            }
            let html = `<table class="table table-hover table-dark table-striped table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th>Name</th>
                <th>Address</th>
                <th>Email</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>`;
            students.forEach(s => {
                html += `<tr>
            <td>${s.studentname}</td>
            <td>${s.address}</td>
            <td>${s.email}</td>
            <td class="text-center">
                <button class="btn btn-sm btn-warning btn-glass me-1 editBtn" data-id="${s.ID}" data-name="${s.studentname}" data-address="${s.address}" data-email="${s.email}">
                    <i class="bi bi-pencil-square"></i>
                </button>
                <button class="btn btn-sm btn-danger btn-glass deleteBtn" data-id="${s.ID}">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        </tr>`;
            });
            html += `</tbody></table>`;
            container.innerHTML = html;
        };

        const showToast = (msg, type = 'success') => {
            const toastId = 'toast' + Date.now();
            const toastHTML = `
<div id="${toastId}" class="toast align-items-center text-bg-${type} border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true">
  <div class="d-flex">
    <div class="toast-body">${msg}</div>
    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
  </div>
</div>`;
            document.querySelector('.toast-container').insertAdjacentHTML('beforeend', toastHTML);
            const toastEl = document.getElementById(toastId);
            const bsToast = new bootstrap.Toast(toastEl, { delay: 3000 });
            bsToast.show();
        };

        const loadStudents = () => {
            api('read').then(res => {
                if (res.success) renderTable(res.data);
                else showToast(res.message, 'danger');
            });
        };

        document.addEventListener('DOMContentLoaded', () => {
            loadStudents();

            const modal = new bootstrap.Modal(document.getElementById('studentModal'));
            const form = document.getElementById('studentForm');
            const modalTitle = document.getElementById('studentModalLabel');

            document.getElementById('addBtn').addEventListener('click', () => {
                modalTitle.textContent = 'Add Student';
                form.reset();
                document.getElementById('studentId').value = '';
                modal.show();
            });

            document.getElementById('studentTable').addEventListener('click', e => {
                if (e.target.closest('.editBtn')) {
                    const btn = e.target.closest('.editBtn');
                    const id = btn.dataset.id;
                    const name = btn.dataset.name;
                    const address = btn.dataset.address;
                    const email = btn.dataset.email;
                    modalTitle.textContent = 'Edit Student';
                    document.getElementById('studentId').value = id;
                    document.getElementById('studentName').value = name;
                    document.getElementById('studentAddress').value = address;
                    document.getElementById('studentEmail').value = email;
                    modal.show();
                } else if (e.target.closest('.deleteBtn')) {
                    const btn = e.target.closest('.deleteBtn');
                    const id = btn.dataset.id;
                    if (confirm('Are you sure you want to delete this student?')) {
                        api('delete', { id }).then(res => {
                            if (res.success) {
                                showToast(res.message, 'success');
                                loadStudents();
                            } else showToast(res.message, 'danger');
                        });
                    }
                }
            });

            form.addEventListener('submit', e => {
                e.preventDefault();
                const id = document.getElementById('studentId').value;
                const data = {
                    studentname: document.getElementById('studentName').value.trim(),
                    address: document.getElementById('studentAddress').value.trim(),
                    email: document.getElementById('studentEmail').value.trim()
                };
                const action = id ? 'update' : 'create';
                if (id) data.id = id;
                api(action, data).then(res => {
                    if (res.success) {
                        showToast(res.message, 'success');
                        modal.hide();
                        loadStudents();
                    } else showToast(res.message, 'danger');
                });
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>