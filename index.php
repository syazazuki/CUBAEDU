<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load Database Connection from root directory
$db_file = __DIR__ . '/db.php';
if (file_exists($db_file)) {
    require_once $db_file;
} else {
    die("Error: db.php table connection file not found in root directory!");
}

$error_msg = "";

// --- FETCH SYSTEM SETTINGS FOR THEME, NAME, AND LOGO ---
// Fixed query to use logo_url instead of school_logo based on your database schema
$theme_color = '#10b981'; // Default fallback
$school_name = 'EduSync'; // Default fallback
$school_logo = '';        // Default fallback

try {
    $stmtSystem = $pdo->query("SELECT theme_color, school_name, logo_url FROM system_settings LIMIT 1");
    $systemSettings = $stmtSystem->fetch();
    
    if ($systemSettings) {
        $theme_color = $systemSettings['theme_color'] ?? '#10b981'; 
        $school_name = !empty($systemSettings['school_name']) ? $systemSettings['school_name'] : 'EduSync';
        $school_logo = $systemSettings['logo_url'] ?? ''; // Using logo_url from your database
    }
} catch (PDOException $e) {
    // If school_name column doesn't exist yet, catch error so it doesn't crash
    error_log("System settings fetch failed: " . $e->getMessage());
}

// Process credentials when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? ''); // Holds email/MyKid
    $password = trim($_POST['password'] ?? '');
    $role     = $_POST['role'] ?? 'teacher';

    if (empty($username) || empty($password)) {
        $error_msg = "Please fill in all security credential slots.";
    } else {
        if ($role === 'teacher') {
            // --- TEACHER AUTHENTICATION ENGINE ---
            $stmt = $pdo->prepare("SELECT * FROM teacher WHERE email = ? LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && ($password === $user['password'] || password_verify($password, $user['password']))) {
                $_SESSION['teacher_id']   = $user['teacher_id'];
                $_SESSION['teacher_name'] = $user['teacher_name'];
                header("Location: teacher/dashboard.php");
                exit();
            } else {
                $error_msg = "Teacher account not found or invalid credentials!";
            }

        } else if ($role === 'student') {
            // --- STUDENT AUTHENTICATION ENGINE (Checks mykid OR email) ---
            $stmt = $pdo->prepare("SELECT * FROM student WHERE mykid = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if ($user && ($password === $user['password'] || password_verify($password, $user['password']))) {
                $_SESSION['student_id']   = $user['mykid'];
                $_SESSION['student_name'] = $user['student_name'];
                header("Location: student/dashboard.php");
                exit();
            } else {
                $error_msg = "Student account not found or invalid credentials!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($school_name) ?> | User Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght=400;600;700;800&display=swap');
        
        :root {
            --theme-color: <?= $theme_color ?>;
            --theme-color-rgb: <?= hexToRgb($theme_color) ?>;
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
        }

        /* High-tech Glowing Utilities */
        .glow-border:focus {
            border-color: var(--theme-color) !important;
            box-shadow: 0 0 15px rgba(var(--theme-color-rgb), 0.25) !important;
        }

        .theme-glow-button {
            background: linear-gradient(135deg, var(--theme-color), rgba(var(--theme-color-rgb), 0.85)) !important;
            box-shadow: 0 10px 30px -5px rgba(var(--theme-color-rgb), 0.4) !important;
        }

        .theme-glow-button:hover {
            box-shadow: 0 15px 35px -3px rgba(var(--theme-color-rgb), 0.6) !important;
        }

        /* Role Button Switcher States */
        .role-btn.active {
            border-color: var(--theme-color) !important;
            color: var(--theme-color) !important;
            background-color: rgba(var(--theme-color-rgb), 0.06) !important;
            box-shadow: 0 0 15px rgba(var(--theme-color-rgb), 0.1) !important;
        }

        /* Dynamic Neon Text */
        .neon-text-sync {
            color: #ffffff;
            text-shadow: 0 0 20px rgba(var(--theme-color-rgb), 0.6);
        }

        /* Tech Hexagonal Background effect using pure CSS gradients */
        .bg-hex-grid {
            background-color: #0f172a;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(var(--theme-color-rgb), 0.15) 0%, transparent 40%),
                radial-gradient(circle at 80% 70%, rgba(var(--theme-color-rgb), 0.1) 0%, transparent 45%);
        }
    </style>
</head>
<body class="bg-slate-900 flex items-center justify-center min-h-screen p-4 sm:p-6 md:p-8">

    <div class="w-full max-w-5xl bg-[#1e293b] rounded-[2.5rem] border border-slate-800 shadow-[0_30px_70px_rgba(0,0,0,0.5)] overflow-hidden flex flex-col md:flex-row min-h-[550px]">
        
        <div class="md:w-1/2 bg-hex-grid p-8 sm:p-12 flex flex-col justify-between relative border-b md:border-b-0 md:border-r border-slate-800">
            <div class="absolute top-6 left-6 text-[10px] font-mono tracking-widest text-slate-500/60 uppercase">SYSTEM_STATE: ONLINE</div>
            
            <div class="my-auto text-center md:text-left space-y-6 z-10">
                <div class="inline-flex items-center justify-center w-28 h-28 rounded-[2rem] bg-slate-900/80 border border-slate-700/50 shadow-2xl backdrop-blur-md mx-auto md:mx-0 p-3 group transition-all duration-300 hover:scale-105"
                     style="box-shadow: 0 0 40px -5px rgba(var(--theme-color-rgb), 0.2);">
                    
                    <?php if (!empty($school_logo) && (file_exists(__DIR__ . '/' . $school_logo) || filter_var($school_logo, FILTER_VALIDATE_URL))): ?>
                        <img src="<?= htmlspecialchars($school_logo) ?>" alt="School Logo" class="w-full h-full object-contain rounded-xl">
                    <?php else: ?>
                        <i class="fa-solid fa-graduation-cap text-5xl" style="color: var(--theme-color);"></i>
                    <?php endif; ?>
                    
                </div>
                
                <div>
                    <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight leading-tight uppercase break-words">
                        <?= htmlspecialchars($school_name) ?> <span style="color: var(--theme-color);" class="neon-text-sync">Portal</span>
                    </h1>
                </div>
            </div>
            
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-6 md:mt-0">
                Synced with <?= htmlspecialchars($school_name) ?> Core Settings
            </div>
        </div>

        <div class="md:w-1/2 p-8 sm:p-12 flex flex-col justify-center bg-slate-900/40">
            
            <div class="flex gap-3 mb-8 p-1.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                <button type="button" onclick="setRole('teacher')" id="teacherBtn" class="role-btn active flex-1 py-3.5 rounded-xl font-bold text-xs uppercase tracking-widest transition-all duration-200 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-chalkboard-user text-sm"></i> Teacher
                </button>
                <button type="button" onclick="setRole('student')" id="studentBtn" class="role-btn flex-1 py-3.5 rounded-xl font-bold text-xs uppercase tracking-widest text-slate-500 hover:text-slate-400 transition-all duration-200 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-user-graduate text-sm"></i> Student
                </button>
            </div>

            <?php if(!empty($error_msg)): ?>
                <div class="bg-rose-950/40 border border-rose-900/60 text-rose-400 font-bold text-xs p-4 rounded-2xl mb-6 flex items-start gap-3 shadow-inner">
                    <i class="fa-solid fa-circle-exclamation text-base mt-0.5 shrink-0 text-rose-500"></i> 
                    <span class="leading-relaxed"><?= htmlspecialchars($error_msg) ?></span>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST" class="space-y-6">
                <input type="hidden" name="role" id="user_role" value="teacher">

                <div class="space-y-2">
                    <label id="identity_label" class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Email Address</label>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-envelope absolute left-5 text-slate-500 text-sm"></i>
                        <input type="text" name="username" placeholder="name@school.com" required 
                            class="glow-border w-full pl-12 pr-5 py-4 bg-slate-950/40 border border-slate-800 rounded-2xl outline-none font-semibold text-slate-200 text-sm transition-all placeholder:text-slate-600">
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Secure Password</label>
                    <div class="relative flex items-center">
                        <i class="fa-solid fa-lock absolute left-5 text-slate-500 text-sm"></i>
                        <input type="password" name="password" placeholder="••••••••" required 
                            class="glow-border w-full pl-12 pr-5 py-4 bg-slate-950/40 border border-slate-800 rounded-2xl outline-none font-semibold text-slate-200 text-sm transition-all placeholder:text-slate-600">
                    </div>
                </div>

                <button type="submit" class="theme-glow-button w-full text-white font-black py-4 rounded-2xl hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 uppercase text-xs tracking-widest mt-4">
                    Access User Portal
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-800 text-center">
                <a href="admin/index.php" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-slate-400 transition-all">
                    <i class="fa-solid fa-shield-halved text-[11px]"></i> Admin Management Access
                </a>
            </div>

        </div>
    </div>

    <script>
        function setRole(role) {
            document.getElementById('user_role').value = role;

            const teacherBtn = document.getElementById('teacherBtn');
            const studentBtn = document.getElementById('studentBtn');
            const identityLabel = document.getElementById('identity_label');
            const identityInput = document.getElementsByName('username')[0];

            if (role === 'teacher') {
                teacherBtn.classList.add('active');
                studentBtn.classList.remove('active');
                studentBtn.classList.add('text-slate-500');
                
                identityLabel.innerText = "Email Address";
                identityInput.placeholder = "name@school.com";
            } else {
                studentBtn.classList.add('active');
                teacherBtn.classList.remove('active');
                teacherBtn.classList.add('text-slate-500');
                
                identityLabel.innerText = "MyKid ID or Email";
                identityInput.placeholder = "Enter MyKid number or Email Address";
            }
        }
    </script>

</body>
</html>
<?php
// Helper function to extract hex code into standard dynamic inline RGB array values for glow drop-shadow calculations
function hexToRgb($hex) {
    $hex = str_replace("#", "", $hex);
    if(strlen($hex) == 3) {
        $r = hexdec(substr($hex,0,1).substr($hex,0,1));
        $g = hexdec(substr($hex,1,1).substr($hex,1,1));
        $b = hexdec(substr($hex,2,1).substr($hex,2,1));
    } else {
        $r = hexdec(substr($hex,0,2));
        $g = hexdec(substr($hex,2,2));
        $b = hexdec(substr($hex,4,2));
    }
    return "$r, $g, $b";
}
?>