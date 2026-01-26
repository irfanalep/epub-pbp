<?php
session_start();
require_once '../config/database.php';

// 1. KEAMANAN: Cek Login & Role Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$editMode = false;
$editData = null;
$currentUserId = (int) $_SESSION['user_id'];

// Penentuan Tema Dinamis
$themeCSS = (isset($_SESSION['theme_mode']) && $_SESSION['theme_mode'] === 'dark')
    ? '../assets/css/dark-mode.css'
    : '../assets/css/style.css';

// ==========================================
// A. LOGIKA CRUD (Sesuai kode asli Anda)
// ==========================================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id == $currentUserId) {
        $message = "<div class='alert error'>Anda tidak bisa menghapus akun sendiri!</div>";
    } else {
        if (mysqli_query($conn, "DELETE FROM users WHERE id = $id")) {
            $message = "<div class='alert success'>User berhasil dihapus.</div>";
        }
    }
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id = $id");
    if ($editData = mysqli_fetch_assoc($result)) {
        $editMode = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $password = $_POST['password'];

    if (isset($_POST['update_id'])) {
        $id = (int)$_POST['update_id'];
        $query = !empty($password)
            ? "UPDATE users SET username='$username', role='$role', password='" . password_hash($password, PASSWORD_DEFAULT) . "' WHERE id=$id"
            : "UPDATE users SET username='$username', role='$role' WHERE id=$id";

        if (mysqli_query($conn, $query)) {
            $message = "<div class='alert success'>Data user berhasil diperbarui!</div>";
            $editMode = false;
        }
    } else {
        $cek = mysqli_query($conn, "SELECT username FROM users WHERE username = '$username'");
        if (mysqli_fetch_assoc($cek)) {
            $message = "<div class='alert error'>Username sudah terpakai!</div>";
        } else {
            $hashedPass = password_hash($password, PASSWORD_DEFAULT);
            if (mysqli_query($conn, "INSERT INTO users (username, password, role) VALUES ('$username', '$hashedPass', '$role')")) {
                $message = "<div class='alert success'>User baru berhasil ditambahkan!</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - ePub Admin</title>
    <link id="theme-style" rel="stylesheet" href="<?= $themeCSS; ?>">
    <style>
        /* Styling tambahan untuk menyelaraskan dengan dashboard */
        .manage-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 25px;
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }

        /* Styling Table agar modern */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th {
            text-align: left;
            padding: 15px;
            background: rgba(0, 0, 0, 0.05);
            color: var(--text-grey);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-dark);
        }

        tr:hover {
            background: rgba(59, 130, 246, 0.02);
        }

        .role-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .role-admin {
            background: #dcfce7;
            color: #166534;
        }

        .role-user {
            background: #f1f5f9;
            color: #475569;
        }

        .action-btns {
            display: flex;
            gap: 10px;
        }

        .btn-sm {
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .btn-edit {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-delete {
            background: #fee2e2;
            color: #991b1b;
        }

        @media (max-width: 992px) {
            .manage-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="landing-page">

    <nav class="navbar">
        <a href="index.php" class="brand-logo" style="text-decoration: none;">
            <svg class="book-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                <path d="M11.25 4.533A9.707 9.707 0 006 3a9.735 9.735 0 00-3.25.555.75.75 0 00-.5.707v14.25a.75.75 0 001 .707A8.237 8.237 0 016 18.75c1.99 0 3.823.707 5.25 1.886V4.533zM12.75 20.636A8.214 8.214 0 0118 18.75c.966 0 1.89.166 2.75.47a.75.75 0 001-.708V4.262a.75.75 0 00-.5-.707A9.735 9.735 0 0018 3a9.707 9.707 0 00-5.25 1.533v16.103z" />
            </svg>
            <span>ePub</span>
        </a>
        <div class="nav-links">
            <button id="theme-toggle" class="btn-icon">
                <svg id="icon-sun" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                <svg id="icon-moon" style="display: block;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>
            <a href="index.php" class="nav-item">Dashboard</a>
        </div>
    </nav>

    <div class="dashboard-container">
        <div style="margin-bottom: 20px; padding: 0 20px;">
            <h2 class="section-title">Manajemen Pengguna</h2>
            <p style="color: var(--text-grey);">Kelola akses admin dan user perpustakaan digital Anda.</p>
        </div>

        <?= $message; ?>

        <div class="manage-container">
            <div class="card" style="height: fit-content;">
                <h3 style="margin-bottom: 20px; color: var(--primary-color);">
                    <?= $editMode ? "Edit User" : "User Baru"; ?>
                </h3>
                <form action="" method="POST">
                    <?php if ($editMode): ?>
                        <input type="hidden" name="update_id" value="<?= $editData['id']; ?>">
                    <?php endif; ?>

                    <div class="input-group">
                        <label>Username</label>
                        <input type="text" name="username" required value="<?= $editMode ? htmlspecialchars($editData['username']) : ''; ?>" placeholder="Masukkan username">
                    </div>

                    <div class="input-group">
                        <label>Password</label>
                        <input type="password" name="password" <?= $editMode ? '' : 'required'; ?> placeholder="<?= $editMode ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter'; ?>">
                    </div>

                    <div class="input-group">
                        <label>Role</label>
                        <select name="role" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid var(--border-color); background: var(--input-bg); color: var(--text-dark);">
                            <option value="user" <?= ($editMode && $editData['role'] == 'user') ? 'selected' : ''; ?>>User Biasa</option>
                            <option value="admin" <?= ($editMode && $editData['role'] == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary" style="margin-top: 15px; width: 100%;">
                        <?= $editMode ? "Perbarui Data" : "Simpan User"; ?>
                    </button>

                    <?php if ($editMode): ?>
                        <a href="manage-users.php" style="display: block; text-align: center; margin-top: 15px; color: var(--text-grey); text-decoration: none; font-size: 0.9rem;">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Username</th>
                                <th>Hak Akses</th>
                                <th>Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $users = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC, id DESC");
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($users)):
                            ?>
                                <tr>
                                    <td style="color: var(--text-grey); font-size: 0.9rem;"><?= $no++; ?></td>
                                    <td>
                                        <span style="font-weight: 600;"><?= htmlspecialchars($row['username']); ?></span>
                                        <?php if ($row['id'] == $currentUserId) echo "<br><small style='color:var(--primary-color)'>Sesi Aktif</small>"; ?>
                                    </td>
                                    <td>
                                        <span class="role-badge <?= $row['role'] == 'admin' ? 'role-admin' : 'role-user'; ?>">
                                            <?= strtoupper($row['role']); ?>
                                        </span>
                                    </td>
                                    <td class="action-btns">
                                        <a href="?edit=<?= $row['id']; ?>" class="btn-sm btn-edit">Edit</a>
                                        <?php if ($row['id'] != $currentUserId): ?>
                                            <a href="?delete=<?= $row['id']; ?>" class="btn-sm btn-delete" onclick="return confirm('Hapus user ini?')">Hapus</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>



    </div>
    <footer>
        <p>&copy; <?= date('Y'); ?> ePub Admin Panel.</p>
    </footer>

    <script src="../assets/js/theme-switcher.js"></script>
</body>

</html>