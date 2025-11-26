<?php

class shopGift_prizePluginSettingsAction extends waViewAction
{
    public function execute()
    {
        // Ensure template variables exist to avoid Smarty warnings when no error occurred
        $this->view->assign('plugin_error', null);
        $this->view->assign('plugin_error_full', '');

        try {
            $plugin_id = 'gift_prize';
            $namespace = 'shop_gift_prize';
            /**
             * @var shopGift_prizePlugin $plugin
             */
            $plugin = wa()->getPlugin($plugin_id);
        } catch (Exception $e) {
            // Render template with full error info
            $this->view->assign('plugin_error', $e->getMessage());
            $this->view->assign('plugin_error_full', $e->getMessage() . "\n" . $e->getTraceAsString());
            return;
        }
        
        if (waRequest::method() == 'post') {
            try {
                $settings = (array)waRequest::post($namespace);
                $plugin->saveSettings($settings);
                $this->displayJson(array('status' => 'ok', 'message' => 'Saved successfully'));
            } catch (Exception $e) {
                // Return full error in JSON so the client can show it
                $err = $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString();
                $this->displayJson(array('status' => 'error', 'message' => $e->getMessage(), 'error_full' => $err), $e->getMessage());
            }
            return;
        }

        // Get plugin settings
        $plugin_settings = $plugin->getSettings();
        
        // Prepare settings for template - handle both string keys and nested array
        $settings = array();
        if (is_array($plugin_settings)) {
            foreach ($plugin_settings as $key => $value) {
                $settings[$key] = $value;
            }
        }
        
        $this->view->assign('plugin', $plugin);
        $this->view->assign('settings', $settings);
        $this->view->assign('namespace', $namespace);
        // Provide an explicit save URL for JS to use (avoids fragile currentUrl-based replacement)
        // Use shop app's plugins save endpoint which dispatches plugin settings saves
        $this->view->assign('save_url', wa()->getAppUrl('shop') . '?module=plugins&id=' . $plugin_id . '&action=save');
        
        // Get product lists/sets
        $set_model = new shopSetModel();
        $sets = $set_model->getAll('id');
        $this->view->assign('sets', $sets);
    }
}
//EOF
