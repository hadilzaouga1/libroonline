<?php
require_once '../config.php';
redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

$message = '';

// Activer l'affichage des erreurs pour débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

// MODIFIER UN LIVRE
if ($_POST && isset($_POST['edit_book'])) {
    $id = $_POST['id'];
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $available = isset($_POST['available']) ? 1 : 0;
    $cover = trim($_POST['cover']);
    $description = trim($_POST['description']);
    $language = $_POST['language'];
    $gender = $_POST['gender'] ?? NULL;

    // Validation
    if (empty($title) || empty($author) || empty($category) || empty($cover) || empty($description)) {
        $message = '<div class="alert alert-danger">❌ Veuillez remplir tous les champs obligatoires.</div>';
    } elseif ($price <= 0) {
        $message = '<div class="alert alert-danger">❌ Le prix doit être supérieur à 0.</div>';
    } else {
        try {
            $sql = "UPDATE books SET 
                    title = :title, 
                    author = :author, 
                    category = :category, 
                    price = :price, 
                    available = :available, 
                    cover = :cover, 
                    description = :description, 
                    language = :language, 
                    gender = :gender,
                    updated_at = CURRENT_TIMESTAMP 
                    WHERE id = :id";
            
            $stmt = $db->prepare($sql);
            
            // Exécuter avec TOUTES les valeurs
            $result = $stmt->execute([
                ':id' => $id,
                ':title' => $title,
                ':author' => $author,
                ':category' => $category,
                ':price' => $price,
                ':available' => $available,
                ':cover' => $cover,
                ':description' => $description,
                ':language' => $language,
                ':gender' => $gender
            ]);
            
            if ($result) {
                $message = '<div class="alert alert-success">✅ Livre modifié avec succès! ID: ' . $id . '</div>';
                
                // Redirection pour éviter le re-soumission
                header("Location: books.php?success=edit&id=" . $id);
                exit();
            } else {
                $message = '<div class="alert alert-danger"> Erreur lors de la modification.</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger"> Erreur PDO: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// AJOUTER UN LIVRE
if ($_POST && isset($_POST['add_book'])) {
    // Récupérer les données
    $id = 'b' . substr(uniqid(), 0, 9); // ID de 10 caractères max
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $available = isset($_POST['available']) ? 1 : 0;
    $cover = trim($_POST['cover']);
    $description = trim($_POST['description']);
    $language = $_POST['language'];
    $gender = $_POST['gender'] ?? NULL; 
    
    // Validation
    if (empty($title) || empty($author) || empty($category) || empty($cover) || empty($description)) {
        $message = '<div class="alert alert-danger">❌ Veuillez remplir tous les champs obligatoires.</div>';
    } elseif ($price <= 0) {
        $message = '<div class="alert alert-danger">❌ Le prix doit être supérieur à 0.</div>';
    } elseif (strlen($id) > 10) {
        $message = '<div class="alert alert-danger">❌ Erreur: L\'ID est trop long (' . strlen($id) . ' caractères). Maximum 10.</div>';
    } else {
        try {
            // Vérifier si l'ID existe déjà
            $checkStmt = $db->prepare("SELECT id FROM books WHERE id = :id");
            $checkStmt->execute([':id' => $id]);
            
            if ($checkStmt->rowCount() > 0) {
                // ID existe, générer un nouveau
                $id = 'b' . substr(md5(uniqid() . time()), 0, 9);
            }
            
            // Préparer la requête SQL avec TOUTES les colonnes
            $sql = "INSERT INTO books (id, title, author, category, price, available, cover, description, language, gender) 
                    VALUES (:id, :title, :author, :category, :price, :available, :cover, :description, :language, :gender)";
            
            $stmt = $db->prepare($sql);
            
            // Exécuter avec TOUTES les valeurs
            $result = $stmt->execute([
                ':id' => $id,
                ':title' => $title,
                ':author' => $author,
                ':category' => $category,
                ':price' => $price,
                ':available' => $available,
                ':cover' => $cover,
                ':description' => $description,
                ':language' => $language,
                ':gender' => $gender // Peut être NULL
            ]);
            
            if ($result) {
                // Vérifier que l'insertion a bien fonctionné
                $verifyStmt = $db->prepare("SELECT * FROM books WHERE id = :id");
                $verifyStmt->execute([':id' => $id]);
                
                if ($verifyStmt->rowCount() > 0) {
                    $message = '<div class="alert alert-success">✅ Livre ajouté avec succès! ID: ' . $id . '</div>';
                    
                    // Réinitialiser le formulaire
                    $_POST = [];
                    
                    // Redirection pour éviter le re-soumission
                    header("Location: books.php?success=add&id=" . $id);
                    exit();
                } else {
                    $message = '<div class="alert alert-danger">Erreur: Insertion échouée (vérification).</div>';
                }
            } else {
                $errorInfo = $stmt->errorInfo();
                $message = '<div class="alert alert-danger"> Erreur SQL: ' . htmlspecialchars($errorInfo[2]) . '</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger"> Erreur PDO: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// SUPPRIMER UN LIVRE
if (isset($_GET['delete'])) {
    $book_id = $_GET['delete'];
    
    try {
        $stmt = $db->prepare("DELETE FROM books WHERE id = :id");
        if ($stmt->execute([':id' => $book_id])) {
            $message = '<div class="alert alert-success">✅ Livre supprimé avec succès!</div>';
        }
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger"> Erreur: ' . $e->getMessage() . '</div>';
    }
}

// RÉCUPÉRER UN LIVRE POUR MODIFICATION
$book_to_edit = null;
if (isset($_GET['edit'])) {
    $book_id = $_GET['edit'];
    try {
        $stmt = $db->prepare("SELECT * FROM books WHERE id = :id");
        $stmt->execute([':id' => $book_id]);
        $book_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$book_to_edit) {
            $message = '<div class="alert alert-danger"> Livre non trouvé!</div>';
        }
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger"> Erreur: ' . $e->getMessage() . '</div>';
    }
}

// Message de succès après redirection
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'add') {
        $message = '<div class="alert alert-success">✅ Livre ajouté avec succès! ID: ' . ($_GET['id'] ?? '') . '</div>';
    } elseif ($_GET['success'] == 'edit') {
        $message = '<div class="alert alert-success">✅ Livre modifié avec succès! ID: ' . ($_GET['id'] ?? '') . '</div>';
    }
}

// FILTRES
$filters = [];
$params = [];

// Filtre par catégorie
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $filters[] = "category = :category";
    $params[':category'] = $_GET['category'];
}

// Filtre par disponibilité
if (isset($_GET['available']) && $_GET['available'] !== '') {
    $filters[] = "available = :available";
    $params[':available'] = $_GET['available'];
}

// Filtre par genre cible
if (isset($_GET['gender']) && $_GET['gender'] !== '') {
    if ($_GET['gender'] == 'none') {
        $filters[] = "(gender IS NULL OR gender = '')";
    } else {
        $filters[] = "gender = :gender";
        $params[':gender'] = $_GET['gender'];
    }
}

// Filtre par recherche
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $filters[] = "(title LIKE :search OR author LIKE :search OR category LIKE :search)";
    $params[':search'] = '%' . $_GET['search'] . '%';
}

// Construction de la requête SQL
$sql = "SELECT * FROM books";
if (!empty($filters)) {
    $sql .= " WHERE " . implode(" AND ", $filters);
}
$sql .= " ORDER BY created_at DESC";

// Exécution de la requête
try {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $books = [];
    $message = '<div class="alert alert-danger"> Erreur de chargement: ' . $e->getMessage() . '</div>';
}

// Récupérer les catégories uniques pour le filtre
$categories = [];
try {
    $catStmt = $db->query("SELECT DISTINCT category FROM books ORDER BY category");
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = [];
}

// Récupérer les genres 
$genders = ['femme', 'homme', 'tous'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Gestion des livres — Admin Libro Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .book-cover-preview {
            width: 60px;
            height: 80px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #dee2e6;
        }
        .cover-preview {
            width: 150px;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #dee2e6;
        }
        .filter-card {
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
        }
        .stats-card {
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .gender-badge-femme {
            background-color: #ff6b9d;
            color: white;
        }
        .gender-badge-homme {
            background-color: #4dabf7;
            color: white;
        }
        .gender-badge-tous {
            background-color: #20c997;
            color: white;
        }
        .gender-badge-none {
            background-color: #6c757d;
            color: white;
        }
    </style>
</head>
<body class="bg-soft">
    <?php include 'admin_nav.php'; ?>

    <main class="container py-4">
        <!-- Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php if ($_GET['success'] == 'add'): ?>
                    ✅ Livre ajouté avec succès! ID: <?php echo $_GET['id'] ?? ''; ?>
                <?php elseif ($_GET['success'] == 'edit'): ?>
                    ✅ Livre modifié avec succès! ID: <?php echo $_GET['id'] ?? ''; ?>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php echo $message; ?>

        <!-- En-tête -->
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="fw-bold text-primary">
                    <i class="bi bi-book me-2"></i>Gestion des livres
                </h2>
                <p class="text-muted">Ajoutez, modifiez ou supprimez des livres du catalogue</p>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4><?php echo count($books); ?></h4>
                                <p class="mb-0">Livres total</p>
                            </div>
                            <i class="bi bi-book display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <?php 
                                $availableCount = 0;
                                foreach ($books as $book) {
                                    if ($book['available']) $availableCount++;
                                }
                                ?>
                                <h4><?php echo $availableCount; ?></h4>
                                <p class="mb-0">Disponibles</p>
                            </div>
                            <i class="bi bi-check-circle display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <?php 
                                $categoriesCount = count($categories);
                                ?>
                                <h4><?php echo $categoriesCount; ?></h4>
                                <p class="mb-0">Catégories</p>
                            </div>
                            <i class="bi bi-tags display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <?php 
                                $frCount = 0;
                                foreach ($books as $book) {
                                    if ($book['language'] == 'FR') $frCount++;
                                }
                                ?>
                                <h4><?php echo $frCount; ?></h4>
                                <p class="mb-0">Livres FR</p>
                            </div>
                            <i class="bi bi-translate display-6 opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow-sm filter-card">
                    <div class="card-body">
                        <h5 class="mb-3"><i class="bi bi-funnel me-2"></i>Filtrer les livres</h5>
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Recherche</label>
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Titre, auteur ou catégorie..."
                                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Catégorie</label>
                                <select name="category" class="form-select">
                                    <option value="">Toutes</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat); ?>" 
                                            <?php echo (isset($_GET['category']) && $_GET['category'] == $cat) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Genre cible</label>
                                <select name="gender" class="form-select">
                                    <option value="">Tous</option>
                                    <option value="femme" <?php echo (isset($_GET['gender']) && $_GET['gender'] == 'femme') ? 'selected' : ''; ?>>Femme</option>
                                    <option value="homme" <?php echo (isset($_GET['gender']) && $_GET['gender'] == 'homme') ? 'selected' : ''; ?>>Homme</option>
                                    <option value="tous" <?php echo (isset($_GET['gender']) && $_GET['gender'] == 'tous') ? 'selected' : ''; ?>>Tous publics</option>
                                    <option value="none" <?php echo (isset($_GET['gender']) && $_GET['gender'] == 'none') ? 'selected' : ''; ?>>Non spécifié</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Disponibilité</label>
                                <select name="available" class="form-select">
                                    <option value="">Tous</option>
                                    <option value="1" <?php echo (isset($_GET['available']) && $_GET['available'] == '1') ? 'selected' : ''; ?>>Disponible</option>
                                    <option value="0" <?php echo (isset($_GET['available']) && $_GET['available'] == '0') ? 'selected' : ''; ?>>Indisponible</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <div class="d-grid gap-2 w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-funnel me-1"></i>Filtrer
                                    </button>
                                    <a href="books.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-clockwise me-1"></i>Réinitialiser
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire d'ajout/modification -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header <?php echo $book_to_edit ? 'bg-warning text-dark' : 'bg-success text-white'; ?>">
                        <h5 class="mb-0">
                            <i class="bi bi-<?php echo $book_to_edit ? 'pencil' : 'plus-circle'; ?> me-2"></i>
                            <?php echo $book_to_edit ? 'Modifier un livre' : 'Ajouter un nouveau livre'; ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="bookForm">
                            <?php if ($book_to_edit): ?>
                                <input type="hidden" name="id" value="<?php echo $book_to_edit['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Titre <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required 
                                           value="<?php echo $book_to_edit ? htmlspecialchars($book_to_edit['title']) : (isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''); ?>"
                                           placeholder="Ex: Le Petit Prince">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Auteur <span class="text-danger">*</span></label>
                                    <input type="text" name="author" class="form-control" required
                                           value="<?php echo $book_to_edit ? htmlspecialchars($book_to_edit['author']) : (isset($_POST['author']) ? htmlspecialchars($_POST['author']) : ''); ?>"
                                           placeholder="Ex: Antoine de Saint-Exupéry">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Catégorie <span class="text-danger">*</span></label>
                                    <input type="text" name="category" class="form-control" required
                                           value="<?php echo $book_to_edit ? htmlspecialchars($book_to_edit['category']) : (isset($_POST['category']) ? htmlspecialchars($_POST['category']) : ''); ?>"
                                           placeholder="Ex: Classique, Roman, Science-Fiction">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Prix (TND) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.001" name="price" class="form-control" required
                                           value="<?php echo $book_to_edit ? htmlspecialchars($book_to_edit['price']) : (isset($_POST['price']) ? htmlspecialchars($_POST['price']) : '29.500'); ?>"
                                           min="0.001" max="9999.999">
                                    <small class="text-muted">Format: 29.500 pour 29,500 TND</small>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Langue <span class="text-danger">*</span></label>
                                    <select name="language" class="form-select" required>
                                        <option value="FR" <?php echo ($book_to_edit && $book_to_edit['language'] == 'FR') || (!isset($_POST['language']) && !$book_to_edit) ? 'selected' : ((isset($_POST['language']) && $_POST['language'] == 'FR') ? 'selected' : ''); ?>>Français</option>
                                        <option value="EN" <?php echo ($book_to_edit && $book_to_edit['language'] == 'EN') || (isset($_POST['language']) && $_POST['language'] == 'EN') ? 'selected' : ''; ?>>Anglais</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">URL de la couverture <span class="text-danger">*</span></label>
                                    <input type="url" name="cover" class="form-control" required 
                                           id="coverUrl" 
                                           value="<?php echo $book_to_edit ? htmlspecialchars($book_to_edit['cover']) : (isset($_POST['cover']) ? htmlspecialchars($_POST['cover']) : 'https://covers.openlibrary.org/b/id/11153254-L.jpg'); ?>"
                                           placeholder="https://exemple.com/image.jpg">
                                    <div class="mt-2 text-center">
                                        <img id="coverPreview" src="" alt="Aperçu" class="cover-preview d-none" 
                                             onerror="this.src='../assets/placeholder.png'; this.classList.remove('d-none')">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Genre cible</label>
                                            <select name="gender" class="form-select">
                                                <option value="">Non spécifié</option>
                                                <option value="femme" <?php echo ($book_to_edit && $book_to_edit['gender'] == 'femme') || (isset($_POST['gender']) && $_POST['gender'] == 'femme') ? 'selected' : ''; ?>>Femme</option>
                                                <option value="homme" <?php echo ($book_to_edit && $book_to_edit['gender'] == 'homme') || (isset($_POST['gender']) && $_POST['gender'] == 'homme') ? 'selected' : ''; ?>>Homme</option>
                                                <option value="tous" <?php echo ($book_to_edit && $book_to_edit['gender'] == 'tous') || (isset($_POST['gender']) && $_POST['gender'] == 'tous') ? 'selected' : ''; ?>>Tous publics</option>
                                            </select>
                                            <small class="text-muted">Public visé par le livre</small>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Disponibilité</label>
                                            <div class="form-check form-switch mt-2">
                                                <input class="form-check-input" type="checkbox" name="available" id="available" value="1" 
                                                       <?php echo (!$book_to_edit && (!isset($_POST['available']) || $_POST['available'])) || ($book_to_edit && $book_to_edit['available']) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="available">Disponible</label>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if (!$book_to_edit): ?>
                                    <div class="alert alert-info py-2">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <strong>ID généré automatiquement</strong><br>
                                        Format: b + 9 caractères uniques
                                    </div>
                                    <?php else: ?>
                                    <div class="alert alert-warning py-2">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <strong>Modification du livre</strong><br>
                                        ID: <?php echo htmlspecialchars($book_to_edit['id']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea name="description" class="form-control" rows="3" required
                                          placeholder="Description complète du livre..."><?php echo $book_to_edit ? htmlspecialchars($book_to_edit['description']) : (isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''); ?></textarea>
                                <small class="text-muted">Décrivez le livre en quelques phrases</small>
                            </div>
                            <div class="d-flex gap-2">
                                <?php if ($book_to_edit): ?>
                                    <button type="submit" name="edit_book" class="btn btn-warning">
                                        <i class="bi bi-check-circle me-1"></i>Modifier le livre
                                    </button>
                                    <a href="books.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle me-1"></i>Annuler
                                    </a>
                                <?php else: ?>
                                    <button type="submit" name="add_book" class="btn btn-success">
                                        <i class="bi bi-plus-circle me-1"></i>Ajouter le livre
                                    </button>
                                    <button type="reset" class="btn btn-outline-secondary">
                                        <i class="bi bi-eraser me-1"></i>Effacer le formulaire
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des livres -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Liste des livres (<?php echo count($books); ?>)</h5>
                        <div>
                            <span class="badge bg-light text-primary fs-6 me-2">
                                <?php echo count($books); ?> livre(s)
                            </span>
                            <?php if (!empty($filters)): ?>
                                <span class="badge bg-warning text-dark">
                                    <i class="bi bi-funnel me-1"></i>Filtré
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($books)): ?>
                            <div class="alert alert-info text-center py-4">
                                <i class="bi bi-info-circle display-4 mb-3"></i>
                                <h5>Aucun livre trouvé</h5>
                                <p class="mb-0">
                                    <?php if (!empty($filters)): ?>
                                        Aucun livre ne correspond à vos critères de recherche.
                                        <a href="books.php" class="alert-link">Afficher tous les livres</a>
                                    <?php else: ?>
                                        Aucun livre dans la base de données.
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Couverture</th>
                                            <th>Titre & Description</th>
                                            <th>Auteur</th>
                                            <th>Catégorie</th>
                                            <th>Prix</th>
                                            <th>Langue</th>
                                            <th>Genre</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($books as $book): ?>
                                        <tr>
                                            <td><code><?php echo htmlspecialchars($book['id']); ?></code></td>
                                            <td>
                                                <img src="<?php echo htmlspecialchars($book['cover']); ?>" 
                                                     alt="Couverture" 
                                                     class="book-cover-preview"
                                                     onerror="this.src='../assets/placeholder.png'">
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                                <?php if (!empty($book['description'])): ?>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo strlen($book['description']) > 50 
                                                        ? substr($book['description'], 0, 50) . '...' 
                                                        : $book['description']; ?>
                                                </small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($book['author']); ?></td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($book['category']); ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success">
                                                    <?php echo number_format($book['price'], 3); ?> TND
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo htmlspecialchars($book['language']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($book['gender'])): 
                                                    $genderClass = 'gender-badge-' . $book['gender'];
                                                ?>
                                                    <span class="badge <?php echo $genderClass; ?>">
                                                        <?php 
                                                        switch($book['gender']) {
                                                            case 'femme': echo '👩 Femme'; break;
                                                            case 'homme': echo '👨 Homme'; break;
                                                            case 'tous': echo '👥 Tous'; break;
                                                            default: echo htmlspecialchars($book['gender']);
                                                        }
                                                        ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge gender-badge-none">
                                                        Non spécifié
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($book['available']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle me-1"></i>Oui
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">
                                                        <i class="bi bi-x-circle me-1"></i>Non
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="../details.php?id=<?php echo $book['id']; ?>" 
                                                       class="btn btn-outline-primary" 
                                                       target="_blank"
                                                       title="Voir">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="?edit=<?php echo $book['id']; ?>" 
                                                       class="btn btn-outline-warning" 
                                                       title="Modifier">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $book['id']; ?>" 
                                                       class="btn btn-outline-danger" 
                                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce livre?\nTitre: <?php echo addslashes($book['title']); ?>')"
                                                       title="Supprimer">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Aperçu de la couverture en temps réel
        document.getElementById('coverUrl').addEventListener('input', function() {
            const preview = document.getElementById('coverPreview');
            const url = this.value.trim();
            
            if (url && (url.startsWith('http://') || url.startsWith('https://'))) {
                preview.src = url;
                preview.classList.remove('d-none');
            } else {
                preview.classList.add('d-none');
            }
        });
        
        // Validation du formulaire
        document.getElementById('bookForm').addEventListener('submit', function(e) {
            const title = document.querySelector('input[name="title"]').value.trim();
            const price = parseFloat(document.querySelector('input[name="price"]').value);
            const cover = document.querySelector('input[name="cover"]').value.trim();
            const description = document.querySelector('textarea[name="description"]').value.trim();
            
            // Validation du titre
            if (title.length < 2) {
                alert('Le titre doit contenir au moins 2 caractères');
                e.preventDefault();
                return false;
            }
            
            // Validation du prix
            if (isNaN(price) || price <= 0) {
                alert('Le prix doit être un nombre supérieur à 0');
                e.preventDefault();
                return false;
            }
            
            // Validation de l'URL
            if (!cover.startsWith('http://') && !cover.startsWith('https://')) {
                alert('L\'URL de la couverture doit commencer par http:// ou https://');
                e.preventDefault();
                return false;
            }
            
            // Validation de la description
            if (description.length < 10) {
                alert('La description doit contenir au moins 10 caractères');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const coverUrl = document.getElementById('coverUrl');
            if (coverUrl.value) {
                coverUrl.dispatchEvent(new Event('input'));
            }
        });
    </script>
</body>
</html>