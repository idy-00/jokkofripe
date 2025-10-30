<?php
// Note: Assurez-vous que ces chemins d'inclusion sont corrects
require_once 'core/database.php'; 
require_once 'core/functions.php'; 
require_once 'templates/header.php'; 

if (!$is_logged_in || !isset($_GET['partner'])) {
    http_response_code(403);
    exit();
}

$user_id = $_SESSION['user_id'];
$partner_id = filter_input(INPUT_GET, 'partner', FILTER_VALIDATE_INT);

try {
    // Mise à jour du statut VU lors du chargement de la conversation
    $pdo->prepare("UPDATE messages SET is_read = NOW() WHERE sender_id = :p AND receiver_id = :u AND is_read IS NULL")
        ->execute(['p' => $partner_id, 'u' => $user_id]);

    // Récupération de la discussion
    $stmt_chat = $pdo->prepare("
        SELECT m.*, p.title AS product_title 
        FROM messages m
        LEFT JOIN products p ON m.product_id = p.id
        WHERE (m.sender_id = :u1 AND m.receiver_id = :p1)
           OR (m.sender_id = :p2 AND m.receiver_id = :u2)
        ORDER BY m.created_at ASC
    ");

    $stmt_chat->execute(['u1' => $user_id, 'p1' => $partner_id, 'p2' => $partner_id, 'u2' => $user_id]);
    $current_conversation = $stmt_chat->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erreur AJAX chat : " . $e->getMessage());
    http_response_code(500);
    exit();
}

ob_start(); 
?>
    <?php foreach ($current_conversation as $message): 
        $is_me = ($message['sender_id'] == $user_id);
        $bg = $is_me ? 'bg-primary text-white' : 'bg-light';
        $content_to_display = htmlspecialchars($message['content'], ENT_NOQUOTES, 'UTF-8');
        
        $media_output = '';
        $link_class = $is_me ? 'text-white' : 'text-dark';

        if ($message['media_url']) {
            $url = htmlspecialchars($message['media_url']); 

            switch ($message['type']) {
                case 'photo':
                    // Ajout d'un lien pour voir l'image en grand dans un nouvel onglet
                    $media_output = "<a href='{$url}' target='_blank'><img src='{$url}' alt='Photo' class='img-fluid rounded mb-2' style='max-height: 200px;'></a>";
                    break;
                case 'vocal':
                    $media_output = "<audio controls class='w-100 mb-2'><source src='{$url}' type='audio/mpeg'></audio>";
                    break;
                case 'file':
                    $media_output = "<p class='mb-2'><i class='fas fa-file me-1'></i> <a href='{$url}' target='_blank' class='{$link_class}'>Télécharger Fichier</a></p>";
                    break;
            }
        }
        
        // CORRECTION VISIBILITÉ : Utilisation de style='color: #00e0ff;' (Cyan clair) pour que ce soit visible sur le bleu primaire
        $read_status = $is_me && $message['is_read'] 
            ? "<i class='fas fa-check-double ms-1' style='color: #00e0ff;' title='Vu à " . date('H:i', strtotime($message['is_read'])) . "'></i>" 
            : '';
    ?>
        <div class="d-flex justify-content-<?= $is_me ? 'end' : 'start'; ?> mb-3">
            <div class="message-bubble p-3 rounded-3 shadow-sm <?= $bg; ?>" style="max-width: 80%;">
                <?= $media_output; ?> 
                
                <?php if ($content_to_display): ?>
                    <p class="mb-0"><?= nl2br($content_to_display) ?></p>
                <?php endif; ?>

                <small class="text-end d-block <?= $is_me ? 'text-white-50' : 'text-muted'; ?>">
                    <?= date('H:i', strtotime($message['created_at'])); ?>
                    <?= $read_status; ?>
                </small>
            </div>
        </div>
    <?php endforeach; ?>
<?php
$html_content = ob_get_clean();
echo $html_content;
?>