<?php
session_start();
require_once '../config/database.php';

// 1. CEK AKSES ADMIN
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$message = "";
$editMode = false;
$editData = null;

// ==========================================
// A. LOGIKA CRUD (CREATE, UPDATE, DELETE)
// ==========================================

// 1. HANDLE DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Cegah admin menghapus dirinya sendiri
    if ($id == $_SESSION['user_id']) {
        $message = "<div class='alert error'>Anda tidak bisa menghapus akun sendiri yang sedang aktif!</div>";
    } else {
        $query = "DELETE FROM users WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $message = "<div class='alert success'>User berhasil dihapus.</div>";
        } else {
            $message = "<div class='alert error'>Gagal menghapus user.</div>";
        }
    }
}

// 2. HANDLE EDIT (AMBIL DATA)
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $result = mysqli_query($conn, "SELECT * FROM users WHERE id = $id");
    if ($editData = mysqli_fetch_assoc($result)) {
        $editMode = true;
    }
}

// 3. HANDLE POST (TAMBAH / UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $password = $_POST['password']; // Password mentah

    // --- LOGIKA UPDATE ---
    if (isset($_POST['update_id'])) {
        $id = (int)$_POST['update_id'];
        
        // Cek apakah mau ganti password?
        if (!empty($password)) {
            $hashedPass = password_hash($password, PASSWORD_DEFAULT);
            $query = "UPDATE users SET username='$username', role='$role', password='$hashedPass' WHERE id=$id";
        } else {
            // Jika password kosong, jangan diubah
            $query = "UPDATE users SET username='$username', role='$role' WHERE id=$id";
        }

        if (mysqli_query($conn, $query)) {
            $message = "<div class='alert success'>Data user berhasil diperbarui! <a href='manage-users.php'>Kembali</a></div>";
            $editMode = false; // Reset mode
            $editData = null;
        } else {
            $message = "<div class='alert error'>Gagal update: " . mysqli_error($conn) . "</div>";
        }

    // --- LOGIKA CREATE (TAMBAH BARU) ---
    } else {
        // Cek username kembar
        $cek = mysqli_query($conn, "SELECT username FROM users WHERE username = '$username'");
        if (mysqli_fetch_assoc($cek)) {
            $message = "<div class='alert error'>Username sudah terpakai!</div>";
        } else {
            if (!empty($password)) {
                $hashedPass = password_hash($password, PASSWORD_DEFAULT);
                $query = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashedPass', '$role')";
                
                if (mysqli_query($conn, $query)) {
                    $message = "<div class='alert success'>User baru berhasil ditambahkan!</div>";
                } else {
                    $message = "<div class='alert error'>Gagal menambah user.</div>";
                }
            } else {
                $message = "<div class='alert error'>Password wajib diisi untuk user baru.</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Pengguna - Admin</title>
    <style>
        :root { --primary: #1e3a8a; --white: #fff; --bg: #f3f4f6; --danger: #ef4444; --warning: #f59e0b; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--bg); padding: 40px 20px; color: #1f2937; }
        
        .container { max-width: 1000px; margin: 0 auto; display: flex; gap: 30px; flex-wrap: wrap; }
        .back-link { text-decoration: none; color: #6b7280; margin-bottom: 20px; display: inline-block; font-weight: 500; }
        .back-link:hover { color: var(--primary); }

        /* Form Card */
        .card-form { flex: 1; min-width: 300px; background: var(--white); padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); height: fit-content; }
        
        /* Table Card */
        .card-table { flex: 2; min-width: 400px; background: var(--white); padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }

        h2 { margin-top: 0; color: var(--primary); border-bottom: 2px solid #e5e7eb; padding-bottom: 10px; margin-bottom: 20px; }

        /* Form Styles */
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; }
        input, select { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box; }
        .btn-submit { width: 100%; background: var(--primary); color: white; padding: 10px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin-top: 10px; }
        .btn-submit:hover { background: #1e40af; }
        .btn-cancel { background: #6b7280; margin-top: 10px; }

        /* Table Styles */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #f3f4f6; }
        th { background-color: #f9fafb; font-weight: 600; color: #4b5563; }
        
        .role-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .role-admin { background: #dcfce7; color: #166534; }
        .role-user { background: #f3f4f6; color: #374151; }

        .action-links a { text-decoration: none; font-size: 0.9rem; margin-right: 10px; }
        .btn-edit { color: var(--warning); }
        .btn-delete { color: var(--danger); }

        /* Alert */
        .alert { padding: 12px; border-radius: 6px; margin-bottom: 20px; width: 100%; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <div style="max-width: 1000px; margin: 0 auto;">
        <a href="index.php" class="back-link">&larr; Kembali ke Dashboard</a>
        <?= $message; ?>
    </div>

    <div class="container">
        
        <div class="card-form">
            <h2><?= $editMode ? "Edit Pengguna" : "Tambah Pengguna Baru"; ?></h2>
            
            <form action="" method="POST">
                <?php if($editMode): ?>
                    <input type="hidden" name="update_id" value="<?= $editData['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required value="<?= $editMode ? htmlspecialchars($editData['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="<?= $editMode ? 'Kosongkan jika tidak ingin ganti password' : 'Buat password baru'; ?>" <?= $editMode ? '' : 'required'; ?>>
                </div>

                <div class="form-group">
                    <label>Role / Peran</label>
                    <select name="role">
                        <option value="user" <?= ($editMode && $editData['role'] == 'user') ? 'selected' : ''; ?>>User Biasa</option>
                        <option value="admin" <?= ($editMode && $editData['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <button type="submit" class="btn-submit"><?= $editMode ? "Update Data" : "Simpan User"; ?></button>
                
                <?php if($editMode): ?>
                    <a href="manage-users.php"><button type="button" class="btn-submit btn-cancel">Batal</button></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card-table">
            <h2>Daftar Pengguna</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $users = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC, id DESC");
                    $no = 1;
                    while($row = mysqli_fetch_assoc($users)): 
                    ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td>
                            <b><?= htmlspecialchars($row['username']); ?></b>
                            <?php if($row['id'] == $_SESSION['user_id']) echo "<small style='color:green'>(Anda)</small>"; ?>
                        </td>
                        <td>
                            <span class="role-badge <?= $row['role'] == 'admin' ? 'role-admin' : 'role-user'; ?>">
                                <?= ucfirst($row['role']); ?>
                            </span>
                        </td>
                        <td class="action-links">
                            <a href="?edit=<?= $row['id']; ?>" class="btn-edit">Edit</a>
                            <?php if($row['id'] != $_SESSION['user_id']): ?>
                                <a href="?delete=<?= $row['id']; ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus user ini? Data tidak bisa dikembalikan.');">Hapus</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>