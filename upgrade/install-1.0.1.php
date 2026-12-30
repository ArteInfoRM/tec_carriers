<?php
/**
 *  2009-2023 Show Carrier in Order
 *
 *  For support feel free to contact us on our website at https://www.tecnoacquisti.com
 *
 *  @author    Arte e Informatica <admin@arteinformatica.eu>
 *  @copyright 2009-2023 Arte e Informatica
 *  @license   MIT
 *  @version   1.0
 */
if (!defined('_PS_VERSION_'))
	exit;

function upgrade_module_1_0_1($object)
{
    Configuration::updateValue('TEC_CARRIERS_LIST', true);
    Configuration::updateValue('TEC_CARRIERS_TOP', true);
    Configuration::updateValue('TEC_CARRIERS_PREVIEWS', true);
    $object->registerHook('displayOrderPreview');
    $object->registerHook('displayAdminOrderTop');
    $object->registerHook('actionAdminControllerSetMedia');
    return true;

}
