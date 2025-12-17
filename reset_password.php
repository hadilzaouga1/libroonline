<?php
session_start();
require_once 'config.php';

$message = '';
$error = '';
$show_form = false;

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    try {
        $stmt = $db->prepare("SELECT * FROM password_resets WHERE token = :token AND used_at IS NULL");
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $reset_request = $stmt->fetch(PDO::FETCH_ASSOC);
            $expires_at = strtotime($reset_request['expires_at']);
            $now = time();
            
            if ($now > $expires_at) {
                $error = "Ce lien de réinitialisation a expiré. Veuillez en demander un nouveau.";
            } else {
                $show_form = true;
                
                // Traitement du formulaire
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
                    $password = $_POST['password'];
                    $confirm_password = $_POST['confirm_password'];
                    
                    // Validation
                    if (strlen($password) < 6) {
                        $error = "Le mot de passe doit contenir au moins 6 caractères.";
                    } elseif ($password !== $confirm_password) {
                        $error = "Les mots de passe ne correspondent pas.";
                    } else {
                        // Hasher le nouveau mot de passe
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $db->beginTransaction();
                        
                        try {
                            //  Mettre à jour le mot de passe de l'utilisateur
                            $updateUser = $db->prepare("UPDATE users SET password = :password WHERE email = :email");
                            $updateUser->bindParam(':password', $hashed_password);
                            $updateUser->bindParam(':email', $reset_request['email']);
                            
                            if ($updateUser->execute()) {
                                //  Marquer le token comme utilisé
                                $updateToken = $db->prepare("UPDATE password_resets SET used_at = NOW() WHERE token = :token");
                                $updateToken->bindParam(':token', $token);
                                $updateToken->execute();
                                
                                $db->commit();
                                
                                $message = "✅ Votre mot de passe a été réinitialisé avec succès !<br>
                                          <a href='login.php' class='btn btn-success mt-3'>Se connecter</a>";
                                $show_form = false;
                                
                            } else {
                                $db->rollBack();
                                $error = "Erreur lors de la mise à jour du mot de passe.";
                            }
                        } catch (Exception $e) {
                            $db->rollBack();
                            $error = "Erreur : " . $e->getMessage();
                        }
                    }
                }
            }
        } else {
            $error = "Ce lien de réinitialisation est invalide ou a déjà été utilisé.";
        }
    } catch (PDOException $e) {
        $error = "Erreur technique. Veuillez réessayer.";
    }
} else {
    $error = "Lien de réinitialisation invalide.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser le mot de passe - Libro Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 20px;
        }
        
        .reset-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 500px;
            width: 100%;
        }
        
        .reset-container h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 28px;
            text-align: center;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .password-strength {
            font-size: 12px;
            margin-top: 5px;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="reset-container">
        <h2>🔑 Réinitialiser le mot de passe</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($show_form): ?>
        <p class="text-center mb-4">Veuillez entrer votre nouveau mot de passe.</p>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="password" class="form-label">Nouveau mot de passe</label>
                <input 
                    type="password" 
                    class="form-control" 
                    id="password" 
                    name="password" 
                    placeholder="Minimum 6 caractères"
                    required
                    minlength="6"
                    oninput="checkPasswordStrength(this.value)"
                >
                <div id="passwordStrength" class="password-strength"></div>
            </div>
            
            <div class="mb-4">
                <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                <input 
                    type="password" 
                    class="form-control" 
                    id="confirm_password" 
                    name="confirm_password" 
                    placeholder="Répétez le mot de passe"
                    required
                    minlength="6"
                    oninput="checkPasswordMatch()"
                >
                <div id="passwordMatch" class="password-strength"></div>
            </div>
            
            <button type="submit" name="reset_password" class="btn btn-primary w-100 py-2">
                <i class="fas fa-key me-2"></i>
                Réinitialiser le mot de passe
            </button>
        </form>
        <?php endif; ?>
        
        <div class="text-center mt-4">
            <a href="login.php" class="text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i>
                Retour à la connexion
            </a>
        </div>
    </div>

    <script>
    function checkPasswordStrength(password) {
        const strengthDiv = document.getElementById('passwordStrength');
        
        if (password.length === 0) {
            strengthDiv.textContent = '';
            strengthDiv.className = 'password-strength';
        } else if (password.length < 6) {
            strengthDiv.textContent = 'Faible (minimum 6 caractères)';
            strengthDiv.className = 'password-strength strength-weak';
        } else if (password.length < 8) {
            strengthDiv.textContent = 'Moyen';
            strengthDiv.className = 'password-strength strength-medium';
        } else {
            strengthDiv.textContent = 'Fort';
            strengthDiv.className = 'password-strength strength-strong';
        }
    }
    
    function checkPasswordMatch() {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const matchDiv = document.getElementById('passwordMatch');
        
        if (confirmPassword.length === 0) {
            matchDiv.textContent = '';
            matchDiv.className = 'password-strength';
        } else if (password === confirmPassword) {
            matchDiv.textContent = '✓ Les mots de passe correspondent';
            matchDiv.className = 'password-strength strength-strong';
        } else {
            matchDiv.textContent = '✗ Les mots de passe ne correspondent pas';
            matchDiv.className = 'password-strength strength-weak';
        }
    }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>