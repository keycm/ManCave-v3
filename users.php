<?php
session_start();
include 'config.php';

// --- SECURITY CHECK ---
// Ensure only Admins can access this page
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// --- FETCH USERS ---
$users = [];
$sql = "SELECT id, username, email, role FROM users ORDER BY id ASC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | ManCave Admin</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;600;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <link rel="stylesheet" href="admin_new_style.css">
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <span class="logo-main">ManCave</span>
                <span class="logo-sub">ADMIN</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="admin.php"><i class="fas fa-th-large"></i> Dashboard</a></li>
                <li><a href="reservations.php"><i class="fas fa-clipboard-list"></i> Requests</a></li>
                <li><a href="content.php"><i class="fas fa-images"></i> Collection</a></li>
                <li class="active"><a href="users.php"><i class="fas fa-users"></i> Collectors</a></li>
                <li><a href="trash.php"><i class="fas fa-trash-alt"></i> Recycle Bin</a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="top-bar">
            <div class="page-title">
                <h1>User Management</h1>
                <p>Manage registered collectors and admin access.</p>
            </div>
            <div class="user-info">
                <span>Admin</span>
                <div class="avatar"><i class="fas fa-user"></i></div>
            </div>
        </header>

        <div class="cards-container">
            <div class="card full-width-table-card">
                
                <div class="table-controls">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="userSearch" placeholder="Search by username or email...">
                    </div>
                    <button class="btn-primary" id="addNewUserBtn" style="width: auto; margin-top: 0;">
                        <i class="fas fa-user-plus"></i> Add New User
                    </button>
                </div>
                
                <div class="table-responsive">
                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <?php if (empty($users)): ?>
                                <tr><td colspan="5" class="text-center">No users found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                <tr data-id="<?= $user['id'] ?>" 
                                    data-username="<?= htmlspecialchars($user['username']) ?>"
                                    data-email="<?= htmlspecialchars($user['email']) ?>"
                                    data-role="<?= htmlspecialchars($user['role']) ?>">
                                    
                                    <td>#<?= $user['id'] ?></td>
                                    
                                    <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                                    
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    
                                    <td>
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="status-badge status-sold">Admin</span>
                                        <?php else: ?>
                                            <span class="status-badge status-available">Collector</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <div class="actions">
                                            <button class="btn-icon edit" onclick="editUser(this)" title="Edit User">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button class="btn-icon delete" onclick="deleteUser(<?= $user['id'] ?>)" title="Delete User">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div class="modal-overlay" id="userModal">
        <div class="modal-container" style="max-width: 500px;">
            <div class="modal-header">
                <h3 id="modalTitle">Add New User</h3>
                <button type="button" class="modal-close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="userForm">
                    <input type="hidden" id="userId" name="id">
                    <input type="hidden" id="actionType" name="action" value="add">
                    
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="password" name="password" placeholder="Leave blank to keep current">
                        <small style="color: #888; display:block; margin-top:5px;">Min. 8 characters for new users</small>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select id="role" name="role">
                            <option value="user">Collector (User)</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-submit" style="width:100%; margin-top:10px;">Save User</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        // === MODAL LOGIC ===
        const modal = document.getElementById('userModal');
        const form = document.getElementById('userForm');

        function closeModal() { 
            modal.classList.remove('show'); 
        }

        // Add User Button
        document.getElementById('addNewUserBtn').addEventListener('click', () => {
            form.reset();
            document.getElementById('userId').value = '';
            document.getElementById('actionType').value = 'add';
            document.getElementById('modalTitle').textContent = 'Add New User';
            modal.classList.add('show');
        });

        // Edit User Button
        function editUser(btn) {
            const row = btn.closest('tr');
            document.getElementById('userId').value = row.dataset.id;
            document.getElementById('username').value = row.dataset.username;
            document.getElementById('email').value = row.dataset.email;
            document.getElementById('role').value = row.dataset.role;
            document.getElementById('actionType').value = 'update';
            document.getElementById('modalTitle').textContent = 'Edit User';
            modal.classList.add('show');
        }

        // Close on overlay click
        window.onclick = function(event) {
            if (event.target === modal) closeModal();
        }

        // === FORM SUBMISSION ===
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            const action = document.getElementById('actionType').value;
            
            try {
                // Ensure you have manage_user.php handling these requests
                const res = await fetch(`manage_user.php?action=${action}`, { 
                    method: 'POST', 
                    body: formData 
                });
                const data = await res.json();
                
                if(data.success) {
                    alert('User saved successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred processing your request.');
            }
        });

        // === DELETE USER ===
        async function deleteUser(id) {
            if(!confirm('Permanently delete this user? This cannot be undone.')) return;
            
            const formData = new FormData();
            formData.append('id', id);
            
            try {
                const res = await fetch('manage_user.php?action=delete', { 
                    method: 'POST', 
                    body: formData 
                });
                const data = await res.json();
                
                if(data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred.');
            }
        }
        
        // === SEARCH LOGIC ===
        document.getElementById('userSearch').addEventListener('keyup', function() {
            const val = this.value.toLowerCase();
            document.querySelectorAll('#usersTableBody tr').forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(val) ? '' : 'none';
            });
        });
    </script>
</body>
</html>