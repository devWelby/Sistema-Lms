<?php
// library.php
require 'config/db.php';
require 'includes/protect.php';

$docs = $pdo->query("SELECT * FROM library ORDER BY category DESC, title ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca - AMUSP</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <header>
        <div class="header-content">
            <a href="dashboard.php" class="logo-area">
                <img src="assets/img/logo.png" class="logo-img">
                <div class="logo-text">AMUSP<span>Biblioteca Digital</span></div>
            </a>
            <nav class="nav-links">
                <a href="dashboard.php" class="button btn-sm btn-outline">&larr; Voltar ao Curso</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="welcome-banner" style="display:flex; align-items:center; gap:20px;">
            <div style="font-size:3rem;">📚</div>
            <div>
                <h1>Biblioteca Digital</h1>
                <p style="color:var(--text-muted); margin:0;">Legislação, POPs e Manuais para consulta rápida.</p>
            </div>
        </div>

        <?php if (count($docs) == 0): ?>
            <p style="text-align:center; padding:50px;">Nenhum documento disponível no momento.</p>
        <?php else: ?>
            <div class="grid-layout">
                <?php
                // Agrupar por Categoria
                $categories = [];
                foreach ($docs as $d) {
                    $categories[$d->category][] = $d;
                }
                ?>

                <?php foreach ($categories as $catName => $items): ?>
                    <div class="card">
                        <h3 style="color:var(--primary); border-bottom:1px solid var(--border); padding-bottom:10px; margin-bottom:15px;">
                            📂 <?php echo htmlspecialchars($catName); ?>
                        </h3>
                        <?php foreach ($items as $item): ?>
                            <div class="lesson-item">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <span style="font-size:1.5rem;">📄</span>
                                    <div>
                                        <strong><?php echo htmlspecialchars($item->title); ?></strong>
                                    </div>
                                </div>
                                <a href="assets/uploads/library/<?php echo $item->file_path; ?>" download class="button btn-sm btn-outline">⬇ Baixar</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>

</html>