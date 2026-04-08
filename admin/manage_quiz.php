<?php
// admin/manage_quiz.php
require '../config/db.php';
require 'auth_admin.php';

if (!isset($_GET['module_id'])) {
    header("Location: index.php");
    exit;
}
$module_id = (int)$_GET['module_id'];

$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE module_id = ?");
$stmt->execute([$module_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    $pdo->prepare("INSERT INTO quizzes (module_id) VALUES (?)")->execute([$module_id]);
    header("Refresh:0");
    exit;
}

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    $q_text = $_POST['question_text'];
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        if (!is_dir('../assets/uploads/quiz')) mkdir('../assets/uploads/quiz', 0777, true);
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_name = 'quiz_' . md5(time()) . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], '../assets/uploads/quiz/' . $new_name);
        $image_path = $new_name;
    }

    $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question_text, image_path) VALUES (?, ?, ?)")->execute([$quiz->id, $q_text, $image_path]);
    $question_id = $pdo->lastInsertId();

    $correct_index = (int)$_POST['correct_option'];
    foreach ($_POST['options'] as $index => $opt_text) {
        if (trim($opt_text) !== '') {
            $is_correct = ($index === $correct_index) ? 1 : 0;
            $pdo->prepare("INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?, ?, ?)")->execute([$question_id, $opt_text, $is_correct]);
        }
    }
    $msg = "<div class='msg msg-success'>Questão adicionada!</div>";
}

if (isset($_POST['update_settings'])) {
    $min = (int)$_POST['min_percentage'];
    $pdo->prepare("UPDATE quizzes SET min_percentage = ? WHERE id = ?")->execute([$min, $quiz->id]);
    $msg = "<div class='msg msg-success'>Configurações salvas!</div>";
    $quiz->min_percentage = $min;
}

if (isset($_GET['del_question'])) {
    $qid = (int)$_GET['del_question'];
    $pdo->prepare("DELETE FROM quiz_questions WHERE id = ?")->execute([$qid]);
    header("Location: manage_quiz.php?module_id=$module_id");
    exit;
}

$questions = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ?");
$questions->execute([$quiz->id]);
$allQuestions = $questions->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <title>Gerenciar Prova</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <?php include '../includes/header_admin.php'; ?>
    <div class="container">
        <a href="index.php" style="color:var(--text-muted);">&larr; Voltar aos Módulos</a>

        <div class="flex-between" style="margin-top:10px;">
            <h2>📝 Avaliação Final</h2>
        </div>

        <?php if ($msg) echo $msg; ?>

        <div class="card" style="margin-bottom: 30px;">
            <form method="POST" class="flex-gap" style="align-items: flex-end;">
                <div style="flex:1;">
                    <label>Nota Mínima para Aprovação (%)</label>
                    <input type="number" name="min_percentage" value="<?php echo $quiz->min_percentage; ?>" min="0" max="100" required style="margin-bottom:0;">
                </div>
                <button type="submit" name="update_settings" style="width:auto;">Salvar</button>
            </form>
        </div>

        <div class="card" style="border-left: 5px solid var(--primary);">
            <h3>➕ Nova Questão</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="add_question" value="1">

                <label>Enunciado da Pergunta</label>
                <textarea name="question_text" required style="width:100%; background:var(--input-bg); color:white; border:1px solid #475569; padding:10px; border-radius:4px;" rows="3"></textarea>

                <label style="margin-top:15px;">Imagem de Apoio (Opcional)</label>
                <input type="file" name="image" accept="image/*">

                <label style="margin-top:15px; color:var(--primary);">Alternativas (Marque a correta)</label>

                <?php for ($i = 0; $i < 4; $i++): ?>
                    <div style="display:flex; gap:10px; align-items:center; margin-bottom:10px;">
                        <input type="radio" name="correct_option" value="<?php echo $i; ?>" style="width:20px; height:20px; flex-shrink:0;" <?php if ($i == 0) echo 'checked'; ?>>
                        <input type="text" name="options[]" placeholder="Alternativa <?php echo $i + 1; ?>" required style="margin:0;">
                    </div>
                <?php endfor; ?>

                <button type="submit" style="margin-top:15px;">Adicionar Questão</button>
            </form>
        </div>

        <h3 style="margin-top:30px; color:white;">Questões Criadas (<?php echo count($allQuestions); ?>)</h3>

        <?php foreach ($allQuestions as $q): ?>
            <div class="card" style="margin-bottom:15px; position:relative;">
                <a href="?module_id=<?php echo $module_id; ?>&del_question=<?php echo $q->id; ?>" onclick="return confirm('Excluir?')" style="position:absolute; top:20px; right:20px; color:var(--danger);">🗑️ Excluir</a>

                <h4 style="margin-top:0; color:white; padding-right:50px;"><?php echo htmlspecialchars($q->question_text); ?></h4>

                <?php if ($q->image_path): ?>
                    <img src="../assets/uploads/quiz/<?php echo $q->image_path; ?>" style="max-height:150px; width:100%; object-fit:contain; background:#000; border-radius:4px; margin-bottom:10px;">
                <?php endif; ?>

                <ul style="list-style:none; padding:0; color:var(--text-muted);">
                    <?php
                    $opts = $pdo->prepare("SELECT * FROM quiz_options WHERE question_id = ?");
                    $opts->execute([$q->id]);
                    foreach ($opts->fetchAll() as $opt):
                    ?>
                        <li style="<?php echo $opt->is_correct ? 'color:var(--success); font-weight:bold;' : ''; ?>">
                            <?php echo $opt->is_correct ? '✅' : '⚪'; ?> <?php echo htmlspecialchars($opt->option_text); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>

    </div>
</body>

</html>