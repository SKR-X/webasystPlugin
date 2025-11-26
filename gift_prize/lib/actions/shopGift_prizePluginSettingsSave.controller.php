<?php

class shopGift_prizePluginSettingsSaveController extends waJsonController
{
    public function execute()
    {
        try {
            $plugin_id = 'gift_prize';
            $namespace = 'shop_gift_prize';
            
            /**
             * @var shopGift_prizePlugin $plugin
             */
            $plugin = wa()->getPlugin($plugin_id);
            
            // Log incoming request for diagnosis
            waLog::log('gift_prize: settings save called. POST: '.print_r(waRequest::post(), true));

            $settings = (array)waRequest::post($namespace);
            $plugin->saveSettings($settings);

            $resp = array(
                'status' => 'ok',
                'message' => 'Сохранено успешно'
            );

            // Force JSON output immediately to avoid redirects/rendering HTML
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($resp);
            exit;
        } catch (Exception $e) {
            waLog::log('gift_prize: settings save error: '. $e->getMessage() . "\n" . $e->getTraceAsString());
            header('Content-Type: application/json; charset=utf-8');
            $err_full = $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString();
            echo json_encode(array('status' => 'error', 'message' => $e->getMessage(), 'error_full' => $err_full));
            exit;
        }
    }
}
//EOF
