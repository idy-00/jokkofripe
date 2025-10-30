<?php
require_once 'templates/header.php'; 

if (!$is_logged_in) {
    header('Location: connexion.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conversations = [];
$current_conversation = null;
$error_message = '';
$partner_id = filter_input(INPUT_GET, 'partner', FILTER_VALIDATE_INT);

// --- 1. Récupération des conversations ---
// Le code de récupération des conversations reste le même pour cette section (jusqu'à la fin du bloc try/catch)
try {
    $stmt_partners = $pdo->prepare("
        SELECT DISTINCT 
            CASE 
                WHEN sender_id = :u1 THEN receiver_id 
                ELSE sender_id 
            END AS partner_id
        FROM messages
        WHERE sender_id = :u2 OR receiver_id = :u3
    ");
    $stmt_partners->execute(['u1' => $user_id, 'u2' => $user_id, 'u3' => $user_id]);
    $partner_ids = $stmt_partners->fetchAll(PDO::FETCH_COLUMN, 0);

    if (!empty($partner_ids)) {
        $partner_ids = array_filter($partner_ids, fn($id) => $id != $user_id);
        if (!empty($partner_ids)) {
            $placeholders = implode(',', array_fill(0, count($partner_ids), '?'));
            $stmt_users = $pdo->prepare("SELECT id, first_name, last_name FROM users WHERE id IN ($placeholders)");
            $stmt_users->execute($partner_ids);
            $rows = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
            $partners_info = [];
            foreach ($rows as $r) $partners_info[$r['id']] = $r;

            foreach ($partner_ids as $p_id) {
                if (!isset($partners_info[$p_id])) continue;
                $stmt_last_msg = $pdo->prepare("
                    SELECT content, created_at, sender_id 
                    FROM messages 
                    WHERE (sender_id = :u1 AND receiver_id = :p1) OR (sender_id = :p2 AND receiver_id = :u2)
                    ORDER BY created_at DESC LIMIT 1
                ");
                $stmt_last_msg->execute(['u1' => $user_id, 'p1' => $p_id, 'p2' => $p_id, 'u2' => $user_id]);
                $last_message = $stmt_last_msg->fetch(PDO::FETCH_ASSOC);

                // Note: is_read est maintenant un DATETIME. COUNT(*) WHERE is_read IS NULL remplace COUNT(*) WHERE is_read = 0
                $stmt_unread = $pdo->prepare("
                    SELECT COUNT(*) FROM messages 
                    WHERE sender_id = :p_id AND receiver_id = :user_id AND is_read IS NULL
                ");
                $stmt_unread->execute(['p_id' => $p_id, 'user_id' => $user_id]);
                $unread_count = $stmt_unread->fetchColumn();

                if ($last_message) {
                    $conversations[] = [
                        'partner' => $partners_info[$p_id],
                        'last_message' => $last_message,
                        'unread_count' => $unread_count,
                    ];
                }
            }

            usort($conversations, fn($a, $b) =>
                strtotime($b['last_message']['created_at']) <=> strtotime($a['last_message']['created_at'])
            );
        }
    }
} catch (PDOException $e) {
    $error_message = "Erreur SQL : " . $e->getMessage();
}


// --- 2. Chargement des informations du partenaire pour l'affichage du titre (Reste le même) ---
$partner_name = 'Utilisateur'; // Valeur par défaut
if ($partner_id) {
    try {
        // Recherche du nom du partenaire
        if (isset($partners_info[$partner_id])) {
            $partner_row = $partners_info[$partner_id];
        } else {
            $stmt_partner = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = :id LIMIT 1");
            $stmt_partner->execute(['id' => $partner_id]);
            $partner_row = $stmt_partner->fetch(PDO::FETCH_ASSOC);
        }
        $partner_name = $partner_row ? trim(($partner_row['first_name'] ?? '') . ' ' . ($partner_row['last_name'] ?? '')) : 'Utilisateur';

    } catch (PDOException $e) {
        $error_message = "Erreur de chargement de la discussion.";
    }
}


// --- 3. Envoi d’un nouveau message (Support Multimédia et Texte) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $partner_id) {
    $new_message_content = trim($_POST['new_message'] ?? '');
    $media_url = null;
    $message_type = 'text';
    $upload_dir = 'assets/uploads/messages/'; // Assurez-vous que ce dossier existe et est inscriptible
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'mp3', 'm4a', 'wav', 'txt', 'docx', 'xlsx'];
    $max_file_size = 5 * 1024 * 1024; // 5 Mo

    // GESTION DE L'UPLOAD DE FICHIER
    if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['media'];
        $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if ($file['size'] > $max_file_size) {
             $error_message = "Le fichier est trop volumineux (max 5Mo).";
        } elseif (!in_array($file_extension, $allowed_extensions)) {
            $error_message = "Type de fichier non autorisé : ." . $file_extension;
        } else {
            $unique_name = uniqid('msg_') . '.' . $file_extension;
            $destination = $upload_dir . $unique_name;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $media_url = $destination;
                
                if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $message_type = 'photo';
                } elseif (in_array($file_extension, ['mp3', 'm4a', 'wav'])) {
                    $message_type = 'vocal';
                } else {
                    $message_type = 'file';
                }
            } else {
                $error_message = "Erreur lors du déplacement du fichier téléchargé. Vérifiez les droits du dossier.";
            }
        }
    }
    
    // ENVOI DU MESSAGE (texte ou multimédia)
    if (($new_message_content && $new_message_content !== 'Écrivez votre message...') || $media_url) {
        try {
            $stmt_insert = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, content, type, media_url)
                VALUES (:sender, :receiver, :content, :type, :media_url)
            ");
            $stmt_insert->execute([
                'sender' => $user_id,
                'receiver' => $partner_id,
                'content' => $new_message_content,
                'type' => $message_type,
                'media_url' => $media_url
            ]);
            // Redirection vers l'URL propre pour éviter le renvoi du formulaire et déclencher le scroll
            header("Location: messages.php?partner=$partner_id");
            exit;
        } catch (PDOException $e) {
            $error_message = "Erreur technique lors de l'envoi du message.";
        }
    } else {
        $error_message = "Veuillez écrire un message ou sélectionner un fichier/photo.";
    }
}
?>

