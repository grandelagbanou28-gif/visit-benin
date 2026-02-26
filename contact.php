<?php
/**
 * Visit Benin – Contact Form Handler
 * Traite les soumissions du formulaire de contact
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

// Configuration email
define('RECIPIENT_EMAIL', 'info@visitbenin.bj');
define('SITE_NAME', 'Visit Benin');

// Sécurité CSRF basique
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// Sanitize & Validate
function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

$prenom   = sanitize($_POST['prenom'] ?? '');
$nom      = sanitize($_POST['nom'] ?? '');
$email    = sanitize($_POST['email'] ?? '');
$telephone = sanitize($_POST['telephone'] ?? '');
$typeVoyage = sanitize($_POST['type_voyage'] ?? '');
$dateDepart = sanitize($_POST['date_depart'] ?? '');
$duree    = sanitize($_POST['duree'] ?? '');
$message  = sanitize($_POST['message'] ?? '');

// Validation
$errors = [];
if (empty($prenom)) $errors[] = 'Le prénom est requis.';
if (empty($nom)) $errors[] = 'Le nom est requis.';
if (empty($email) || !validateEmail($email)) $errors[] = 'Email invalide.';
if (empty($message)) $errors[] = 'Le message est requis.';
if (strlen($message) < 10) $errors[] = 'Le message est trop court.';

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// Construction de l'email
$subject = "[Visit Benin] Nouvelle demande de voyage – {$prenom} {$nom}";

$body = "
=================================================
   NOUVELLE DEMANDE DE VOYAGE – VISIT BENIN
=================================================

Nom complet : {$prenom} {$nom}
Email       : {$email}
Téléphone   : {$telephone}
Type voyage : {$typeVoyage}
Date départ : {$dateDepart}
Durée       : {$duree}

-------------------------------------------------
MESSAGE :
{$message}
-------------------------------------------------

Envoyé le : " . date('d/m/Y à H:i') . "
=================================================
";

$headers  = "From: noreply@visitbenin.bj\r\n";
$headers .= "Reply-To: {$email}\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

// Envoi
$sent = mail(RECIPIENT_EMAIL, $subject, $body, $headers);

// Email de confirmation au visiteur
if ($sent) {
    $confirmSubject = "Merci pour votre demande – Visit Benin";
    $confirmBody = "
Bonjour {$prenom},

Merci pour votre message ! Notre équipe spécialisée en tourisme béninois
a bien reçu votre demande et vous contactera dans les 24 heures.

Récapitulatif de votre demande :
• Type de voyage : {$typeVoyage}
• Date souhaitée : {$dateDepart}
• Durée          : {$duree}

En attendant, explorez notre site :
👉 https://www.visitbenin.bj

À très bientôt !

L'équipe Visit Benin
📧 info@visitbenin.bj
📞 +229 21 30 00 00
🌍 Cotonou, République du Bénin
";
    $confirmHeaders  = "From: Visit Benin <info@visitbenin.bj>\r\n";
    $confirmHeaders .= "Reply-To: info@visitbenin.bj\r\n";
    $confirmHeaders .= "Content-Type: text/plain; charset=UTF-8\r\n";
    mail($email, $confirmSubject, $confirmBody, $confirmHeaders);
}

if ($sent) {
    echo json_encode([
        'success' => true,
        'message' => 'Votre message a été envoyé avec succès ! Notre équipe vous contactera sous 24h.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors de l\'envoi. Veuillez réessayer ou nous écrire directement à info@visitbenin.bj'
    ]);
}
?>