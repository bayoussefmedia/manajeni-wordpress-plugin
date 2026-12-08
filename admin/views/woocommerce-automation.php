<?php
if (!defined('ABSPATH')) exit;
if (!current_user_can('manage_options')) wp_die('Accès non autorisé.');

$message = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cwa_connection_action'])) {
    check_admin_referer('manajeni_cwa_connection');
    $action = sanitize_key(wp_unslash($_POST['cwa_connection_action']));
    if (in_array($action, ['connect', 'disconnect'], true)) {
        if (manajeni_connector_is_dev_mode() || !manajeni_connector_is_woocommerce_active()) {
            $message = 'WooCommerce et une connexion API réelle sont requis.';
        } else {
            try {
                $client = manajeni_connector_get_api_client();
                $result = $client->set_woocommerce_automation_connection($action === 'connect');
                $payload = $result['data'] ?? [];
                $expected = $action === 'connect';
                $success = !empty($result['success']) && ($payload['success'] ?? false) === true
                    && ($payload['data']['enabled'] ?? null) === $expected;
                $message = $success
                    ? ($expected ? 'Connexion déclarée dans Manajeni.' : 'Connexion désactivée dans Manajeni.')
                    : 'Connexion refusée ou indisponible. Vérifiez les applications installées et les droits API.';
            } catch (Throwable $exception) {
                $message = 'Connexion indisponible. Réessayez après vérification de Manajeni.';
            }
        }
    }
}
?>
<div class="wrap">
    <h1>WooCommerce Automations</h1>
    <p>Reliez votre boutique à l'application WooCommerce Automations installée dans Manajeni.</p>
    <p>Applications requises : WooCommerce Automations, Commandes, API Externe et WhatsApp.</p>
    <?php if ($message !== ''): ?>
        <div class="notice notice-<?php echo $success ? 'success' : 'error'; ?>"><p><?php echo esc_html($message); ?></p></div>
    <?php endif; ?>
    <p><strong>WooCommerce :</strong> <?php echo manajeni_connector_is_woocommerce_active() ? 'Actif' : 'Non disponible'; ?></p>
    <p>Cette connexion ne modifie pas les commandes et ne déclenche aucun envoi WhatsApp. Configurez le workflow dans Manajeni.</p>
    <form method="post">
        <?php wp_nonce_field('manajeni_cwa_connection'); ?>
        <button class="button button-primary" name="cwa_connection_action" value="connect" <?php disabled(!manajeni_connector_is_woocommerce_active() || manajeni_connector_is_dev_mode()); ?>>Connecter / Vérifier</button>
        <button class="button" name="cwa_connection_action" value="disconnect" <?php disabled(!manajeni_connector_is_woocommerce_active() || manajeni_connector_is_dev_mode()); ?>>Déconnecter</button>
    </form>
</div>