<div class="container my-5">
    <h1 class="mb-4" style="color: var(--color-primary);"><i class="fas fa-comment-dots me-2"></i> Ma Messagerie Privée</h1>

    <?php if ($error_message): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Discussions (<?= count($conversations); ?>)</h5>
                </div>

                <ul class="list-group list-group-flush conversation-list" style="max-height: 600px; overflow-y: auto;">
                    <?php if (empty($conversations)): ?>
                        <li class="list-group-item text-center text-muted py-5">Aucune conversation pour l'instant.</li>
                    <?php else: ?>
                        <?php foreach ($conversations as $conv): 
                            if (!isset($conv['partner']['id'], $conv['partner']['first_name'], $conv['last_message']['content'])) continue;
                            $p = $conv['partner'];
                            $last = $conv['last_message'];
                            $is_active = ($p['id'] == $partner_id) ? 'active' : '';
                            $badge = ($conv['unread_count'] ?? 0) > 0 ? "<span class='badge bg-danger rounded-pill'>{$conv['unread_count']}</span>" : '';
                            $last_initial = isset($p['last_name']) ? substr($p['last_name'], 0, 1) . '.' : '';
                        ?>
                        <a href="messages.php?partner=<?= $p['id']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $is_active; ?>">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($p['first_name'] . ' ' . $last_initial); ?> <?= $badge; ?></h6>
                                <small class="text-muted"><?= htmlspecialchars(substr($last['content'], 0, 30)); ?>...</small>
                            </div>
                            <small class="text-end text-muted"><?= date('H:i', strtotime($last['created_at'])); ?></small>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-lg h-100">
                <?php if ($partner_id): ?>
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Discussion avec <?= htmlspecialchars($partner_name); ?></h5>
                    </div>

                    <div class="card-body chat-box" id="chat-box" style="height: 450px; overflow-y: scroll;">
                        <?php 
                            // Pour le premier chargement de la page, nous incluons directement le contenu de la page AJAX
                            // qui se charge de la récupération et du rendu HTML des messages.
                            // Ceci est critique pour éviter un écran vide au démarrage.
                            // Si le fichier fetch_messages_ajax.php n'existe pas, ou a une erreur, cette ligne plantera.
                            if (file_exists('fetch_messages_ajax.php')) {
                                // Important : on inclut le fichier pour le rendu initial
                                include 'fetch_messages_ajax.php';
                            } else {
                                echo '<p class="text-danger text-center">Erreur: Le fichier fetch_messages_ajax.php est manquant.</p>';
                            }
                        ?>
                    </div>

                    <div class="card-footer">
                        <form method="POST" action="messages.php?partner=<?= $partner_id; ?>" class="d-flex align-items-end" enctype="multipart/form-data" id="message-form">
                            
                            <input 
                                type="file" 
                                name="media" 
                                id="media-upload" 
                                class="d-none" 
                                accept="image/*, audio/*, video/*, .pdf, .docx, .xlsx" 
                                onchange="handleFileSelection(this);"
                            >

                            <label for="media-upload" class="btn btn-outline-secondary me-1 flex-shrink-0" title="Ajouter Fichier (Galerie, Documents, Vocal)">
                                <i class="fas fa-paperclip"></i>
                            </label>
                            
                            <button type="button" class="btn btn-outline-secondary me-2 flex-shrink-0" title="Prendre une photo" onclick="document.getElementById('media-upload').setAttribute('capture', 'environment'); document.getElementById('media-upload').click();">
                                <i class="fas fa-camera"></i>
                            </button>

                            <textarea name="new_message" class="form-control me-2" rows="1" placeholder="Écrivez votre message..." required></textarea>
                            
                            <span id="file-name" class="me-2 text-muted small align-self-center flex-shrink-1" style="max-width: 25%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></span>

                            <button type="submit" class="btn btn-action flex-shrink-0"><i class="fas fa-paper-plane"></i> Envoyer</button>
                        </form>
                    </div>

                <?php else: ?>
                    <div class="card-body d-flex justify-content-center align-items-center">
                        <p class="text-muted lead">
                            <i class="fas fa-inbox fa-3x mb-3 d-block text-center"></i>
                            Sélectionnez une discussion à gauche pour commencer à tchatter.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Helper JS pour gérer la sélection de fichiers et mettre à jour l'UI
    function handleFileSelection(input) {
        // Supprime l'attribut capture pour que le bouton clip fonctionne normalement la prochaine fois
        input.removeAttribute('capture'); 

        if (input.files.length > 0) {
            document.getElementById('file-name').textContent = input.files[0].name; 
            // Si un fichier est sélectionné, le champ texte n'est plus requis
            document.querySelector('textarea[name=new_message]').removeAttribute('required');
        } else {
             document.getElementById('file-name').textContent = '';
             // Sinon, il est requis (sauf si l'utilisateur l'a déjà rempli)
             document.querySelector('textarea[name=new_message]').setAttribute('required', 'required'); 
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const chatBox = document.getElementById('chat-box');
        const partnerId = <?= $partner_id ?? 'null'; ?>;
        
        // Défilement initial
        function scrollToBottom() {
            if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
        }
        scrollToBottom();

        // Moteur de rafraîchissement AJAX (simule le temps réel)
        function refreshChat() {
            if (!partnerId || !chatBox) return;

            // Vérifie si l'utilisateur est tout en bas (pour décider s'il faut scroller après le refresh)
            const isScrolledToBottom = (chatBox.scrollHeight - chatBox.clientHeight) <= (chatBox.scrollTop + 5);

            fetch(`fetch_messages_ajax.php?partner=${partnerId}`)
                .then(response => {
                    if (!response.ok) throw new Error('Erreur de réseau ou du serveur.');
                    return response.text();
                })
                .then(html => {
                    const oldScrollHeight = chatBox.scrollHeight;
                    const oldHtml = chatBox.innerHTML;
                    
                    if (oldHtml !== html) { // Optimisation : rafraîchit seulement si le contenu a changé
                        chatBox.innerHTML = html; 
                    
                        // Scrolle vers le bas si c'était déjà le cas avant le refresh OU si un nouveau message est apparu
                        if (isScrolledToBottom || chatBox.scrollHeight > oldScrollHeight) {
                            scrollToBottom();
                        }
                    }
                })
                .catch(error => {
                    console.error('Erreur AJAX:', error);
                });
        }

        // Lancer le rafraîchissement automatique toutes les 2.5 secondes
        if (partnerId) {
            setInterval(refreshChat, 2500); 
        }
    });
</script>

<?php require_once 'templates/footer.php'; ?>