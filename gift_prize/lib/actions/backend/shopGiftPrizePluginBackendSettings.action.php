<?php

class shopGiftPrizePluginBackendSettingsAction extends waViewAction
{
    public function execute()
    {
        $plugin_id = 'gift_prize';
        $plugin = wa()->getPlugin($plugin_id);
        
        if (waRequest::method() == 'post') {
            $list_id = waRequest::post('list_id');
            $plugin->saveSettings(array('list_id' => $list_id));
            echo json_encode(array('status' => 'ok'));
            exit;
        }

        $this->view->assign('plugin', $plugin);
        $this->view->assign('settings', $plugin->getSettings());
        
        // Get product lists/sets
        $set_model = new shopSetModel();
        $sets = $set_model->getAll('id');
        $this->view->assign('sets', $sets);
    }
}
//EOF
