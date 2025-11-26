<?php

/**
 * Frontend controller for Gift Prize plugin
 * Displays the gift prize page
 */
class shopGift_prizePluginFrontendController extends waController
{
    public function execute()
    {
        // Check if this is AJAX action request - dispatch to action controller
        $action = waRequest::param('action', null, 'string');
        // routing may override GET/POST and set empty string; fall back to raw GET if needed
        if (empty($action)) {
            $action = waRequest::get('action', null, 'string');
        }
        if (!empty($action)) {
            // This is an AJAX request for a specific action - dispatch to the action controller
            
            // Build controller class name: shopGift_prizePluginFrontend{Action}Controller
            $class_name = 'shopGift_prizePluginFrontend' . ucfirst($action) . 'Controller';
            
            if (class_exists($class_name)) {
                $controller = new $class_name();
                $controller->run();
                return;
            } else {
                // Try alternate naming without app prefix
                $class_name_alt = 'gift_prizePluginFrontend' . ucfirst($action) . 'Controller';
                if (class_exists($class_name_alt)) {
                    $controller = new $class_name_alt();
                    $controller->run();
                    return;
                }
                echo json_encode(array('status' => 'error', 'message' => 'Action not found: ' . htmlspecialchars($action)));
                return;
            }
        }

        // Get plugin instance
        /** @var shopGift_prizePlugin $plugin */
        $plugin = wa()->getPlugin('gift_prize');

        // Check if plugin is configured
        $list_id = $plugin->getSettings('list_id');
        $configured = !empty($list_id);

        // Prepare data for template
        $data = array(
            'configured' => $configured,
            'action_url' => '/wa-shop/plugins/gift_prize/',
            'plugin_url' => '/wa-shop/plugins/gift_prize/',
            'wa_app_static_url' => wa()->getAppStaticUrl('shop'),
            'wa_app_url' => wa()->getAppUrl('shop'),
        );

        // Load and render template directly
        $template_path = wa()->getAppPath() . '/plugins/gift_prize/templates/giftPrizePage.html';
        
        if (file_exists($template_path)) {
            // Set response header
            $this->getResponse()->addHeader('Content-Type', 'text/html; charset=utf-8');
            
            // Extract variables
            extract($data);
            
            // Buffer and output template
            ob_start();
            include $template_path;
            $content = ob_get_clean();
            
            echo $content;
        } else {
            echo 'Template not found: ' . htmlspecialchars($template_path);
        }
    }
}
